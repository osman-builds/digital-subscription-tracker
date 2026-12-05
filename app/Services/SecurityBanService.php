<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SecurityBan;
use App\Models\User;
use App\Support\SessionRevoker;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Persistent IP, signed device-fingerprint, and verified-account ban engine
 * with automatic escalation from repeated malicious activity or request flooding.
 */
class SecurityBanService
{
    public const DEVICE_COOKIE_NAME = 'subshield_did';

    public const DEVICE_COOKIE_MINUTES = 525600;

    public const CACHE_TTL_SECONDS = 300;

    public const OFFENSE_WINDOW_SECONDS = 86400;

    public const FLOOD_WINDOW_SECONDS = 300;

    public const PERMANENT_BAN_VIOLATION_THRESHOLD = 6;

    public const PERMANENT_BAN_FLOOD_THRESHOLD = 8;

    public const PERMANENT_BAN_AI_STRIKE_THRESHOLD = 10;

    private const CACHE_PREFIX = 'sec_ban:v1:';

    private const OFFENSE_PREFIX = 'sec_offense:v1:';

    private const OFFENSE_USER_PREFIX = 'sec_offense_uid:v1:';

    private const FLOOD_PREFIX = 'sec_flood:v1:';

    public function hashIdentifier(string $type, string $rawIdentifier): string
    {
        $normalized = strtolower(trim($rawIdentifier));

        return hash_hmac('sha256', "{$type}:{$normalized}", (string) config('app.key'));
    }

    /**
     * Validate and extract the HMAC-signed device identifier cookie from the request.
     */
    public function resolveVerifiedDeviceId(Request $request): ?string
    {
        $rawCookie = $request->cookies->get(self::DEVICE_COOKIE_NAME);
        if (! is_string($rawCookie) || ! str_contains($rawCookie, '.')) {
            return null;
        }

        [$deviceId, $signature] = explode('.', $rawCookie, 2);
        $isValidFormat = strlen($deviceId) === 32 && ctype_xdigit($deviceId) && strlen($signature) === 32 && ctype_xdigit($signature);

        if (! $isValidFormat || ! hash_equals($this->signDeviceId($deviceId), $signature)) {
            return null;
        }

        return $deviceId;
    }

    /**
     * Issue a new long-lived, HttpOnly HMAC-signed device cookie for cross-IP tracking.
     */
    public function issueSignedDeviceCookie(Request $request): Cookie
    {
        $deviceId = bin2hex(random_bytes(16));
        $value = $deviceId.'.'.$this->signDeviceId($deviceId);

        return new Cookie(
            name: self::DEVICE_COOKIE_NAME,
            value: $value,
            expire: now()->addMinutes(self::DEVICE_COOKIE_MINUTES),
            path: '/',
            domain: config('session.domain'),
            secure: (bool) config('session.secure', $request->isSecure()),
            httpOnly: true,
            raw: false,
            sameSite: Cookie::SAMESITE_LAX
        );
    }

    public function isIpBanned(string $ip): bool
    {
        return trim($ip) !== '' && $this->isIdentifierBanned(SecurityBan::TYPE_IP, $ip);
    }

    public function isDeviceBanned(?string $deviceId): bool
    {
        return $deviceId !== null && trim($deviceId) !== '' && $this->isIdentifierBanned(SecurityBan::TYPE_DEVICE, $deviceId);
    }

    public function isUserBanned(?User $user): bool
    {
        if ($user === null || $user->isSandbox()) {
            return false;
        }

        return $this->isIdentifierBanned(SecurityBan::TYPE_USER, (string) $user->id);
    }

    /**
     * Check whether the incoming request matches an active IP or device ban.
     * Automatically cross-bans a newly rotated IP if it presents a permanently banned device cookie.
     */
    public function findActiveRequestBan(Request $request): ?string
    {
        $ip = (string) $request->ip();
        $deviceId = $this->resolveVerifiedDeviceId($request);
        $banType = null;

        if ($this->isIpBanned($ip)) {
            $banType = SecurityBan::TYPE_IP;
            if ($deviceId !== null && ! $this->isDeviceBanned($deviceId)) {
                $this->banDevice($deviceId, 'Device linked to permanently banned IP', $ip);
            }
        } elseif ($this->isDeviceBanned($deviceId)) {
            $banType = SecurityBan::TYPE_DEVICE;
            $this->banIp($ip, 'IP rotation from permanently banned device');
        }

        return $banType;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function banIp(
        string $ip,
        string $reason,
        ?User $user = null,
        ?int $durationSeconds = null,
        array $metadata = []
    ): ?SecurityBan {
        return $this->upsertBan(
            type: SecurityBan::TYPE_IP,
            rawIdentifier: $ip,
            label: mb_substr(trim($ip), 0, 120),
            reason: $reason,
            userId: $this->bannableUserId($user),
            lastSeenIp: $ip,
            durationSeconds: $durationSeconds,
            metadata: $metadata
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function banDevice(
        string $deviceId,
        string $reason,
        ?string $ip = null,
        ?User $user = null,
        ?int $durationSeconds = null,
        array $metadata = []
    ): ?SecurityBan {
        return $this->upsertBan(
            type: SecurityBan::TYPE_DEVICE,
            rawIdentifier: $deviceId,
            label: 'dev:'.substr($deviceId, 0, 12),
            reason: $reason,
            userId: $this->bannableUserId($user),
            lastSeenIp: $ip,
            durationSeconds: $durationSeconds,
            metadata: $metadata
        );
    }

    /**
     * Permanently (or temporarily) ban a verified user account and immediately revoke all active sessions.
     * Never bans the shared sandbox demo account so legitimate visitors remain unaffected.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function banUser(
        User $user,
        string $reason,
        ?string $ip = null,
        ?int $durationSeconds = null,
        array $metadata = []
    ): ?SecurityBan {
        if ($user->isSandbox()) {
            return null;
        }

        $ban = $this->upsertBan(
            type: SecurityBan::TYPE_USER,
            rawIdentifier: (string) $user->id,
            label: mb_substr("user#{$user->id} ({$user->email})", 0, 120),
            reason: $reason,
            userId: (int) $user->id,
            lastSeenIp: $ip,
            durationSeconds: $durationSeconds,
            metadata: $metadata
        );

        SessionRevoker::revokeAllSessions($user);

        return $ban;
    }

    /**
     * Permanently ban all identifiers associated with a malicious request (IP + Device + non-sandbox User).
     *
     * @param  array<string, mixed>  $metadata
     */
    public function banActorFromRequest(
        Request $request,
        string $reason,
        ?int $durationSeconds = null,
        array $metadata = []
    ): void {
        $ip = (string) $request->ip();
        $deviceId = $this->resolveVerifiedDeviceId($request);
        $verifiedUser = $this->resolveOffendingUser($request, $ip, $deviceId);

        $context = array_merge($metadata, [
            'path' => mb_substr($request->path(), 0, 160),
            'method' => $request->getMethod(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 180),
            'actor_type' => $this->resolveActorType($verifiedUser),
        ]);

        if ($ip !== '') {
            $this->banIp($ip, $reason, $verifiedUser, $durationSeconds, $context);
        }

        if ($deviceId !== null) {
            $this->banDevice($deviceId, $reason, $ip, $verifiedUser, $durationSeconds, $context);
        }

        if ($verifiedUser !== null && ! $verifiedUser->isSandbox()) {
            $this->banUser($verifiedUser, $reason, $ip, $durationSeconds, $context);
        }

        Log::warning('Permanent security ban issued', [
            'ip' => $ip,
            'device_present' => $deviceId !== null,
            'user_id' => $this->bannableUserId($verifiedUser),
            'actor_type' => $context['actor_type'],
            'reason' => $reason,
        ]);
    }

    /**
     * Record a malicious offense and automatically escalate to a permanent IP/device/user ban
     * once the cumulative 24-hour threshold is reached.
     */
    public function recordMaliciousOffense(
        Request $request,
        string $reason,
        int $weight = 1,
        int $threshold = self::PERMANENT_BAN_VIOLATION_THRESHOLD
    ): bool {
        $score = $this->incrementOffenseCounters($request, self::OFFENSE_PREFIX, max(1, $weight), self::OFFENSE_WINDOW_SECONDS);

        if ($score < $threshold) {
            return false;
        }

        $this->banActorFromRequest($request, $reason, null, [
            'offense_score' => $score,
            'threshold' => $threshold,
        ]);

        return true;
    }

    /**
     * Track repeated 429 rate-limit hits in a short burst window and escalate sustained
     * high-request flooding into a permanent IP/device/user ban.
     */
    public function recordThrottleFloodHit(Request $request): bool
    {
        $hits = $this->incrementOffenseCounters($request, self::FLOOD_PREFIX, 1, self::FLOOD_WINDOW_SECONDS);

        if ($hits < self::PERMANENT_BAN_FLOOD_THRESHOLD) {
            return false;
        }

        $this->banActorFromRequest(
            $request,
            'Sustained high-request rate-limit flooding',
            null,
            ['flood_hits' => $hits]
        );

        return true;
    }

    public function unban(string $type, string $rawIdentifier): bool
    {
        $hash = $this->hashIdentifier($type, $rawIdentifier);
        $deleted = SecurityBan::where('type', $type)
            ->where('identifier_hash', $hash)
            ->delete();

        Cache::forget($this->cacheKey($type, $hash));

        return $deleted > 0;
    }

    public function unbanById(int $id): bool
    {
        $ban = SecurityBan::find($id);
        if ($ban === null) {
            return false;
        }

        $cacheKey = $this->cacheKey($ban->type, $ban->identifier_hash);
        $ban->delete();
        Cache::forget($cacheKey);

        return true;
    }

    private function isIdentifierBanned(string $type, string $rawIdentifier): bool
    {
        $hash = $this->hashIdentifier($type, $rawIdentifier);
        $cacheKey = $this->cacheKey($type, $hash);

        try {
            return (bool) Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($type, $hash): bool {
                $ban = SecurityBan::where('type', $type)
                    ->where('identifier_hash', $hash)
                    ->first();

                return $ban !== null && $ban->isActive();
            });
        } catch (QueryException $e) {
            Log::warning('SecurityBan lookup skipped due to database error', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function upsertBan(
        string $type,
        string $rawIdentifier,
        string $label,
        string $reason,
        ?int $userId,
        ?string $lastSeenIp,
        ?int $durationSeconds,
        array $metadata
    ): ?SecurityBan {
        $hash = $this->hashIdentifier($type, $rawIdentifier);
        $isPermanent = $durationSeconds === null || $durationSeconds <= 0;
        $bannedUntil = $isPermanent ? null : now()->addSeconds($durationSeconds);

        try {
            $existing = SecurityBan::where('type', $type)
                ->where('identifier_hash', $hash)
                ->first();

            $ban = SecurityBan::updateOrCreate(
                [
                    'type' => $type,
                    'identifier_hash' => $hash,
                ],
                [
                    'identifier_label' => $label,
                    'reason' => mb_substr($reason, 0, 255),
                    'offense_count' => $existing !== null ? $existing->offense_count + 1 : 1,
                    'is_permanent' => $isPermanent || ($existing !== null && $existing->is_permanent),
                    'banned_until' => $isPermanent ? null : $bannedUntil,
                    'user_id' => $userId ?? $existing?->user_id,
                    'last_seen_ip' => $lastSeenIp ?? $existing?->last_seen_ip,
                    'metadata' => $metadata,
                ]
            );

            Cache::put($this->cacheKey($type, $hash), true, self::CACHE_TTL_SECONDS);

            return $ban;
        } catch (QueryException $e) {
            Log::warning('SecurityBan persistence failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function incrementOffenseCounters(Request $request, string $prefix, int $weight, int $ttlSeconds): int
    {
        $keys = [];
        $ip = (string) $request->ip();
        if ($ip !== '') {
            $keys[] = $prefix.'ip:'.$this->hashIdentifier(SecurityBan::TYPE_IP, $ip);
        }

        $deviceId = $this->resolveVerifiedDeviceId($request);
        if ($deviceId !== null) {
            $keys[] = $prefix.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId);
        }

        $user = $request->user();
        if ($user instanceof User && ! $user->isSandbox()) {
            $keys[] = $prefix.'usr:'.$this->hashIdentifier(SecurityBan::TYPE_USER, (string) $user->id);
            $this->rememberOffendingUser($ip, $deviceId, (int) $user->id, $ttlSeconds);
        }

        $maxScore = 0;
        foreach ($keys as $key) {
            $next = (int) Cache::get($key, 0) + $weight;
            Cache::put($key, $next, $ttlSeconds);
            $maxScore = max($maxScore, $next);
        }

        return $maxScore;
    }

    private function rememberOffendingUser(string $ip, ?string $deviceId, int $userId, int $ttlSeconds): void
    {
        if ($ip !== '') {
            Cache::put(self::OFFENSE_USER_PREFIX.'ip:'.$this->hashIdentifier(SecurityBan::TYPE_IP, $ip), $userId, $ttlSeconds);
        }

        if ($deviceId !== null) {
            Cache::put(self::OFFENSE_USER_PREFIX.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId), $userId, $ttlSeconds);
        }
    }

    private function resolveOffendingUser(Request $request, string $ip, ?string $deviceId): ?User
    {
        $user = $request->user();
        if ($user instanceof User) {
            return $user;
        }

        $cachedId = 0;
        if ($deviceId !== null) {
            $cachedId = (int) Cache::get(self::OFFENSE_USER_PREFIX.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId), 0);
        }
        if ($cachedId <= 0 && $ip !== '') {
            $cachedId = (int) Cache::get(self::OFFENSE_USER_PREFIX.'ip:'.$this->hashIdentifier(SecurityBan::TYPE_IP, $ip), 0);
        }

        return $cachedId > 0 ? User::find($cachedId) : null;
    }

    private function signDeviceId(string $deviceId): string
    {
        return substr(hash_hmac('sha256', 'did:'.$deviceId, (string) config('app.key')), 0, 32);
    }

    private function cacheKey(string $type, string $hash): string
    {
        return self::CACHE_PREFIX."{$type}:{$hash}";
    }

    private function bannableUserId(?User $user): ?int
    {
        return ($user !== null && ! $user->isSandbox()) ? (int) $user->id : null;
    }

    private function resolveActorType(?User $user): string
    {
        if ($user === null) {
            return 'guest';
        }

        return $user->isSandbox() ? 'sandbox' : 'verified_user';
    }
}
