<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SecurityBanService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts administrative routes strictly to verified, non-sandbox platform administrators,
 * silently records intrusion attempts from non-admins toward an unlimited permanent ban,
 * and marks all admin responses non-indexable and non-cacheable.
 */
class EnsureUserIsAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin() || ! $user->hasRealVerifiedEmail()) {
            $banned = app(SecurityBanService::class)->recordMaliciousOffense(
                $request,
                'Unauthorized break-in attempt on hidden administration console',
                2
            );

            if ($banned) {
                return response('Access permanently restricted due to repeated malicious or automated activity.', 403);
            }

            abort(404);
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
