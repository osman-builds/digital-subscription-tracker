<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use App\Services\BotDefenseService;
use App\Services\BrandIconService;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_concierge_blocks_automated_script_user_agents_and_jailed_ips(): void
    {
        $this->withHeaders(['User-Agent' => 'curl/8.5.0'])
            ->postJson(route('ai.concierge'), ['query' => 'How does SubShield work?'])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);

        $this->withHeaders(['User-Agent' => 'axios/1.7.2'])
            ->postJson(route('ai.concierge'), ['query' => 'Hello'])
            ->assertStatus(403);

        $botDefense = app(BotDefenseService::class);
        for ($i = 0; $i < BotDefenseService::MAX_VIOLATIONS; $i++) {
            $botDefense->recordViolation('198.51.100.77');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0'])
            ->postJson(route('ai.concierge'), ['query' => 'Hello'])
            ->assertStatus(429)
            ->assertJson(['ok' => false]);
    }

    public function test_subscription_validation_rejects_unbounded_amount_and_description(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('subscriptions.store'), [
                'name' => 'Oversized Plan',
                'description' => str_repeat('A', 600),
                'amount' => 99999999.99,
                'currency' => 'USD',
                'billing_cycle' => 'monthly',
                'start_date' => now()->toDateString(),
                'next_billing_date' => now()->addMonth()->toDateString(),
                'status' => 'active',
            ])
            ->assertSessionHasErrors(['description', 'amount']);
    }

    public function test_brand_icon_service_rejects_internal_and_ip_hosts(): void
    {
        $service = app(BrandIconService::class);

        $this->assertSame('', $service->cleanHost('169.254.169.254'));
        $this->assertSame('', $service->cleanHost('http://127.0.0.1:8080/admin'));
        $this->assertSame('', $service->cleanHost('metadata.google.internal'));
        $this->assertSame('', $service->cleanHost('printer.local'));
        $this->assertSame('netflix.com', $service->cleanHost('https://www.netflix.com/browse'));
    }

    public function test_csv_export_neutralizes_leading_whitespace_formula_injection(): void
    {
        $user = User::factory()->create(['name' => ' =SUM(1+1)']);
        $sub = Subscription::create([
            'user_id' => $user->id,
            'name' => ' +cmd|calc',
            'amount' => 9.99,
            'currency' => 'USD',
            'amount_myr' => 44.50,
            'billing_cycle' => 'monthly',
            'start_date' => now()->toDateString(),
            'next_billing_date' => now()->addMonth()->toDateString(),
            'status' => 'active',
            'notes' => '|powershell',
        ]);

        $response = app(ReportExportService::class)->streamSubscriptionsCsv($user, collect([$sub]), 'USD');
        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString("' =SUM(1+1)", $csv);
        $this->assertStringContainsString("' +cmd|calc", $csv);
        $this->assertStringContainsString("'|powershell", $csv);
    }

    public function test_sandbox_logout_with_register_flag_redirects_directly_to_register(): void
    {
        $this->post(route('demo.start'))
            ->assertRedirect(route('dashboard'));

        $this->post(route('logout'), ['register' => 1])
            ->assertRedirect(route('register'));

        $this->assertGuest();
    }
}
