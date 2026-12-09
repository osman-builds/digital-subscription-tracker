<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\RenewalReminderNotification;
use App\Services\SecurityBanService;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Fixtures\SimulatedServerException;
use Tests\TestCase;

class RenewalReminderTest extends TestCase
{
    use RefreshDatabase;

    private const REMIND_3D_CMD = 'subscriptions:remind --days=3';

    public function test_renewal_notification_dynamically_formats_in_user_preferred_base_currency(): void
    {
        $user = User::factory()->create([
            'email' => 'realuser@gmail.com',
            'name' => 'Osman',
        ]);

        $user->settings()->create([
            'base_currency' => 'KES',
            'alert_3_days' => true,
            'alert_7_days' => true,
        ]);

        $category = Category::create([
            'name' => 'Streaming',
            'color' => '#10b981',
            'user_id' => $user->id,
        ]);

        $sub = Subscription::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Netflix Premium',
            'amount' => 15.99,
            'currency' => 'USD',
            'amount_myr' => 71.48,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDay()->toDateString(),
        ]);

        $notification = new RenewalReminderNotification(collect([$sub]));
        $mail = $notification->toMail($user);

        $rendered = implode("\n", $mail->introLines);

        $this->assertStringContainsString('KSh', $rendered);
        $this->assertStringContainsString('Netflix Premium', $rendered);
        $this->assertStringContainsString('USD', $rendered);
    }

    public function test_remind_command_skips_demo_and_test_and_unverified_users(): void
    {
        Notification::fake();

        $demoUser = User::factory()->create([
            'email' => 'demo@subtracker.test',
            'email_verified_at' => now(),
        ]);

        $demoUser->settings()->create([
            'base_currency' => 'MYR',
            'alert_3_days' => true,
            'alert_7_days' => true,
        ]);

        $unverifiedUser = User::factory()->create([
            'email' => 'unverified@example.com',
            'email_verified_at' => null,
        ]);

        $unverifiedUser->settings()->create([
            'base_currency' => 'USD',
            'alert_3_days' => true,
            'alert_7_days' => true,
        ]);

        $category = Category::create([
            'name' => 'General',
            'color' => '#3b82f6',
            'user_id' => null,
        ]);

        Subscription::create([
            'user_id' => $demoUser->id,
            'category_id' => $category->id,
            'name' => 'Demo Subscription',
            'amount' => 20.00,
            'currency' => 'MYR',
            'amount_myr' => 20.00,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDays(2)->toDateString(),
        ]);

        Subscription::create([
            'user_id' => $unverifiedUser->id,
            'category_id' => $category->id,
            'name' => 'Unverified Subscription',
            'amount' => 50.00,
            'currency' => 'USD',
            'amount_myr' => 220.00,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->artisan(self::REMIND_3D_CMD)
            ->expectsOutputToContain('Skipping unverified/demo user demo@subtracker.test')
            ->expectsOutputToContain('Skipping unverified/demo user unverified@example.com')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_remind_command_sends_notification_to_verified_real_users(): void
    {
        Notification::fake();

        $realUser = User::factory()->create([
            'email' => 'verified.owner@gmail.com',
            'email_verified_at' => now(),
        ]);

        $realUser->settings()->create([
            'base_currency' => 'KES',
            'alert_3_days' => true,
            'alert_7_days' => true,
        ]);

        $category = Category::create([
            'name' => 'Productivity',
            'color' => '#8b5cf6',
            'user_id' => $realUser->id,
        ]);

        Subscription::create([
            'user_id' => $realUser->id,
            'category_id' => $category->id,
            'name' => 'GitHub Copilot',
            'amount' => 10.00,
            'currency' => 'USD',
            'amount_myr' => 44.70,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDay()->toDateString(),
        ]);

        $this->artisan(self::REMIND_3D_CMD)
            ->expectsOutputToContain('Sent reminder email to: verified.owner@gmail.com')
            ->assertSuccessful();

        Notification::assertSentTo($realUser, RenewalReminderNotification::class);
    }

    public function test_seven_day_and_three_day_reminders_respect_user_preferences_and_avoid_same_day_duplicates(): void
    {
        Notification::fake();

        $category = Category::create(['name' => 'Cloud', 'color' => '#0ea5e9', 'user_id' => null]);

        // User 1: Only 7-day reminders enabled
        $sevenOnly = User::factory()->create(['email' => 'sevenonly@gmail.com', 'email_verified_at' => now()]);
        $sevenOnly->settings()->create(['base_currency' => 'USD', 'alert_7_days' => true, 'alert_3_days' => false]);
        Subscription::create([
            'user_id' => $sevenOnly->id,
            'category_id' => $category->id,
            'name' => 'AWS Lightsail',
            'amount' => 12.00,
            'currency' => 'USD',
            'amount_myr' => 53.64,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDays(6)->toDateString(),
        ]);

        // User 2: Only 3-day reminders enabled (has a 6-day renewal that must NOT trigger 7d)
        $threeOnly = User::factory()->create(['email' => 'threeonly@gmail.com', 'email_verified_at' => now()]);
        $threeOnly->settings()->create(['base_currency' => 'USD', 'alert_7_days' => false, 'alert_3_days' => true]);
        Subscription::create([
            'user_id' => $threeOnly->id,
            'category_id' => $category->id,
            'name' => 'Notion Plus',
            'amount' => 10.00,
            'currency' => 'USD',
            'amount_myr' => 44.70,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDays(2)->toDateString(),
        ]);

        // User 3: Both 7-day and 3-day reminders enabled, with a 2-day renewal (must only receive 3d, not double-emailed)
        $bothEnabled = User::factory()->create(['email' => 'bothenabled@gmail.com', 'email_verified_at' => now()]);
        $bothEnabled->settings()->create(['base_currency' => 'USD', 'alert_7_days' => true, 'alert_3_days' => true]);
        Subscription::create([
            'user_id' => $bothEnabled->id,
            'category_id' => $category->id,
            'name' => 'Spotify Family',
            'amount' => 16.99,
            'currency' => 'USD',
            'amount_myr' => 75.95,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDays(2)->toDateString(),
        ]);

        // Run both daily scheduled reminder windows back-to-back
        $this->artisan('subscriptions:remind --days=7')->assertSuccessful();
        $this->artisan(self::REMIND_3D_CMD)->assertSuccessful();

        Notification::assertSentToTimes($sevenOnly, RenewalReminderNotification::class, 1);
        Notification::assertSentToTimes($threeOnly, RenewalReminderNotification::class, 1);
        Notification::assertSentToTimes($bothEnabled, RenewalReminderNotification::class, 1);
    }

    public function test_remind_command_skips_permanently_banned_users(): void
    {
        Notification::fake();

        $bannedUser = User::factory()->create([
            'email' => 'banned.member@gmail.com',
            'email_verified_at' => now(),
        ]);
        $bannedUser->settings()->create(['base_currency' => 'USD', 'alert_3_days' => true, 'alert_7_days' => true]);

        app(SecurityBanService::class)->banUser($bannedUser, 'Abuse ban for reminder test');

        Subscription::create([
            'user_id' => $bannedUser->id,
            'name' => 'Banned User Service',
            'amount' => 15.00,
            'currency' => 'USD',
            'amount_myr' => 67.05,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->subMonth()->toDateString(),
            'next_billing_date' => now()->addDay()->toDateString(),
        ]);

        $this->artisan(self::REMIND_3D_CMD)
            ->expectsOutputToContain('Skipping permanently banned user banned.member@gmail.com')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_remind_command_isolates_per_user_dispatch_failures_so_remaining_users_still_notify(): void
    {
        $failingUser = User::factory()->create([
            'email' => 'failing.mail@gmail.com',
            'email_verified_at' => now(),
        ]);
        $failingUser->settings()->create(['base_currency' => 'USD', 'alert_3_days' => true, 'alert_7_days' => true]);

        $healthyUser = User::factory()->create([
            'email' => 'healthy.mail@gmail.com',
            'email_verified_at' => now(),
        ]);
        $healthyUser->settings()->create(['base_currency' => 'USD', 'alert_3_days' => true, 'alert_7_days' => true]);

        foreach ([$failingUser, $healthyUser] as $idx => $target) {
            Subscription::create([
                'user_id' => $target->id,
                'name' => "Plan {$idx}",
                'amount' => 12.00,
                'currency' => 'USD',
                'amount_myr' => 53.64,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'start_date' => now()->subMonth()->toDateString(),
                'next_billing_date' => now()->addDay()->toDateString(),
            ]);
        }

        $notifiedEmails = [];
        $dispatcher = new class($failingUser->email, $notifiedEmails) implements Dispatcher
        {
            /** @var array<int, string> */
            public array $sent;

            public function __construct(
                private readonly string $failEmail,
                array &$sentRef,
            ) {
                $this->sent = &$sentRef;
            }

            public function send($notifiables, $notification): void
            {
                $this->sendNow($notifiables, $notification);
            }

            public function sendNow($notifiables, $notification, ?array $channels = null): void
            {
                $target = is_iterable($notifiables) ? collect($notifiables)->first() : $notifiables;
                if ($target instanceof User && $target->email === $this->failEmail) {
                    throw new SimulatedServerException('Simulated SMTP failure');
                }
                if ($target instanceof User) {
                    $this->sent[] = $target->email;
                }
            }
        };

        $this->app->instance(Dispatcher::class, $dispatcher);

        $this->artisan(self::REMIND_3D_CMD)
            ->expectsOutputToContain('Failed to notify failing.mail@gmail.com')
            ->expectsOutputToContain('Completed. Successfully notified 1 user(s).')
            ->assertSuccessful();

        $this->assertSame(['healthy.mail@gmail.com'], $notifiedEmails);
    }
}
