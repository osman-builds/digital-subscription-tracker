<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Restricts subscription logo URLs strictly to SubShield's trusted HTTPS favicon CDNs
 * to eliminate external tracking-pixel beacons and arbitrary third-party image exfiltration.
 */
class AllowedBrandLogoUrl implements ValidationRule
{
    /** @var array<int, string> */
    public const ALLOWED_HOSTS = [
        't2.gstatic.com',
        'icons.duckduckgo.com',
        'icon.horse',
    ];

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $trimmed = trim($value);
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
        $port = parse_url($trimmed, PHP_URL_PORT);
        $user = parse_url($trimmed, PHP_URL_USER);
        $pass = parse_url($trimmed, PHP_URL_PASS);

        $isValid = filter_var($trimmed, FILTER_VALIDATE_URL) !== false
            && $scheme === 'https'
            && $user === null
            && $pass === null
            && ($port === null || (int) $port === 443)
            && in_array($host, self::ALLOWED_HOSTS, true);

        if (! $isValid) {
            $fail("The {$attribute} must use an approved HTTPS brand icon provider.");
        }
    }
}
