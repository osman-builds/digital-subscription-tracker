<?php

namespace App\Http\Middleware;

use App\Services\BotDefenseService;
use App\Services\SecurityBanService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reject automated bot form submissions using script signature detection,
 * temporary IP jailing, invisible honeypot traps, client hardware token validation,
 * and Cloudflare Turnstile verification.
 */
class RejectBotSubmissions
{
    private const HONEYPOT_FIELD = 'website_hp';

    private const DEVICE_TOKEN_FIELD = 'client_device_token';

    private const ERR_BOT_FAILED = 'Unable to process this submission.';

    private const ERR_TURNSTILE_FAILED = 'Bot verification failed. Please complete the challenge and try again.';

    private const ERR_TURNSTILE_UNAVAILABLE = 'Verification service is momentarily busy. Please wait a moment and try again.';

    private const MSG_ACCESS_RESTRICTED = 'Access temporarily restricted due to suspicious automated activity.';

    private const MSG_AUTOMATED_SCRIPT = 'Forbidden: Automated script activity detected.';

    public function __construct(
        private readonly BotDefenseService $botDefense,
        private readonly SecurityBanService $bans
    ) {}

    public function handle(Request $request, Closure $next, ?string $expectedAction = null): Response
    {
        $blockedResponse = $this->checkBotViolations($request, $expectedAction);
        if ($blockedResponse !== null) {
            return $blockedResponse;
        }

        return $next($request);
    }

    private function checkBotViolations(Request $request, ?string $expectedAction): ?Response
    {
        $ip = (string) $request->ip();

        $instantBlock = $this->checkInstantBlocks($request, $ip);
        if ($instantBlock !== null) {
            return $instantBlock;
        }

        return $this->checkFormBotTriggers($request, $ip, $expectedAction);
    }

    private function checkInstantBlocks(Request $request, string $ip): ?Response
    {
        if ($this->botDefense->isIpJailed($ip)) {
            return response(self::MSG_ACCESS_RESTRICTED, 429);
        }

        if ($this->botDefense->isSuspiciousScript($request)) {
            $this->botDefense->recordViolation($ip);
            $this->bans->recordMaliciousOffense($request, 'Automated script submission on protected form');

            return response(self::MSG_AUTOMATED_SCRIPT, 403);
        }

        return null;
    }

    private function checkFormBotTriggers(Request $request, string $ip, ?string $expectedAction): ?Response
    {
        $rawDeviceToken = $request->input(self::DEVICE_TOKEN_FIELD);
        $deviceToken = is_string($rawDeviceToken) ? $rawDeviceToken : null;

        if ($request->filled(self::HONEYPOT_FIELD)
            || $this->botDefense->failsSignedChallenge($request, $deviceToken, $expectedAction, true)) {
            $this->botDefense->recordViolation($ip);
            $this->bans->recordMaliciousOffense($request, 'Honeypot or invalid signed bot challenge submission');

            return $this->backWithBotError($request, self::ERR_BOT_FAILED);
        }

        return $this->evaluateTurnstile($request, $ip, $expectedAction);
    }

    private function evaluateTurnstile(Request $request, string $ip, ?string $expectedAction): ?Response
    {
        $siteKey = (string) config('services.turnstile.site_key', '');
        $secretKey = (string) config('services.turnstile.secret_key', '');

        if ($siteKey === '' || $secretKey === '') {
            if (app()->isProduction() && Cache::add('turnstile_missing_prod_alert', 1, 3600)) {
                Log::critical('Cloudflare Turnstile keys are not configured in production environment.');
            }

            return null;
        }

        $status = $this->botDefense->verifyTurnstileStatus($request, $secretKey, $expectedAction);
        $blocked = null;

        if ($status === BotDefenseService::TURNSTILE_UNAVAILABLE) {
            $blocked = $this->backWithBotError($request, self::ERR_TURNSTILE_UNAVAILABLE);
        } elseif ($status !== BotDefenseService::TURNSTILE_VERIFIED) {
            $this->botDefense->recordViolation($ip);
            $this->bans->recordMaliciousOffense($request, 'Repeated Turnstile bot-challenge failures');
            $blocked = $this->backWithBotError($request, self::ERR_TURNSTILE_FAILED);
        }

        return $blocked;
    }

    private function backWithBotError(Request $request, string $errorMessage): Response
    {
        return back()
            ->withInput($request->except('password', 'password_confirmation'))
            ->withErrors(['email' => $errorMessage]);
    }
}
