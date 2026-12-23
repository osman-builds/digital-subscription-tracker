<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SecurityBan;
use App\Models\User;
use App\Support\IpNormalizer;
use App\Support\SessionRevoker;
use App\Support\SignedDeviceCookie;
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
    public const DEVICE_COOKIE_NAME = SignedDeviceCookie::COOKIE_NAME;

    public const CACHE_TTL_SECONDS = 300;

    public const ROTATED_IP_COOLDOWN_SECONDS = 900;

    public const OFFENSE_WINDOW_SECONDS = 86400;

    public const FLOOD_WINDOW_SECONDS = 300;

    public const PERMANENT_BAN_VIOLATION_THRESHOLD = 6;

    public const PERMANENT_BAN_FLOOD_THRESHOLD = 8;

    public const PERMANENT_BAN_AI_STRIKE_THRESHOLD = 10;

    private const CACHE_PREFIX = 'sec_ban:v1:';

    private const ACTIVE_ANY_KEY = 'sec_ban:v1:active_any';

    public function __construct(
        private readonly SecurityOffenseTracker $tracker
    ) {}

    public function resolveVerifiedDeviceId(Request $request): ?string
    {
        return SignedDeviceCookie::resolve($request);
    }

    public function issueSignedDeviceCookie(Request $request): Cookie
    {
        return SignedDeviceCookie::issue($request);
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
        $ip = trim((string) $request->ip());
        $deviceId = SignedDeviceCookie::resolve($request);
        $ipKey = $this->banCacheKey(SecurityBan::TYPE_IP, $ip);
        $deviceKey = $this->banCacheKey(SecurityBan::TYPE_DEVICE, $deviceId);

        // Single batched cache lookup avoids 3-5 per-request DB round trips on clean traffic
        $cached = Cache::many(array_values(array_filter([self::ACTIVE_ANY_KEY, $ipKey, $deviceKey])));
        $hasAny = $this->resolveHasAnyActiveBan($cached[self::ACTIVE_ANY_KEY] ?? null);
        $ipCached = $ipKey !== null ? ($cached[$ipKey] ?? null) : false;
        $deviceCached = $deviceKey !== null ? ($cached[$deviceKey] ?? null) : false;

        if (! $hasAny || ($ipCached === false && $deviceCached === false)) {
            return null;
        }

        $banType = null;
        if ($this->isCachedOrFreshBan($ipCached, fn (): bool => $this->isIpBanned($ip))) {
            $this->crossBanDeviceForBannedIp($deviceId, $deviceCached, $ip);
            $banType = SecurityBan::TYPE_IP;
        } elseif ($this->isCachedOrFreshBan($deviceCached, fn (): bool => $this->isDeviceBanned($deviceId))) {
            $this->banIp($ip, 'IP rotation from permanently banned device', null, self::ROTATED_IP_COOLDOWN_SECONDS);
            $banType = SecurityBan::TYPE_DEVICE;
        }

        return $banType;
    }

    private function banCacheKey(string $type, ?string $identifier): ?string
    {
        if ($identifier === null || trim($identifier) === '') {
            return null;
        }

        return self::CACHE_PREFIX.$type.':'.$this->tracker->hashIdentifier($type, $identifier);
    }

    /**
     * @param  callable(): bool  $liveCheck
     */
    private function isCachedOrFreshBan(mixed $cached, callable $liveCheck): bool
    {
        return is_bool($cached) ? $cached : $liveCheck();
    }

    private function crossBanDeviceForBannedIp(?string $deviceId, mixed $deviceCached, string $ip): void
    {
        if ($deviceId !== null && ! $this->isCachedOrFreshBan($deviceCached, fn (): bool => $this->isDeviceBanned($deviceId))) {
            $this->banDevice($deviceId, 'Device linked to permanently banned IP', $ip);
        }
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
        $bucket = IpNormalizer::securityBucket($ip);

        return $this->upsertBan(SecurityBan::TYPE_IP, $bucket, [
            'label' => mb_substr($bucket, 0, 120),
            'reason' => $reason,
            'user_id' => $this->bannableUserId($user),
            'last_seen_ip' => $ip,
            'duration_seconds' => $durationSeconds,
            'metadata' => $metadata,
        ]);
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
        return $this->upsertBan(SecurityBan::TYPE_DEVICE, $deviceId, [
            'label' => 'dev:'.substr($deviceId, 0, 12),
            'reason' => $reason,
            'user_id' => $this->bannableUserId($user),
            'last_seen_ip' => $ip,
            'duration_seconds' => $durationSeconds,
            'metadata' => $metadata,
        ]);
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

        $ban = $this->upsertBan(SecurityBan::TYPE_USER, (string) $user->id, [
            'label' => mb_substr("user#{$user->id} ({$user->email})", 0, 120),
            'reason' => $reason,
            'user_id' => (int) $user->id,
            'last_seen_ip' => $ip,
            'duration_seconds' => $durationSeconds,
            'metadata' => $metadata,
        ]);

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
        $deviceId = SignedDeviceCookie::resolve($request);
        $verifiedUser = $this->tracker->resolveOffendingUser($request, $deviceId);
        $actorType = match (true) {
            $verifiedUser === null => 'guest',
            $verifiedUser->isSandbox() => 'sandbox',
            default => 'verified_user',
        };

        $context = array_merge($metadata, [
            'path' => mb_substr($request->path(), 0, 160),
            'method' => $request->getMethod(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 180),
            'actor_type' => $actorType,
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
            'actor_type' => $actorType,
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
        $score = $this->tracker->incrementOffenseScore($request, $weight, self::OFFENSE_WINDOW_SECONDS);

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
        $hits = $this->tracker->incrementFloodHits($request, self::FLOOD_WINDOW_SECONDS);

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
        $hash = $this->tracker->hashIdentifier($type, $rawIdentifier);
        $deleted = SecurityBan::where('type', $type)
            ->where('identifier_hash', $hash)
            ->delete();

        Cache::forget(self::CACHE_PREFIX."{$type}:{$hash}");
        Cache::forget(self::ACTIVE_ANY_KEY);

        return $deleted > 0;
    }

    public function unbanById(int $id): bool
    {
        $ban = SecurityBan::find($id);
        if ($ban === null) {
            return false;
        }

        $cacheKey = self::CACHE_PREFIX."{$ban->type}:{$ban->identifier_hash}";
        $ban->delete();
        Cache::forget($cacheKey);
        Cache::forget(self::ACTIVE_ANY_KEY);

        return true;
    }

    /**
     * Upgrade an existing ban record into an unlimited permanent ban.
     */
    public function upgradeToPermanent(SecurityBan $ban): bool
    {
        $ban->forceFill([
            'is_permanent' => true,
            'banned_until' => null,
        ])->save();

        Cache::put(self::CACHE_PREFIX."{$ban->type}:{$ban->identifier_hash}", true, self::CACHE_TTL_SECONDS);
        Cache::put(self::ACTIVE_ANY_KEY, true, self::CACHE_TTL_SECONDS);

        return true;
    }

    private function isIdentifierBanned(string $type, string $rawIdentifier): bool
    {
        $hash = $this->tracker->hashIdentifier($type, $rawIdentifier);
        $cacheKey = self::CACHE_PREFIX."{$type}:{$hash}";
        $batch = Cache::many([self::ACTIVE_ANY_KEY, $cacheKey]);

        if (($batch[self::ACTIVE_ANY_KEY] ?? null) === false) {
            return false;
        }

        if (is_bool($batch[$cacheKey] ?? null)) {
            return $batch[$cacheKey];
        }

        $isActive = false;

        try {
            $ban = SecurityBan::where('type', $type)
                ->where('identifier_hash', $hash)
                ->first();
            $isActive = $ban !== null && $ban->isActive();
            $ttl = self::CACHE_TTL_SECONDS;
            if ($ban !== null && $isActive && ! $ban->is_permanent && $ban->banned_until !== null) {
                $remaining = max(1, (int) now()->diffInSeconds($ban->banned_until, false));
                $ttl = min(self::CACHE_TTL_SECONDS, $remaining);
            }
            Cache::put($cacheKey, $isActive, $ttl);
        } catch (QueryException $e) {
            Log::warning('SecurityBan lookup skipped due to database error', ['error' => $e->getMessage()]);
        }

        return $isActive;
    }

    private function resolveHasAnyActiveBan(mixed $cachedFlag): bool
    {
        if (is_bool($cachedFlag)) {
            return $cachedFlag;
        }

        try {
            $hasAny = SecurityBan::where('is_permanent', true)
                ->orWhere('banned_until', '>', now())
                ->exists();
            Cache::put(self::ACTIVE_ANY_KEY, $hasAny, self::CACHE_TTL_SECONDS);

            return $hasAny;
        } catch (QueryException) {
            return false;
        }
    }

    /**
     * @param  array{
     *     label: string,
     *     reason: string,
     *     user_id?: ?int,
     *     last_seen_ip?: ?string,
     *     duration_seconds?: ?int,
     *     metadata?: array<string, mixed>
     * }  $details
     */
    private function upsertBan(string $type, string $rawIdentifier, array $details): ?SecurityBan
    {
        $hash = $this->tracker->hashIdentifier($type, $rawIdentifier);
        $durationSeconds = $details['duration_seconds'] ?? null;
        $isPermanent = $durationSeconds === null || $durationSeconds <= 0;
        $bannedUntil = $isPermanent ? null : now()->addSeconds($durationSeconds);

        try {
            $existing = SecurityBan::where('type', $type)
                ->where('identifier_hash', $hash)
                ->first();

            $finalIsPermanent = $isPermanent || ($existing !== null && $existing->is_permanent);

            $ban = SecurityBan::updateOrCreate(
                [
                    'type' => $type,
                    'identifier_hash' => $hash,
                ],
                [
                    'identifier_label' => $details['label'],
                    'reason' => mb_substr($details['reason'], 0, 255),
                    'offense_count' => $existing !== null ? $existing->offense_count + 1 : 1,
                    'is_permanent' => $finalIsPermanent,
                    'banned_until' => $finalIsPermanent ? null : $bannedUntil,
                    'user_id' => $details['user_id'] ?? $existing?->user_id,
                    'last_seen_ip' => $details['last_seen_ip'] ?? $existing?->last_seen_ip,
                    'metadata' => $details['metadata'] ?? [],
                ]
            );

            $cacheTtl = $finalIsPermanent
                ? self::CACHE_TTL_SECONDS
                : min(self::CACHE_TTL_SECONDS, max(1, (int) $durationSeconds));
            Cache::put(self::CACHE_PREFIX."{$type}:{$hash}", true, $cacheTtl);
            Cache::put(self::ACTIVE_ANY_KEY, true, self::CACHE_TTL_SECONDS);

            return $ban;
        } catch (QueryException $e) {
            Log::warning('SecurityBan persistence failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function bannableUserId(?User $user): ?int
    {
        return ($user !== null && ! $user->isSandbox()) ? (int) $user->id : null;
    }
}
