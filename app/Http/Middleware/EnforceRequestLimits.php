<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\BotDefenseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Early edge-defense middleware that drops oversized payloads, query-string bombs,
 * known automated scanners/load-testers, and already-jailed IPs before hitting
 * sessions, controllers, or the database.
 */
class EnforceRequestLimits
{
    public const MAX_QUERY_STRING_BYTES = 2048;

    public const MAX_STANDARD_BODY_BYTES = 65536;

    public const MAX_UPLOAD_BODY_BYTES = 6291456;

    private const STATE_CHANGING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private readonly BotDefenseService $botDefense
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

        return $next($request);
    }

    private function evaluateEdgeLimits(Request $request): ?Response
    {
        $response = $this->checkSizeLimits($request);

        if ($response === null) {
            $response = $this->checkAbusiveClient($request);
        }

        return $response;
    }

    private function checkSizeLimits(Request $request): ?Response
    {
        $queryString = (string) $request->server('QUERY_STRING', '');
        if (strlen($queryString) > self::MAX_QUERY_STRING_BYTES) {
            return $this->reject($request, 'Request query string exceeds maximum allowed length.', 414);
        }

        if ($this->exceedsBodyLimit($request)) {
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

        if ($this->botDefense->isIpJailed($ip)) {
            return $this->reject($request, 'Access temporarily restricted due to suspicious automated activity.', 429);
        }

        if ($this->botDefense->isOffensiveScanner($request)) {
            $this->botDefense->recordViolation($ip);

            return $this->reject($request, 'Forbidden: Automated scanner or load-testing traffic is not permitted.', 403);
        }

        return null;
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
