<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\SecurityBanService;
use App\Support\IpNormalizer;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Strict authentication request for the isolated administrator portal.
 * Actively escalates repeated failures or hammering into an unlimited permanent IP/device ban.
 */
class AdminLoginRequest extends FormRequest
{
    public const MAX_IP_ATTEMPTS = 5;

    public const MAX_ACCOUNT_ATTEMPTS = 8;

    public const LOCKOUT_DECAY_SECONDS = 900;

    private const FAILED_ATTEMPT_OFFENSE_WEIGHT = 2;

    private const MSG_PERMANENTLY_RESTRICTED = 'Access permanently restricted due to repeated malicious or automated activity.';

    /**
     * Precomputed bcrypt hash used for constant-time verification when an email does not exist.
     */
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function authorize(): bool
    {
        return true;
    }

    /**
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
     * Verify credentials strictly against verified administrator accounts.
     *
     * @throws HttpResponseException
     * @throws ValidationException
     */
    public function authenticateAdmin(): User
    {
        $this->ensureIsNotRateLimited();

        $normalizedEmail = Str::lower(trim($this->string('email')->toString()));
        $password = $this->string('password')->toString();

        $candidate = User::where('email', $normalizedEmail)->first();
        $hashToCheck = $candidate instanceof User ? (string) $candidate->password : self::DUMMY_BCRYPT_HASH;
        $passwordMatches = Hash::check($password, $hashToCheck);

        if (! $candidate instanceof User
            || ! $candidate->isAdmin()
            || ! $candidate->hasRealVerifiedEmail()
            || ! $passwordMatches) {
            $this->handleFailedAttempt();
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->accountThrottleKey());
        app(SecurityBanService::class)->clearActorOffenses($this);

        return $candidate;
    }

    /**
     * @throws HttpResponseException
     */
    public function ensureIsNotRateLimited(): void
    {
        $tooMany = RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_IP_ATTEMPTS)
            || RateLimiter::tooManyAttempts($this->accountThrottleKey(), self::MAX_ACCOUNT_ATTEMPTS);

        if (! $tooMany) {
            return;
        }

        event(new Lockout($this));

        app(SecurityBanService::class)->banActorFromRequest(
            $this,
            'Automated brute-force hammering on isolated admin login portal'
        );

        throw new HttpResponseException(response(self::MSG_PERMANENTLY_RESTRICTED, 403));
    }

    public function throttleKey(): string
    {
        return 'admin-login:'.Str::transliterate(Str::lower(trim($this->string('email')->toString()))).'|'.IpNormalizer::securityBucket((string) $this->ip());
    }

    public function accountThrottleKey(): string
    {
        return 'admin-login-account:'.hash('sha256', Str::lower(trim($this->string('email')->toString())));
    }

    /**
     * @throws HttpResponseException
     * @throws ValidationException
     */
    private function handleFailedAttempt(): never
    {
        RateLimiter::hit($this->throttleKey(), self::LOCKOUT_DECAY_SECONDS);
        RateLimiter::hit($this->accountThrottleKey(), self::LOCKOUT_DECAY_SECONDS);

        $banned = app(SecurityBanService::class)->recordMaliciousOffense(
            $this,
            'Repeated failed sign-in attempts on isolated admin portal',
            self::FAILED_ATTEMPT_OFFENSE_WEIGHT
        );

        if ($banned) {
            throw new HttpResponseException(response(self::MSG_PERMANENTLY_RESTRICTED, 403));
        }

        throw ValidationException::withMessages([
            'email' => trans('auth.failed'),
        ]);
    }
}
