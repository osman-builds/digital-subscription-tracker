<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SecurityBan;
use App\Models\User;
use App\Support\SignedDeviceCookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Tracks rolling offense and flood counters per IP, device, and authenticated user
 * and preserves user attribution across edge-jailed follow-up requests.
 */
class SecurityOffenseTracker
{
    private const OFFENSE_PREFIX = 'sec_offense:v1:';

    private const OFFENSE_USER_PREFIX = 'sec_offense_uid:v1:';

    private const FLOOD_PREFIX = 'sec_flood:v1:';

    public function hashIdentifier(string $type, string $rawIdentifier): string
    {
        $normalized = strtolower(trim($rawIdentifier));

        return hash_hmac('sha256', "{$type}:{$normalized}", (string) config('app.key'));
    }

    public function incrementOffenseScore(Request $request, int $weight, int $ttlSeconds): int
    {
        return $this->incrementCounters($request, self::OFFENSE_PREFIX, max(1, $weight), $ttlSeconds);
    }

    public function incrementFloodHits(Request $request, int $ttlSeconds): int
    {
        return $this->incrementCounters($request, self::FLOOD_PREFIX, 1, $ttlSeconds);
    }

    /**
     * Clear IP and device offense counters after a verified administrator authenticates cleanly.
     */
    public function clearIpAndDeviceOffenses(Request $request): void
    {
        $ip = (string) $request->ip();
        if ($ip !== '') {
            Cache::forget(self::OFFENSE_PREFIX.'ip:'.$this->hashIdentifier(SecurityBan::TYPE_IP, $ip));
        }

        $deviceId = SignedDeviceCookie::resolve($request);
        if ($deviceId !== null) {
            Cache::forget(self::OFFENSE_PREFIX.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId));
        }
    }

    public function resolveOffendingUser(Request $request, ?string $deviceId): ?User
    {
        $user = $request->user();
        if ($user instanceof User) {
            return $user->isAdmin() ? null : $user;
        }

        $cachedId = $deviceId !== null
            ? (int) Cache::get(self::OFFENSE_USER_PREFIX.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId), 0)
            : 0;

        $resolved = $cachedId > 0 ? User::find($cachedId) : null;

        return ($resolved instanceof User && ! $resolved->isAdmin()) ? $resolved : null;
    }

    private function incrementCounters(Request $request, string $prefix, int $weight, int $ttlSeconds): int
    {
        $keys = [];
        $ip = (string) $request->ip();
        if ($ip !== '') {
            $keys[] = $prefix.'ip:'.$this->hashIdentifier(SecurityBan::TYPE_IP, $ip);
        }

        $deviceId = SignedDeviceCookie::resolve($request);
        if ($deviceId !== null) {
            $keys[] = $prefix.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId);
        }

        $user = $request->user();
        if ($user instanceof User && ! $user->isSandbox() && ! $user->isAdmin()) {
            $keys[] = $prefix.'usr:'.$this->hashIdentifier(SecurityBan::TYPE_USER, (string) $user->id);
            $this->rememberOffendingUser($deviceId, (int) $user->id, $ttlSeconds);
        }

        $maxScore = 0;
        foreach ($keys as $key) {
            $next = (int) Cache::get($key, 0) + $weight;
            Cache::put($key, $next, $ttlSeconds);
            $maxScore = max($maxScore, $next);
        }

        return $maxScore;
    }

    private function rememberOffendingUser(?string $deviceId, int $userId, int $ttlSeconds): void
    {
        if ($deviceId !== null) {
            Cache::put(self::OFFENSE_USER_PREFIX.'dev:'.$this->hashIdentifier(SecurityBan::TYPE_DEVICE, $deviceId), $userId, $ttlSeconds);
        }
    }
}
