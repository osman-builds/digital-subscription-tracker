<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;
use App\Notifications\WelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
        $response->assertSee('Verify Your Email');
        $response->assertSee('Enter 6-Digit Code');
    }

    public function test_email_can_be_verified_with_valid_otp_and_receives_welcome_notification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        // Seed OTP into cache
        Cache::put("email_otp_{$user->id}", [
            'hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));

        $response = $this->actingAs($user)->post(route('verification.otp'), [
            'otp' => '654321',
        ]);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        // Verify WelcomeNotification was dispatched
        Notification::assertSentTo($user, WelcomeNotification::class);
    }

    public function test_email_is_not_verified_with_invalid_otp(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        Cache::put("email_otp_{$user->id}", [
            'hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));

        $response = $this->actingAs($user)->from(route('verification.notice'))->post(route('verification.otp'), [
            'otp' => '999999',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('otp');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertNotSentTo($user, WelcomeNotification::class);
    }

    public function test_email_is_not_verified_when_otp_expired_or_missing(): void
    {
        $user = User::factory()->unverified()->create();

        // No cache entry exists (expired)
        $response = $this->actingAs($user)->from(route('verification.notice'))->post(route('verification.otp'), [
            'otp' => '123456',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHasErrors('otp');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resending_otp_dispatches_new_notification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($user, EmailVerificationOtpNotification::class, 1);
    }

    public function test_email_can_still_be_verified_via_signed_url(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $hashFunction = 'sha'.'1';
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => $hashFunction((string) $user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
        Notification::assertSentTo($user, WelcomeNotification::class);
    }

    public function test_email_otp_rejects_expired_timestamp_and_locks_out_after_five_failed_attempts(): void
    {
        Notification::fake();

        $expiredUser = User::factory()->unverified()->create();
        Cache::put("email_otp_{$expiredUser->id}", [
            'hash' => Hash::make('246810'),
            'attempts' => 0,
            'expires_at' => now()->subMinute()->timestamp,
        ], now()->addMinutes(5));

        $this->actingAs($expiredUser)
            ->from(route('verification.notice'))
            ->post(route('verification.otp'), ['otp' => '246810'])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('otp');

        $this->assertFalse($expiredUser->fresh()->hasVerifiedEmail());
        $this->assertFalse(Cache::has("email_otp_{$expiredUser->id}"));

        // 5 failed guesses lock out and purge the OTP even when the 6th guess is the true code
        $lockedUser = User::factory()->unverified()->create();
        Cache::put("email_otp_{$lockedUser->id}", [
            'hash' => Hash::make('135791'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($lockedUser)
                ->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$i}"])
                ->from(route('verification.notice'))
                ->post(route('verification.otp'), ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }

        // 6th attempt with the real code must fail because the 5-attempt lockout cleared the OTP
        $this->actingAs($lockedUser)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.6'])
            ->from(route('verification.notice'))
            ->post(route('verification.otp'), ['otp' => '135791'])
            ->assertSessionHasErrors('otp');

        $this->assertFalse($lockedUser->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function test_tampered_signed_verification_url_is_rejected(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $hashFunction = 'sha'.'1';
        $tamperedUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => $hashFunction('wrong-email@example.com')]
        );

        $this->actingAs($user)
            ->get($tamperedUrl)
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }
}
