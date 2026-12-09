<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Isolates end-user services from administrator sessions so site admins remain
 * strictly within the dedicated Admin Control Console and cannot interact with
 * customer subscription, expenditure, or AI copilot routes.
 */
class EnsureNotAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'ok' => false,
                'message' => 'Administrator accounts cannot access end-user services.',
            ], 403);
        }

        return ($user->hasRealVerifiedEmail() && Route::has('admin.index'))
            ? redirect()->route('admin.index')
            : abort(404);
    }
}
