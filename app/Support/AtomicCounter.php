<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Provides atomic fixed-window cache counters protected by a short cache lock
 * to defeat parallel HTTP/2 burst TOCTOU race conditions across PHP-FPM workers.
 */
final class AtomicCounter
{
    /**
     * Atomically increment a fixed-window counter without resetting its expiry on each hit.
     */
    public static function increment(string $key, int $delta, int $ttlSeconds): int
    {
        $safeDelta = max(1, $delta);
        $safeTtl = max(1, $ttlSeconds);
        $lockKey = 'ctr_lock:'.hash('sha256', $key);

        return (int) Cache::lock($lockKey, 3)->block(2, static function () use ($key, $safeDelta, $safeTtl): int {
            $entry = Cache::get($key);
            $now = now()->timestamp;

            if (is_array($entry) && (int) ($entry['exp'] ?? 0) > $now) {
                $expiresAt = (int) $entry['exp'];
                $next = (int) ($entry['val'] ?? 0) + $safeDelta;
            } elseif (is_numeric($entry)) {
                // Backward compatibility if a legacy integer counter exists in cache
                $expiresAt = $now + $safeTtl;
                $next = (int) $entry + $safeDelta;
            } else {
                $expiresAt = $now + $safeTtl;
                $next = $safeDelta;
            }

            Cache::put($key, ['val' => $next, 'exp' => $expiresAt], max(1, $expiresAt - $now));

            return $next;
        });
    }

    /**
     * Read the current numeric value of an atomic counter (returns 0 if missing or expired).
     */
    public static function get(string $key): int
    {
        $entry = Cache::get($key);

        if (is_array($entry)) {
            $expiresAt = (int) ($entry['exp'] ?? 0);

            return $expiresAt > now()->timestamp ? (int) ($entry['val'] ?? 0) : 0;
        }

        return is_numeric($entry) ? (int) $entry : 0;
    }
}
