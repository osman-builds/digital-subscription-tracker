<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\BotDefenseService;
use App\Services\SecurityBanService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Early edge-defense middleware that enforces persistent IP/device bans,
 * drops oversized payloads and query-string bombs, blocks automated scanners,
 * escalates sustained rate-limit flooding into permanent bans, and stamps
 * signed device-tracking cookies.
 */
class EnforceRequestLimits
{
    public const MAX_QUERY_STRING_BYTES = 2048;

    public const MAX_STANDARD_BODY_BYTES = 65536;

    public const MAX_UPLOAD_BODY_BYTES = 6291456;

    private const STATE_CHANGING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private const STATELESS_PWA_PATHS = ['manifest.webmanifest', 'pwa-sw', 'offline'];

    private const MSG_PERMANENTLY_RESTRICTED = 'Access permanently restricted due to repeated malicious or automated activity.';

    public function __construct(
        private readonly BotDefenseService $botDefense,
        private readonly SecurityBanService $bans
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        $rejected = $this->evaluateEdgeLimits($request);
        if ($rejected !== null) {
            return $rejected;
        }

        $response = $next($request);

        return $this->finalizeResponse($request, $response);
    }

    private function evaluateEdgeLimits(Request $request): ?Response
    {
        $response = $this->checkPermanentBan($request);

        if ($response === null) {
            $response = $this->checkSizeLimits($request);
        }

        if ($response === null) {
            $response = $this->checkAbusiveClient($request);
        }

        return $response;
    }

    private function checkPermanentBan(Request $request): ?Response
    {
        if ($this->bans->findActiveRequestBan($request) === null) {
            return null;
        }

        return $this->reject($request, self::MSG_PERMANENTLY_RESTRICTED, 403);
    }

    private function checkSizeLimits(Request $request): ?Response
    {
        $queryString = (string) $request->server('QUERY_STRING', '');
        if (strlen($queryString) > self::MAX_QUERY_STRING_BYTES) {
            $this->bans->recordMaliciousOffense($request, 'Oversized query-string DoS attempt');

            return $this->reject($request, 'Request query string exceeds maximum allowed length.', 414);
        }

        if ($this->exceedsBodyLimit($request)) {
            $this->bans->recordMaliciousOffense($request, 'Oversized request payload DoS attempt');

            return $this->reject($request, 'Request payload exceeds maximum allowed size.', 413);
        }

        return null;
    }

    private function exceedsBodyLimit(Request $request): bool
    {
        if (! in_array(strtoupper($request->getMethod()), self::STATE_CHANGING_METHODS, true)) {
            return false;
        }

        $isUploadRoute = $request->is('subscriptions/scan-receipt');
        $limit = $isUploadRoute ? self::MAX_UPLOAD_BODY_BYTES : self::MAX_STANDARD_BODY_BYTES;
        $contentLength = (int) $request->header('Content-Length', '0');

        if ($contentLength > $limit) {
            return true;
        }

        return ! $isUploadRoute && strlen((string) $request->getContent()) > $limit;
    }

    private function checkAbusiveClient(Request $request): ?Response
    {
        $ip = (string) $request->ip();
        $result = null;

        if ($this->botDefense->isIpJailed($ip)) {
            $escalated = $this->recordJailedContinuation($request);
            $result = $escalated
                ? $this->reject($request, self::MSG_PERMANENTLY_RESTRICTED, 403)
                : $this->reject($request, 'Access temporarily restricted due to suspicious automated activity.', 429);
        } elseif ($this->botDefense->isOffensiveScanner($request)) {
            $this->botDefense->recordViolation($ip);
            $banned = $this->bans->recordMaliciousOffense($request, 'Automated vulnerability scanner or load-testing traffic');
            $result = $this->reject(
                $request,
                $banned
                    ? self::MSG_PERMANENTLY_RESTRICTED
                    : 'Forbidden: Automated scanner or load-testing traffic is not permitted.',
                403
            );
        } elseif ($this->botDefense->isBreakInProbe($request)) {
            $this->botDefense->recordViolation($ip);
            $banned = $this->bans->recordMaliciousOffense($request, 'Repeated hacking, exploit, or admin break-in probing', 2);
            $result = $banned
                ? $this->reject($request, self::MSG_PERMANENTLY_RESTRICTED, 403)
                : $this->reject($request, 'Not Found', 404);
        }

        return $result;
    }

    private function recordJailedContinuation(Request $request): bool
    {
        if ($this->botDefense->isOffensiveScanner($request) || $this->botDefense->isSuspiciousScript($request)) {
            return $this->bans->recordMaliciousOffense(
                $request,
                'Persistent automated script or scanner attacks while restricted'
            );
        }

        return $this->bans->recordThrottleFloodHit($request);
    }

    private function finalizeResponse(Request $request, Response $response): Response
    {
        if ($response->getStatusCode() === 429) {
            $this->bans->recordThrottleFloodHit($request);
        }

        if ($this->shouldAttachDeviceCookie($request, $response)) {
            $response->headers->setCookie($this->bans->issueSignedDeviceCookie($request));
        }

        return $response;
    }

    private function shouldAttachDeviceCookie(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() >= 400) {
            return false;
        }

        foreach (self::STATELESS_PWA_PATHS as $path) {
            if ($request->is($path)) {
                return false;
            }
        }

        return $this->bans->resolveVerifiedDeviceId($request) === null;
    }

    private function reject(Request $request, string $message, int $status): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return response($message, $status);
    }
}
