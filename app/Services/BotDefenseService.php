<?php

namespace App\Services;

use App\Support\AtomicCounter;
use App\Support\BotChallengeToken;
use App\Support\IpNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BotDefenseService
{
    private const JAIL_PREFIX = 'bot_defense:jailed:';

    private const VIOLATION_PREFIX = 'bot_defense:violations:';

    private const AI_STRIKE_PREFIX = 'bot_defense:ai_strikes:';

    private const AI_COOLDOWN_PREFIX = 'bot_defense:ai_cooldown:';

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private const TURNSTILE_FIELD = 'cf-turnstile-response';

    private const OFFENSIVE_SCANNER_SIGNATURES = [
        'nemesiis',
        'bissa-',
        'internetmeasurement',
        'googlebot',
        'bingbot',
        'yandex',
        'baiduspider',
        'duckduckbot',
        'applebot',
        'gptbot',
        'claudebot',
        'oai-searchbot',
        'perplexitybot',
        'ccbot',
        'bytespider',
        'petalbot',
        'semrushbot',
        'ahrefsbot',
        'mj12bot',
        'dotbot',
        'meta-external',
        'amazonbot',
        'crawler',
        'spider',
        'scraper',
        'censys',
        'shodan',
        'sqlmap',
        'nikto',
        'nmap',
        'masscan',
        'zgrab',
        'gobuster',
        'ffuf',
        'dirbuster',
        'feroxbuster',
        'nuclei',
        'hydra',
        'wpscan',
        'acunetix',
        'nessus',
        'openvas',
        'dalfox',
        'k6/',
        'locust',
        'wrk/',
        'apachebench',
        'siege/',
        'vegeta',
    ];

    private const SCRIPT_CLIENT_SIGNATURES = [
        'python-requests',
        'python-urllib',
        'aiohttp',
        'httpx',
        'curl/',
        'libcurl',
        'wget/',
        'go-http-client',
        'scrapy',
        'libwww-perl',
        'lwp-trivial',
        'node-fetch',
        'axios/',
        'undici',
        'httpie',
        'postmanruntime',
        'insomnia',
        'okhttp',
        'java/',
        'ruby',
        'php/',
        'guzzlehttp/',
        'restsharp',
        'mechanize',
    ];

    private const HONEYPOT_EXACT_OR_PREFIX_PATHS = [
        'admin',
        'admin-login',
        'admin_login',
        'adminpanel',
        'administrator',
        'wp-admin',
        'wp-login.php',
        'wp-config.php',
        'phpmyadmin',
        'pma',
        'cpanel',
        '_debugbar',
        'telescope',
        'horizon',
        'cgi-bin',
        'manager/html',
        'vendor/phpunit',
        'xmlrpc.php',
        'phpinfo.php',
        'shell.php',
        'cmd.php',
        'eval-stdin.php',
        '.env',
        '.git',
        '.htaccess',
        '.htpasswd',
        'backup.sql',
        'dump.sql',
        'config.js',
        'config.json',
        'env.js',
        'appsettings.json',
        'openapi.json',
        'swagger.json',
        'manifest.json',
        'asset-manifest.json',
        'docker-compose.yml',
        'docker-compose.yaml',
        'enhancecp',
        '@vite',
        '@id',
        '.well-known/openid-configuration',
        '.well-known/oauth-authorization-server',
    ];

    private const BREAK_IN_URI_SIGNATURES = [
        '../',
        '..\\',
        '%2e%2e',
        '/etc/passwd',
        'union select',
        'union+select',
        'union%20select',
        'information_schema',
        '<script',
        '%3cscript',
        'winsxs',
        '/(x(',
        'httpcontext',
        '.aspx',
    ];

    public const TURNSTILE_VERIFIED = 'verified';

    public const TURNSTILE_REJECTED = 'rejected';

    public const TURNSTILE_UNAVAILABLE = 'unavailable';

    public const MAX_USER_AGENT_LENGTH = 512;

    public const MAX_VIOLATIONS = 3;

    public const VIOLATION_TTL_SECONDS = 120;

    public const JAIL_TTL_SECONDS = 900;

    public const MAX_AI_ABUSE_STRIKES = 6;

    public const AI_STRIKE_TTL_SECONDS = 600;

    public const AI_COOLDOWN_TTL_SECONDS = 900;

    public function isIpJailed(string $ip): bool
    {
        $bucket = IpNormalizer::securityBucket($ip);

        return $bucket !== '' && Cache::has(self::JAIL_PREFIX.$bucket);
    }

    public function recordViolation(string $ip): void
    {
        $bucket = IpNormalizer::securityBucket($ip);
        if ($bucket === '') {
            return;
        }

        $violationKey = self::VIOLATION_PREFIX.$bucket;
        $count = AtomicCounter::increment($violationKey, 1, self::VIOLATION_TTL_SECONDS);

        if ($count >= self::MAX_VIOLATIONS) {
            Cache::put(self::JAIL_PREFIX.$bucket, true, self::JAIL_TTL_SECONDS);
        }
    }

    public function isAiAbuseCooledDown(string $actorKey): bool
    {
        return Cache::has(self::AI_COOLDOWN_PREFIX.$actorKey);
    }

    public function recordAiAbuseStrike(string $actorKey): bool
    {
        $strikeKey = self::AI_STRIKE_PREFIX.$actorKey;
        $count = AtomicCounter::increment($strikeKey, 1, self::AI_STRIKE_TTL_SECONDS);

        if ($count >= self::MAX_AI_ABUSE_STRIKES) {
            Cache::put(self::AI_COOLDOWN_PREFIX.$actorKey, true, self::AI_COOLDOWN_TTL_SECONDS);

            return true;
        }

        return false;
    }

    public function isOffensiveScanner(Request $request): bool
    {
        $userAgent = strtolower(trim((string) $request->header('User-Agent', '')));
        if ($userAgent === '') {
            return false;
        }

        return $this->matchesAnySignature($userAgent, self::OFFENSIVE_SCANNER_SIGNATURES);
    }

    public function isSuspiciousScript(Request $request): bool
    {
        $rawUserAgent = trim((string) $request->header('User-Agent', ''));
        if ($rawUserAgent === '' || strlen($rawUserAgent) > self::MAX_USER_AGENT_LENGTH) {
            return true;
        }

        $userAgent = strtolower($rawUserAgent);

        return $this->matchesAnySignature($userAgent, self::OFFENSIVE_SCANNER_SIGNATURES)
            || $this->matchesAnySignature($userAgent, self::SCRIPT_CLIENT_SIGNATURES);
    }

    /**
     * Detect predictable admin honeypots, sensitive dotfile/exploit probes,
     * path traversal, and SQLi/XSS break-in attempts in the request path or query.
     */
    public function isBreakInProbe(Request $request): bool
    {
        $path = strtolower(trim($request->path(), '/'));
        $rawUri = strtolower(rawurldecode((string) $request->server('REQUEST_URI', '/'.$path)));

        if ($this->matchesHoneypotPath($path)) {
            return true;
        }

        return $this->matchesAnySignature($rawUri, self::BREAK_IN_URI_SIGNATURES);
    }

    private function matchesHoneypotPath(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        foreach (self::HONEYPOT_EXACT_OR_PREFIX_PATHS as $trap) {
            if ($path === $trap || str_starts_with($path, $trap.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $signatures
     */
    private function matchesAnySignature(string $userAgent, array $signatures): bool
    {
        foreach ($signatures as $signature) {
            if (str_contains($userAgent, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return a blocking JSON response when an IP is jailed or uses an automated script User-Agent.
     */
    public function guardJsonRequest(Request $request, string $messageKey = 'message', bool $includeOkFlag = false): ?JsonResponse
    {
        $ip = (string) $request->ip();
        $blocked = null;

        if ($this->isIpJailed($ip)) {
            $payload = [$messageKey => 'Access temporarily restricted due to suspicious automated activity.'];
            if ($includeOkFlag) {
                $payload = ['ok' => false] + $payload;
            }
            $blocked = response()->json($payload, 429);
        } elseif ($this->isSuspiciousScript($request)) {
            $this->recordViolation($ip);
            app(SecurityBanService::class)->recordMaliciousOffense($request, 'Automated script traffic on protected API endpoint');
            $payload = [$messageKey => 'Automated script traffic is not permitted on this endpoint.'];
            if ($includeOkFlag) {
                $payload = ['ok' => false] + $payload;
            }
            $blocked = response()->json($payload, 403);
        }

        return $blocked;
    }

    public function isDeviceTokenTampered(?string $rawToken): bool
    {
        if ($rawToken === null || trim($rawToken) === '') {
            return (bool) config('services.bot_defense.require_challenge', ! app()->environment('testing'));
        }

        if (strlen($rawToken) > BotChallengeToken::MAX_TOKEN_BYTES) {
            return true;
        }

        $decoded = base64_decode($rawToken, true);
        $data = $decoded !== false ? json_decode($decoded, true, 4) : null;

        return ! is_array($data)
            || ! isset($data['c'], $data['sw'], $data['sh'], $data['tz'])
            || ! is_string($data['c'])
            || ! is_numeric($data['sw'])
            || ! is_numeric($data['sh'])
            || ! is_numeric($data['tz']);
    }

    /**
     * Verify the signed proof-of-render challenge embedded in the client device token.
     */
    public function failsSignedChallenge(
        Request $request,
        ?string $rawToken,
        ?string $expectedAction,
        bool $consumeNonce = true
    ): bool {
        $required = (bool) config('services.bot_defense.require_challenge', ! app()->environment('testing'));
        $isEmpty = $rawToken === null || trim($rawToken) === '';

        if ($isEmpty && ! $required) {
            return false;
        }

        $result = BotChallengeToken::verify($request, $rawToken, $expectedAction, $consumeNonce);

        return ! $result['valid'];
    }

    public function verifyTurnstile(Request $request, string $secretKey, ?string $expectedAction): bool
    {
        return $this->verifyTurnstileStatus($request, $secretKey, $expectedAction) === self::TURNSTILE_VERIFIED;
    }

    /**
     * Verify a Cloudflare Turnstile response while distinguishing client-side bot rejections
     * from upstream Cloudflare API outages so real users are never auto-banned during outages.
     */
    public function verifyTurnstileStatus(Request $request, string $secretKey, ?string $expectedAction): string
    {
        $token = (string) $request->input(self::TURNSTILE_FIELD, '');
        if ($token === '') {
            return self::TURNSTILE_REJECTED;
        }

        $status = self::TURNSTILE_UNAVAILABLE;

        try {
            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(4)
                ->timeout(6)
                ->asForm()
                ->post(self::VERIFY_URL, [
                    'secret' => $secretKey,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            if ($response->serverError()) {
                Log::warning('Turnstile siteverify upstream error', ['status' => $response->status()]);
            } else {
                $verified = $response->successful()
                    && (bool) $response->json('success', false)
                    && $this->matchesAllowedHostnames((string) $response->json('hostname', ''))
                    && $this->matchesExpectedAction((string) $response->json('action', ''), $expectedAction);

                if (! $verified) {
                    Log::warning('Turnstile verification rejected', [
                        'status' => $response->status(),
                        'error_codes' => $response->json('error-codes', []),
                        'hostname' => (string) $response->json('hostname', ''),
                        'action' => (string) $response->json('action', ''),
                        'expected_action' => $expectedAction,
                    ]);
                }

                $status = $verified ? self::TURNSTILE_VERIFIED : self::TURNSTILE_REJECTED;
            }
        } catch (\Throwable $e) {
            Log::warning('Turnstile siteverify request failed', [
                'error' => $e->getMessage(),
            ]);
        }

        return $status;
    }

    public function matchesAllowedHostnames(string $hostname): bool
    {
        $allowedHostnames = (array) config('services.turnstile.hostnames', []);
        if ($allowedHostnames === []) {
            if (app()->environment('testing') && $hostname === '') {
                return true;
            }

            $appHost = parse_url((string) config('app.url', ''), PHP_URL_HOST);
            if (is_string($appHost) && $appHost !== '') {
                $allowedHostnames = [$appHost];
            }
        }

        if (app()->environment(['local', 'testing'])) {
            $allowedHostnames = array_merge($allowedHostnames, ['localhost', '127.0.0.1']);
        }

        return $allowedHostnames !== []
            && in_array(strtolower($hostname), array_map('strtolower', $allowedHostnames), true);
    }

    public function matchesExpectedAction(string $actualAction, ?string $expectedAction): bool
    {
        if ($expectedAction === null || $expectedAction === '') {
            return true;
        }

        return $actualAction === $expectedAction;
    }
}
