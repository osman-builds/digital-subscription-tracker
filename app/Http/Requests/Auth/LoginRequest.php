<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\SecurityBanService;
use App\Support\IpNormalizer;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public const MAX_IP_ATTEMPTS = 5;

    public const MAX_ACCOUNT_ATTEMPTS = 15;

    public const ACCOUNT_DECAY_SECONDS = 900;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:128'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $normalizedEmail = Str::lower(trim($this->string('email')->toString()));
        $candidate = User::where('email', $normalizedEmail)->first();

        if ($candidate instanceof User && $candidate->isAdmin()) {
            // Constant-time password check prevents timing oracles while strictly blocking admin login on public /login
            Hash::check($this->string('password')->toString(), (string) $candidate->password);
            $this->recordFailedLoginAttempt();
        }

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $this->recordFailedLoginAttempt();
        }

        $authenticatedUser = Auth::user();
        if ($authenticatedUser instanceof User && app(SecurityBanService::class)->isUserBanned($authenticatedUser)) {
            app(SecurityBanService::class)->banActorFromRequest($this, 'Login attempt on permanently banned account');
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This account has been permanently suspended due to repeated malicious activity.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->accountThrottleKey());
    }

    /**
     * Ensure the login request is not rate limited by IP+email or distributed per-account lockout.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $exceededKey = null;

        if (RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_IP_ATTEMPTS)) {
            $exceededKey = $this->throttleKey();
        } elseif (RateLimiter::tooManyAttempts($this->accountThrottleKey(), self::MAX_ACCOUNT_ATTEMPTS)) {
            $exceededKey = $this->accountThrottleKey();
        }

        if ($exceededKey === null) {
            return;
        }

        event(new Lockout($this));

        app(SecurityBanService::class)->recordMaliciousOffense(
            $this,
            'Continuous login brute-force or credential-stuffing break-in attempt',
            2
        );

        $seconds = RateLimiter::availableIn($exceededKey);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.IpNormalizer::securityBucket((string) $this->ip()));
    }

    /**
     * Get the distributed per-account throttle key to block proxy-rotated credential stuffing.
     */
    public function accountThrottleKey(): string
    {
        return 'login-account:'.hash('sha256', Str::lower(trim($this->string('email')->toString())));
    }

    /**
     * @throws ValidationException
     */
    private function recordFailedLoginAttempt(): never
    {
        RateLimiter::hit($this->throttleKey());
        RateLimiter::hit($this->accountThrottleKey(), self::ACCOUNT_DECAY_SECONDS);

        throw ValidationException::withMessages([
            'email' => trans('auth.failed'),
        ]);
    }
}
