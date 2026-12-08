<?php

namespace App\Http\Middleware;

use App\Services\SandboxService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces the 10-minute lifetime on sandbox sessions and initializes ephemeral session state.
 */
class EnsureSandboxSessionValid
{
    public function __construct(private SandboxService $sandbox) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user !== null && $user->isSandbox()) {
            if ($this->sandbox->isExpired()) {
                return $this->expiredResponse($request);
            }

            $this->sandbox->ensureInitialized($user->id);
        }

        return $next($request);
    }

    private function expiredResponse(Request $request): Response
    {
        $this->sandbox->clearSession();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => 'Your 10-minute demo sandbox has expired and temporary data was cleared. Create a free account to save your subscriptions.',
            ], 401);
        }

        return redirect()->route('demo.show')
            ->with('status', 'Your 10-minute demo sandbox has expired and temporary data was cleared. Create a free account to save your subscriptions.');
    }
}
