<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\EnforceSessionSecurity;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\User;
use App\Services\SecurityBanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Isolated authentication controller for the hidden site-administration console.
 * Completely decoupled from end-user /login and actively escalates unauthorized
 * access attempts from regular users toward unlimited permanent bans.
 */
class AdminAuthController extends Controller
{
    private const MSG_PERMANENTLY_RESTRICTED = 'Access permanently restricted due to repeated malicious or automated activity.';

    public function showLogin(Request $request): Response
    {
        $guardResponse = $this->guardExistingSession($request);
        if ($guardResponse !== null) {
            return $guardResponse;
        }

        return $this->applyIsolationHeaders(response()->view('admin.login'));
    }

    public function login(Request $request): Response
    {
        $guardResponse = $this->guardExistingSession($request);
        if ($guardResponse !== null) {
            return $guardResponse;
        }

        $loginRequest = app(AdminLoginRequest::class);
        $admin = $loginRequest->authenticateAdmin();

        Auth::guard('web')->login($admin, false);
        $request->session()->regenerate();
        EnforceSessionSecurity::stampSession($request, $admin);

        return $this->applyIsolationHeaders(redirect()->route('admin.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Redirect already-authenticated admins straight to the console and silently
     * reject logged-in non-admin users with 404 (escalating to permanent ban).
     */
    private function guardExistingSession(Request $request): ?Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return null;
        }

        if ($user->isAdmin() && $user->hasRealVerifiedEmail()) {
            return redirect()->route('admin.index');
        }

        $banned = app(SecurityBanService::class)->recordMaliciousOffense(
            $request,
            'Unauthorized break-in attempt on isolated admin login portal',
            2
        );

        return $banned
            ? response(self::MSG_PERMANENTLY_RESTRICTED, 403)
            : response('Not Found', 404);
    }

    private function applyIsolationHeaders(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
