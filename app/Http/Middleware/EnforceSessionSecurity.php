<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SecurityBanService;
use App\Services\SecurityOffenseTracker;
use App\Support\SessionRevoker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces an absolute session lifetime (e.g. 12 hours even if kept open all day)
 * and cryptographic session-to-browser & session-to-user binding to neutralize stolen cookies.
 */
class EnforceSessionSecurity
{
    public const KEY_STARTED_AT = 'auth_session_started_at';

    public const KEY_UA_HASH = 'auth_session_ua_hash';

    public const KEY_OWNER_MAC = 'auth_session_owner_mac';

    /**
     * Stamp a freshly authenticated session with start time and HMAC bindings.
     */
    public static function stampSession(Request $request, User $user): void
    {
        $request->session()->put([
            self::KEY_STARTED_AT => now()->timestamp,
            self::KEY_UA_HASH => self::computeUserAgentHash($request),
            self::KEY_OWNER_MAC => self::computeOwnerMac((int) $user->id),
        ]);

        app(SecurityOffenseTracker::class)->bindAuthenticatedDevice($request, $user);
    }

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $blocked = $this->enforceAuthenticatedPolicy($request, $user);
            if ($blocked !== null) {
                return $blocked;
            }
        }

        return $next($request);
    }

    private function enforceAuthenticatedPolicy(Request $request, User $user): ?Response
    {
        if (app(SecurityBanService::class)->isUserBanned($user)) {
            return $this->terminateBannedUserSession($request, $user);
        }

        if ($user->isAdmin() && Auth::guard('web')->viaRemember()) {
            return $this->terminateSession(
                $request,
                $user,
                'admin_remember_me_blocked',
                'Administrator sessions require interactive sign-in. Please sign in again.'
            );
        }

        $violation = ! $this->initializeMissingSessionBindings($request, $user)
            ? $this->detectViolation($request, $user)
            : null;

        return $violation !== null
            ? $this->terminateSession($request, $user, $violation['reason'], $violation['message'])
            : null;
    }

    /**
     * Ensure legacy or newly hydrated sessions carry required security bindings.
     * Returns true when bindings were freshly initialized on this request.
     */
    private function initializeMissingSessionBindings(Request $request, User $user): bool
    {
        $session = $request->session();
        $freshlyBootstrapped = ! $session->has(self::KEY_STARTED_AT) || ! $session->has(self::KEY_UA_HASH);

        if ($freshlyBootstrapped) {
            $session->put([
                self::KEY_STARTED_AT => now()->timestamp,
                self::KEY_UA_HASH => self::computeUserAgentHash($request),
            ]);
        }

        if ($this->isSessionBackedLogin($request) && ! $session->has(self::KEY_OWNER_MAC)) {
            $session->put(self::KEY_OWNER_MAC, self::computeOwnerMac((int) $user->id));
        }

        return $freshlyBootstrapped;
    }

    /**
     * @return array{reason: string, message: string}|null
     */
    private function detectViolation(Request $request, User $user): ?array
    {
        $session = $request->session();
        $violation = null;

        if ($session->has(self::KEY_OWNER_MAC)
            && ! hash_equals(self::computeOwnerMac((int) $user->id), (string) $session->get(self::KEY_OWNER_MAC, ''))) {
            $violation = [
                'reason' => 'session_owner_mismatch',
                'message' => 'Your session could not be verified. Please sign in again.',
            ];
        } elseif (! hash_equals((string) $session->get(self::KEY_UA_HASH, ''), self::computeUserAgentHash($request))) {
            $violation = [
                'reason' => 'session_fingerprint_mismatch',
                'message' => 'Your session was invalidated due to a browser security mismatch. Please sign in again.',
            ];
        } elseif ($this->isAbsoluteLifetimeExceeded($request, $user)) {
            $violation = [
                'reason' => 'absolute_session_expired',
                'message' => 'For your security, your session has expired. Please sign in again.',
            ];
        }

        return $violation;
    }

    private function isAbsoluteLifetimeExceeded(Request $request, User $user): bool
    {
        if ($user->isSandbox()) {
            return false;
        }

        $maxHours = max(1, (int) config('session.absolute_lifetime_hours', 12));
        $startedAt = (int) $request->session()->get(self::KEY_STARTED_AT, 0);

        return (now()->timestamp - $startedAt) > ($maxHours * 3600);
    }

    private function terminateBannedUserSession(Request $request, User $user): Response
    {
        $bans = app(SecurityBanService::class);
        $ip = (string) $request->ip();
        if ($ip !== '' && ! $bans->isIpBanned($ip)) {
            $bans->banIp($ip, 'Session activity from permanently banned account', $user);
        }

        $deviceId = $bans->resolveVerifiedDeviceId($request);
        if ($deviceId !== null && ! $bans->isDeviceBanned($deviceId)) {
            $bans->banDevice($deviceId, 'Device linked to permanently banned account', $ip, $user);
        }

        SessionRevoker::revokeAllSessions($user);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'This account has been permanently suspended due to repeated malicious activity.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'message' => $message], 403);
        }

        return response($message, 403);
    }

    private function terminateSession(Request $request, User $user, string $reason, string $message): Response
    {
        Log::warning('Authenticated session terminated by security policy', [
            'user_id' => $user->id,
            'reason' => $reason,
            'ip' => $request->ip(),
        ]);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 401);
        }

        if ($user->isAdmin() && Route::has('admin.login')) {
            return redirect()->route('admin.login')->with('status', $message);
        }

        return redirect()->route('login')->with('status', $message);
    }

    private function isSessionBackedLogin(Request $request): bool
    {
        return $request->session()->has(Auth::guard('web')->getName());
    }

    private static function computeUserAgentHash(Request $request): string
    {
        $ua = strtolower(trim((string) $request->userAgent()));

        return hash_hmac('sha256', 'ua:'.$ua, (string) config('app.key'));
    }

    private static function computeOwnerMac(int $userId): string
    {
        return hash_hmac('sha256', 'uid:'.$userId, (string) config('app.key'));
    }
}
