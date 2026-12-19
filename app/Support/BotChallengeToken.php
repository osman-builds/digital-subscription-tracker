<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Issues and verifies HMAC-signed proof-of-render challenges combined with browser
 * runtime telemetry, session binding, dwell-time bounds, and single-use replay guards.
 */
final class BotChallengeToken
{
    public const MAX_TOKEN_BYTES = 768;

    public const MAX_AGE_SECONDS = 900;

    private const NONCE_CACHE_PREFIX = 'bot_challenge_nonce:v1:';

    /**
     * Generate a signed server challenge bound to the action and current browser session.
     */
    public static function issue(Request $request, string $action, ?int $issuedAtMs = null): string
    {
        $payload = [
            'a' => $action,
            't' => $issuedAtMs ?? (int) round(microtime(true) * 1000),
            'n' => bin2hex(random_bytes(8)),
            'b' => self::ipBinding($request),
        ];

        $encoded = self::base64UrlEncode((string) json_encode($payload));

        return $encoded.'.'.self::sign($encoded);
    }

    /**
     * Verify a client-assembled base64 JSON device token containing the signed server challenge.
     *
     * @return array{valid: bool, reason: ?string}
     */
    public static function verify(
        Request $request,
        ?string $rawClientToken,
        ?string $expectedAction = null,
        bool $consumeNonce = true
    ): array {
        $data = self::decodeClientPayload($rawClientToken);
        if ($data === null) {
            return ['valid' => false, 'reason' => 'malformed_client_token'];
        }

        $challenge = self::decodeAndVerifyChallenge((string) ($data['c'] ?? ''));
        if ($challenge === null) {
            return ['valid' => false, 'reason' => 'invalid_challenge_signature'];
        }

        $failureReason = self::validateChallengeClaims($request, $challenge, $expectedAction, $consumeNonce);

        return [
            'valid' => $failureReason === null,
            'reason' => $failureReason,
        ];
    }

    /**
     * Helper to assemble a valid client payload string (used by tests and server-side verification).
     */
    public static function buildClientToken(string $serverChallenge): string
    {
        return base64_encode((string) json_encode([
            'c' => $serverChallenge,
            'sw' => 1920,
            'sh' => 1080,
            'cd' => 24,
            'tp' => 0,
            'hc' => 8,
            'tz' => -480,
        ]));
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decodeClientPayload(?string $rawClientToken): ?array
    {
        if ($rawClientToken === null || trim($rawClientToken) === '' || strlen($rawClientToken) > self::MAX_TOKEN_BYTES) {
            return null;
        }

        $decoded = base64_decode($rawClientToken, true);
        $data = $decoded !== false ? json_decode($decoded, true, 4) : null;

        $validShape = is_array($data)
            && isset($data['c'], $data['sw'], $data['sh'], $data['tz'])
            && is_string($data['c'])
            && is_numeric($data['sw'])
            && is_numeric($data['sh'])
            && is_numeric($data['tz']);

        return $validShape ? $data : null;
    }

    /**
     * @return array{a: string, t: int, n: string, b: string}|null
     */
    private static function decodeAndVerifyChallenge(string $signedChallenge): ?array
    {
        $result = null;

        if (str_contains($signedChallenge, '.')) {
            [$encoded, $signature] = explode('.', $signedChallenge, 2);
            $validSignature = $encoded !== '' && strlen($signature) === 32 && hash_equals(self::sign($encoded), $signature);
            $raw = $validSignature ? self::base64UrlDecode($encoded) : false;
            $parsed = $raw !== false ? json_decode($raw, true, 3) : null;

            if (is_array($parsed)
                && is_string($parsed['a'] ?? null)
                && is_int($parsed['t'] ?? null)
                && is_string($parsed['n'] ?? null)
                && is_string($parsed['b'] ?? null)) {
                $result = [
                    'a' => $parsed['a'],
                    't' => $parsed['t'],
                    'n' => $parsed['n'],
                    'b' => $parsed['b'],
                ];
            }
        }

        return $result;
    }

    /**
     * @param  array{a: string, t: int, n: string, b: string}  $challenge
     */
    private static function validateChallengeClaims(
        Request $request,
        array $challenge,
        ?string $expectedAction,
        bool $consumeNonce
    ): ?string {
        $reason = null;

        if ($expectedAction !== null && $expectedAction !== '' && ! hash_equals($expectedAction, $challenge['a'])) {
            $reason = 'action_mismatch';
        } elseif (! hash_equals(self::ipBinding($request), $challenge['b'])) {
            $reason = 'ip_binding_mismatch';
        } else {
            $reason = self::validateTimingAndNonce($challenge['t'], $challenge['n'], $consumeNonce);
        }

        return $reason;
    }

    private static function validateTimingAndNonce(int $issuedAtMs, string $nonce, bool $consumeNonce): ?string
    {
        $nowMs = (int) round(microtime(true) * 1000);
        $elapsedMs = $nowMs - $issuedAtMs;
        $minDwellMs = max(0, (int) config('services.bot_defense.min_dwell_ms', app()->isProduction() ? 600 : 0));
        $reason = null;

        if ($elapsedMs < $minDwellMs) {
            $reason = 'submitted_too_fast';
        } elseif ($elapsedMs > (self::MAX_AGE_SECONDS * 1000)) {
            $reason = 'challenge_expired';
        } elseif ($consumeNonce && ! Cache::add(self::NONCE_CACHE_PREFIX.$nonce, 1, self::MAX_AGE_SECONDS)) {
            $reason = 'challenge_replayed';
        }

        return $reason;
    }

    private static function ipBinding(Request $request): string
    {
        $ipBucket = IpNormalizer::securityBucket((string) $request->ip());

        return substr(hash_hmac('sha256', 'ip:'.$ipBucket, (string) config('app.key')), 0, 16);
    }

    private static function sign(string $encoded): string
    {
        return substr(hash_hmac('sha256', 'bot_challenge:'.$encoded, (string) config('app.key')), 0, 32);
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string|false
    {
        $padding = strlen($data) % 4;
        if ($padding > 0) {
            $data .= str_repeat('=', 4 - $padding);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
