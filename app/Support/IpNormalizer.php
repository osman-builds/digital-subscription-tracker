<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Canonicalizes IPv4 and IPv6 addresses into abuse-resistant security buckets.
 * IPv6 addresses are normalized to their /64 routing prefix so host-bit rotation
 * across a single allocation cannot evade rate limits, jails, or IP bans.
 */
final class IpNormalizer
{
    public static function securityBucket(string $rawIp): string
    {
        $trimmed = trim($rawIp);
        if ($trimmed === '') {
            return '';
        }

        // Preserve already-normalized IPv6 /64 prefixes (e.g. from manual admin input)
        if (str_contains($trimmed, '/')) {
            [$address] = explode('/', $trimmed, 2);
            $trimmed = trim($address);
        }

        $packed = @inet_pton($trimmed);
        if ($packed === false) {
            return strtolower($trimmed);
        }

        if (strlen($packed) === 4) {
            return (string) inet_ntop($packed);
        }

        if (strlen($packed) === 16) {
            $prefix64 = substr($packed, 0, 8).str_repeat("\x00", 8);

            return strtolower((string) inet_ntop($prefix64)).'/64';
        }

        return strtolower($trimmed);
    }
}
