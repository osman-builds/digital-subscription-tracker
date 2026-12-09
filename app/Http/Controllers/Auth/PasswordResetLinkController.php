<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public const MAX_RESETS_PER_EMAIL = 3;

    public const EMAIL_DECAY_SECONDS = 1800;

    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request without leaking account existence
     * and while preventing cross-IP email bombing against a single target inbox.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim((string) $request->input('email')));
        $emailKey = 'forgot-password:email:'.hash('sha256', $email);
        $isAdminEmail = User::where('email', $email)->where('is_admin', true)->exists();

        if (! $isAdminEmail
            && ! User::isNonRoutableEmail($email)
            && ! RateLimiter::tooManyAttempts($emailKey, self::MAX_RESETS_PER_EMAIL)) {
            RateLimiter::hit($emailKey, self::EMAIL_DECAY_SECONDS);
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with('status', __('passwords.sent'));
    }
}
