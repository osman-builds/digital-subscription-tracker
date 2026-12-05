<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Issues and verifies HMAC-signed HttpOnly device tracking cookies.
 */
final class SignedDeviceCookie
{
    public const COOKIE_NAME = 'subshield_did';

    public const COOKIE_MINUTES = 525600;

    public static function resolve(Request $request): ?string
    {
        $rawCookie = $request->cookies->get(self::COOKIE_NAME);
        if (! is_string($rawCookie) || ! str_contains($rawCookie, '.')) {
            return null;
        }

        [$deviceId, $signature] = explode('.', $rawCookie, 2);
        $isValidFormat = strlen($deviceId) === 32
            && ctype_xdigit($deviceId)
            && strlen($signature) === 32
            && ctype_xdigit($signature);

        if (! $isValidFormat || ! hash_equals(self::sign($deviceId), $signature)) {
            return null;
        }

        return $deviceId;
    }

    public static function issue(Request $request): Cookie
    {
        $deviceId = bin2hex(random_bytes(16));
        $value = $deviceId.'.'.self::sign($deviceId);

        return new Cookie(
            name: self::COOKIE_NAME,
            value: $value,
            expire: now()->addMinutes(self::COOKIE_MINUTES),
            path: '/',
            domain: config('session.domain'),
            secure: (bool) config('session.secure', $request->isSecure()),
            httpOnly: true,
            raw: false,
            sameSite: Cookie::SAMESITE_LAX
        );
    }

    private static function sign(string $deviceId): string
    {
        return substr(hash_hmac('sha256', 'did:'.$deviceId, (string) config('app.key')), 0, 32);
    }
}
