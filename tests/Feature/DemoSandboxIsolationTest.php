<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Services\SandboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DemoSandboxIsolationTest extends TestCase
{
    use RefreshDatabase;

    private const DEMO_EMAIL = 'demo@subtracker.test';

    private const SANDBOX_HOBBY = 'Sandbox Hobby';

    public function test_sandbox_launch_requires_turnstile_when_configured_and_blocks_honeypot(): void
    {
        config()->set('services.turnstile.site_key', 'sandbox-site-key');
        config()->set('services.turnstile.secret_key', 'sandbox-secret-key');
        config()->set('services.turnstile.hostnames', ['mysubshield.me']);

        $page = $this->get(route('demo.show'));
        $page->assertOk();
        $page->assertSee('cf-turnstile', false);

        $honeypotBlocked = $this->post(route('demo.start'), [
            'website_hp' => 'https://bot.invalid',
            'cf-turnstile-response' => 'token',
        ]);
        $honeypotBlocked->assertSessionHasErrors('email');
        $this->assertGuest();

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
                ->push(['success' => false], 200)
                ->push(['success' => true, 'hostname' => 'mysubshield.me', 'action' => 'sandbox'], 200),
        ]);

        $failed = $this->post(route('demo.start'), [
            'cf-turnstile-response' => 'bad-token',
        ]);
        $failed->assertSessionHasErrors('email');
        $this->assertGuest();

        $passed = $this->post(route('demo.start'), [
            'cf-turnstile-response' => 'good-token',
        ]);
        $passed->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isSandbox());
    }

    public function test_sandbox_modifications_stay_in_session_and_never_write_to_database(): void
    {
        Category::create(['name' => 'Entertainment', 'color' => '#ef4444', 'user_id' => null]);

        $this->post(route('demo.start'))->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Exit Demo');

        $this->post(route('categories.store'), [
            'name' => self::SANDBOX_HOBBY,
            'color' => '#14b8a6',
        ])->assertRedirect(route('categories.index'));

        $this->get(route('categories.index'))
            ->assertOk()
            ->assertSee(self::SANDBOX_HOBBY);

        $this->assertDatabaseMissing('categories', ['name' => self::SANDBOX_HOBBY]);

        $this->post(route('subscriptions.store'), [
            'name' => 'Tester Only Service',
            'amount' => '19.99',
            'currency' => 'MYR',
            'billing_cycle' => 'monthly',
            'start_date' => '2026-11-01',
            'next_billing_date' => '2026-12-01',
            'status' => 'active',
            'category_id' => 100001,
            'website_url' => 'https://tester.example.com',
        ])->assertRedirect(route('subscriptions.index'));

        $this->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee('Tester Only Service');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('user_settings', 0);
    }

    public function test_sandbox_session_expires_automatically_after_configured_ttl_and_returns_json_401(): void
    {
        config()->set('demo.sandbox_ttl_minutes', 10);

        $this->post(route('demo.start'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        // Still valid at 9 minutes (just before the 10-minute TTL boundary)
        $this->travel(9)->minutes();
        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticated();

        // Expired at 11 minutes: HTML request redirects to demo launchpad and logs out
        $this->travel(2)->minutes();
        $this->get(route('dashboard'))->assertRedirect(route('demo.show'));
        $this->assertGuest();

        // Expired JSON/API request returns 401 JSON without leaking data
        $this->post(route('demo.start'))->assertRedirect(route('dashboard'));
        $this->travel(11)->minutes();
        $this->postJson(route('ai.copilot'), ['query' => 'What is my monthly spend?'])
            ->assertStatus(401)
            ->assertJson(['ok' => false]);
        $this->assertGuest();
    }

    public function test_direct_password_login_for_demo_account_is_disabled_by_default(): void
    {
        User::factory()->create([
            'email' => self::DEMO_EMAIL,
            'password' => bcrypt('StrongPassword99!'),
        ]);

        $response = $this->post('/login', [
            'email' => self::DEMO_EMAIL,
            'password' => 'StrongPassword99!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_external_apis_and_emails_are_blocked_for_sandbox_and_unverified_and_fake_emails(): void
    {
        Notification::fake();
        Http::fake();

        $this->post(route('demo.start'))->assertRedirect(route('dashboard'));

        $this->getJson(route('subscriptions.resolve_icon', ['domain' => 'netflix.com']))
            ->assertStatus(403);

        $this->patch(route('settings.preferences'), [
            'base_currency' => 'USD',
            'alert_7_days' => '1',
            'alert_3_days' => '1',
        ])->assertRedirect();

        $this->assertFalse(auth()->user()->getSettings()->alert_7_days);
        $this->assertFalse(auth()->user()->getSettings()->alert_3_days);
        $this->assertSame('USD', auth()->user()->getSettings()->base_currency);
        $this->assertDatabaseCount('user_settings', 0);

        $this->post(route('logout'))->assertRedirect('/');

        $unverified = User::factory()->unverified()->create(['email' => 'pending@example.com']);
        $this->actingAs($unverified)
            ->getJson(route('subscriptions.resolve_icon', ['domain' => 'netflix.com']))
            ->assertStatus(403);

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Fake Clone',
            'email' => 'clone@attacker.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'clone@attacker.test']);

        $this->post('/forgot-password', ['email' => self::DEMO_EMAIL])->assertRedirect();
        $this->post('/forgot-password', ['email' => 'clone@attacker.invalid'])->assertRedirect();

        Http::assertNothingSent();
        Notification::assertNothingSent();
    }

    public function test_demo_sandbox_prepopulates_rich_structured_intelligence_data_and_isolated_stores(): void
    {
        $this->post(route('demo.start'))->assertRedirect(route('dashboard'));

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Netflix');
        $dashboard->assertSee('ChatGPT Plus');
        $dashboard->assertSee('Optimization Score');
        $dashboard->assertSee('Overlap(s)');
        $dashboard->assertSee('id="sandboxCountdown"', false);
        $dashboard->assertSee('Temporary Demo');

        $expenditure = $this->get(route('expenditure.index'));
        $expenditure->assertOk();
        $expenditure->assertSee('12-Month Cashflow Spike Forecast');
        $expenditure->assertSee('Price Creep Tracker');
        $expenditure->assertSee('Billing History');

        $subscriptions = app(SandboxService::class)->rawSubscriptions(SandboxService::SANDBOX_USER_ID);
        $netflix = collect($subscriptions)->firstWhere('name', 'Netflix');
        $this->assertNotNull($netflix);
        $this->assertFalse((bool) session('sandbox.materialized'));

        $netflixPage = $this->get(route('subscriptions.show', $netflix['id']));
        $netflixPage->assertOk();
        $netflixPage->assertSee('Price Change History');
        $netflixPage->assertSee('Billing Ledger History');
        $netflixPage->assertSee('10.7%');

        $applyResponse = $this->post(route('subscriptions.apply_receipt', $netflix['id']), [
            'amount' => '17.99',
            'currency' => 'USD',
            'billing_cycle' => 'monthly',
            'next_billing_date' => now()->addMonth()->toDateString(),
            'input_source' => 'ai_image',
        ]);
        $applyResponse->assertRedirect(route('subscriptions.show', $netflix['id']));
        $this->assertTrue((bool) session('sandbox.materialized'));

        $updatedNetflixPage = $this->get(route('subscriptions.show', $netflix['id']));
        $updatedNetflixPage->assertOk();
        $updatedNetflixPage->assertSee('17.99');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('billing_events', 0);
        $this->assertDatabaseCount('subscription_price_histories', 0);
        $this->assertDatabaseCount('insight_alerts', 0);
        $this->assertDatabaseCount('user_settings', 0);
    }
}
