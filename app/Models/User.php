<?php

namespace App\Models;

use App\Notifications\EmailVerificationOtpNotification;
use App\Services\SandboxService;
use Database\Factories\UserFactory;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed', // bcrypt is used automatically via this cast
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasOne<UserSetting, $this>
     */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * @return HasMany<BillingEvent, $this>
     */
    public function billingEvents(): HasMany
    {
        return $this->hasMany(BillingEvent::class);
    }

    /**
     * @return HasMany<InsightAlert, $this>
     */
    public function insightAlerts(): HasMany
    {
        return $this->hasMany(InsightAlert::class);
    }

    /**
     * @return HasMany<AiExtractionAudit, $this>
     */
    public function aiExtractionAudits(): HasMany
    {
        return $this->hasMany(AiExtractionAudit::class);
    }

    /**
     * Determine whether this account is a verified platform administrator.
     * Never grants admin privileges to the shared demo/sandbox account.
     */
    public function isAdmin(): bool
    {
        return ! $this->isSandbox() && (bool) $this->is_admin;
    }

    /**
     * Determine whether this account is the isolated demo/sandbox user.
     */
    public function isSandbox(): bool
    {
        if ((int) $this->id === SandboxService::SANDBOX_USER_ID) {
            return true;
        }

        $demoEmail = strtolower((string) config('demo.email', 'demo@subtracker.test'));

        return strtolower((string) $this->email) === $demoEmail;
    }

    /**
     * Determine whether an email belongs to a reserved/non-routable domain.
     */
    public static function isNonRoutableEmail(?string $email): bool
    {
        if ($email === null || $email === '') {
            return true;
        }

        $lower = strtolower(trim($email));
        $demoEmail = strtolower((string) config('demo.email', 'demo@subtracker.test'));
        $blockedSuffixes = ['.test', '.invalid', '.local', '.example', '.localhost'];

        $hasBlockedSuffix = collect($blockedSuffixes)->contains(
            fn (string $suffix): bool => str_ends_with($lower, $suffix)
        );

        return $lower === $demoEmail || $hasBlockedSuffix;
    }

    /**
     * Determine whether the user is a real account with a verified routable email.
     */
    public function hasRealVerifiedEmail(): bool
    {
        return ! is_null($this->email_verified_at)
            && ! $this->isSandbox()
            && ! self::isNonRoutableEmail($this->email);
    }

    /** Get settings, returning session-only settings for sandbox users */
    public function getSettings(): UserSetting
    {
        if ($this->isSandbox()) {
            return app(SandboxService::class)->getSettings($this->id);
        }

        if ($this->relationLoaded('settings') && $this->getRelation('settings') instanceof UserSetting) {
            return $this->getRelation('settings');
        }

        $setting = UserSetting::forUser($this->id);
        $this->setRelation('settings', $setting);

        return $setting;
    }

    /**
     * Determine if the user has verified their email address.
     * The demo/sandbox account skips email OTP verification.
     */
    public function hasVerifiedEmail(): bool
    {
        if ($this->isSandbox()) {
            return true;
        }

        return ! is_null($this->email_verified_at);
    }

    /**
     * Send the email verification OTP notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        if ($this->isSandbox() || self::isNonRoutableEmail($this->email)) {
            return;
        }

        $otp = (string) random_int(100000, 999999);

        $expiresAt = now()->addMinutes(10);

        Cache::put(
            'email_otp_'.$this->id,
            [
                'hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => $expiresAt->timestamp,
            ],
            $expiresAt
        );

        $this->notify(new EmailVerificationOtpNotification($otp));
    }

    /**
     * Verify the entered 6-digit email OTP atomically without extending expiration on failed attempts.
     */
    public function verifyEmailOtp(string $enteredOtp): bool
    {
        return (bool) Cache::lock('email_otp_lock:'.$this->id, 5)->block(5, function () use ($enteredOtp): bool {
            $key = 'email_otp_'.$this->id;
            $data = Cache::get($key);
            $expiresAt = is_array($data) ? (int) ($data['expires_at'] ?? 0) : 0;

            if (! is_array($data)
                || ! isset($data['hash'])
                || ($data['attempts'] ?? 0) >= 5
                || ($expiresAt > 0 && $expiresAt < now()->timestamp)) {
                Cache::forget($key);

                return false;
            }

            $data['attempts'] = ($data['attempts'] ?? 0) + 1;
            $remainingSeconds = $expiresAt > 0 ? max(1, $expiresAt - now()->timestamp) : 600;
            Cache::put($key, $data, now()->addSeconds($remainingSeconds));

            $isValid = Hash::check($enteredOtp, (string) $data['hash']);
            if ($isValid) {
                Cache::forget($key);
                $this->markEmailAsVerified();
                event(new Verified($this));
            } elseif ($data['attempts'] >= 5) {
                Cache::forget($key);
            }

            return $isValid;
        });
    }
}
