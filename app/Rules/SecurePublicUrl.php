<?php

namespace App\Rules;

use App\Support\HostnameSyntax;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Translation\PotentiallyTranslatedString;
use Throwable;

class SecurePublicUrl implements ValidationRule
{
    private const DISALLOWED_SUFFIXES = [
        '.local',
        '.internal',
        '.localhost',
        '.test',
        '.invalid',
        '.arpa',
        '.lan',
    ];

    private const MULTI_PART_SUFFIXES = [
        'com.my', 'net.my', 'org.my', 'edu.my', 'gov.my',
        'co.uk', 'org.uk', 'ac.uk', 'com.sg', 'com.au',
        'co.jp', 'co.kr', 'co.in', 'com.br', 'co.nz',
    ];

    /**
     * @param  (Closure(string): array<int, string>)|null  $ipResolver
     */
    public function __construct(
        private readonly ?Closure $ipResolver = null,
    ) {}

    /**
     * Run the validation rule.
     *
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

        if (! filter_var($trimmed, FILTER_VALIDATE_URL) || $scheme !== 'https') {
            $fail("The {$attribute} must use a secure HTTPS connection.");
        } elseif ($user !== null || $pass !== null) {
            $fail("The {$attribute} cannot contain embedded credentials.");
        } elseif ($port !== null && (int) $port !== 443) {
            $fail("The {$attribute} cannot specify custom or non-standard ports.");
        } elseif (! $this->isValidPublicHost($host)) {
            $fail("The {$attribute} cannot point to a local, private, or internal network address.");
        } else {
            $this->validateResolvedHost($attribute, $host, $fail);
        }
    }

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    private function validateResolvedHost(string $attribute, string $host, Closure $fail): void
    {
        $resolvedIps = $this->resolveHostIps($host);

        if ($resolvedIps === []) {
            $root = $this->extractRootDomain($host);
            if ($root !== '' && $root !== $host) {
                $resolvedIps = $this->resolveHostIps($root);
            }
        }

        if ($resolvedIps === []) {
            $fail("The {$attribute} must belong to an active, verified public domain.");

            return;
        }

        foreach ($resolvedIps as $ip) {
            if (! $this->isPublicIp($ip)) {
                $fail("The {$attribute} cannot point to a local, private, or internal network address.");

                return;
            }
        }
    }

    private function isValidPublicHost(string $host): bool
    {
        $hasDisallowedSuffix = false;
        foreach (self::DISALLOWED_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                $hasDisallowedSuffix = true;
                break;
            }
        }

        return $host !== ''
            && str_contains($host, '.')
            && ! filter_var($host, FILTER_VALIDATE_IP)
            && ! $hasDisallowedSuffix
            && HostnameSyntax::isValid($host);
    }

    private function extractRootDomain(string $host): string
    {
        $parts = explode('.', $host);
        if (count($parts) <= 2) {
            return $host;
        }

        $lastTwo = implode('.', array_slice($parts, -2));
        if (in_array($lastTwo, self::MULTI_PART_SUFFIXES, true)) {
            return implode('.', array_slice($parts, -3));
        }

        return $lastTwo;
    }

    /**
     * Resolve all A and AAAA IP addresses for a hostname.
     *
     * @return array<int, string>
     */
    private function resolveHostIps(string $domain): array
    {
        if ($this->ipResolver !== null) {
            return ($this->ipResolver)($domain);
        }

        $cacheKey = 'secure_url_dns:'.hash('sha256', strtolower($domain));

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(5),
            fn (): array => $this->queryDnsRecords($domain)
        );
    }

    /**
     * @return array<int, string>
     */
    private function queryDnsRecords(string $domain): array
    {
        try {
            $ips = $this->extractRecordIps(@dns_get_record($domain, DNS_A | DNS_AAAA));

            if ($ips === []) {
                $fallback = @gethostbynamel($domain);
                if (is_array($fallback)) {
                    $ips = array_values(array_filter($fallback, static fn (string $ip): bool => $ip !== ''));
                }
            }

            return array_values(array_unique($ips));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>|false  $records
     * @return array<int, string>
     */
    private function extractRecordIps(array|false $records): array
    {
        if (! is_array($records)) {
            return [];
        }

        $ips = [];
        foreach ($records as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($ip) && $ip !== '') {
                $ips[] = $ip;
            }
        }

        return $ips;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
