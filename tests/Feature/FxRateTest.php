<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use App\Services\FxRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class FxRateTest extends TestCase
{
    use RefreshDatabase;

    private const CONFIG_FX_KEY = 'services.exchangerate.key';

    public function test_fx_service_uses_keyed_api_when_available(): void
    {
        config([
            self::CONFIG_FX_KEY => 'test-api-key',
            'services.exchangerate.base_url' => 'https://v6.exchangerate-api.com/v6',
        ]);

        Http::fake([
            'https://v6.exchangerate-api.com/v6/test-api-key/latest/USD' => Http::response([
                'result' => 'success',
                'conversion_rates' => [
                    'USD' => 1,
                    'MYR' => 4.20,
                    'EUR' => 0.84,
                ],
            ], 200),
        ]);

        Cache::forget('fx_rates_myr');

        $service = app(FxRateService::class);
        $rates = $service->getRates();

        $this->assertEquals(4.20, $rates['USD']);
        $this->assertEquals(5.00, $rates['EUR']); // 4.20 / 0.84 = 5.00
        $this->assertFalse($service->isFallback());
        $this->assertNotNull($service->lastUpdated());
    }

    public function test_fx_service_falls_back_to_open_public_endpoint_when_no_key_is_set(): void
    {
        config([self::CONFIG_FX_KEY => '']);

        Http::fake([
            'https://open.er-api.com/v6/latest/USD' => Http::response([
                'result' => 'success',
                'rates' => [
                    'USD' => 1,
                    'MYR' => 4.00,
                    'GBP' => 0.80,
                ],
            ], 200),
        ]);

        Cache::forget('fx_rates_myr');

        $service = app(FxRateService::class);
        $rates = $service->getRates();

        $this->assertEquals(4.00, $rates['USD']);
        $this->assertEquals(5.00, $rates['GBP']); // 4.00 / 0.80 = 5.00
        $this->assertFalse($service->isFallback());
    }

    public function test_fx_service_drops_to_hardcoded_rates_when_all_network_requests_fail(): void
    {
        config([self::CONFIG_FX_KEY => '']);

        Http::fake([
            '*' => Http::response('Server Error', 500),
        ]);

        Cache::forget('fx_rates_myr');

        $service = app(FxRateService::class);
        $rates = $service->getRates();

        $this->assertEquals(4.47, $rates['USD']);
        $this->assertTrue($service->isFallback());
    }

    public function test_artisan_fx_refresh_command_updates_subscription_amounts(): void
    {
        $user = User::factory()->create();

        $sub = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Figma Pro',
            'amount' => 10.00,
            'currency' => 'USD',
            'amount_myr' => 10.00,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'next_billing_date' => now()->addMonth()->toDateString(),
        ]);

        Http::fake([
            '*' => Http::response([
                'result' => 'success',
                'rates' => [
                    'USD' => 1,
                    'MYR' => 4.50,
                ],
            ], 200),
        ]);

        $this->artisan('fx:refresh --force')
            ->assertSuccessful();

        $sub->refresh();
        $this->assertEquals(45.00, (float) $sub->amount_myr);
    }

    public function test_fx_service_memoizes_rates_within_a_single_request(): void
    {
        Cache::put('fx_rates_myr', ['USD' => 4.50, 'EUR' => 4.95, 'MYR' => 1.00], 3600);

        $first = app(FxRateService::class);
        $second = app(FxRateService::class);
        $this->assertSame($first, $second);

        $this->assertEquals(45.00, $first->convert(10.00, 'USD', 'MYR'));
        Cache::forget('fx_rates_myr');
        // Still served from request-scoped in-memory cache without re-querying cache backend
        $this->assertEquals(45.00, $second->convert(10.00, 'USD', 'MYR'));
    }

    public function test_fx_fallback_rates_expire_after_retry_cooldown_and_recover_live_rates(): void
    {
        config([self::CONFIG_FX_KEY => '']);

        Http::fake([
            'https://open.er-api.com/v6/latest/USD' => Http::sequence()
                ->push('Service Unavailable', 503)
                ->push([
                    'result' => 'success',
                    'rates' => [
                        'USD' => 1,
                        'MYR' => 4.15,
                        'EUR' => 0.83,
                    ],
                ], 200),
        ]);

        Cache::flush();

        // First request fails upstream and enters 10-minute fallback retry cooldown
        $initial = new FxRateService;
        $fallbackRates = $initial->getRates();
        $this->assertEquals(4.47, $fallbackRates['USD']);
        $this->assertTrue($initial->isFallback());

        // Still cached during the 10-minute cooldown window (no extra HTTP call at 5 min)
        $this->travel(5)->minutes();
        $midCooldown = new FxRateService;
        $this->assertEquals(4.47, $midCooldown->getRates()['USD']);
        $this->assertTrue($midCooldown->isFallback());
        Http::assertSentCount(1);

        // After 11 minutes (> 600s retry TTL), fresh request retries upstream and recovers live rates
        $this->travel(6)->minutes();
        $recovered = new FxRateService;
        $liveRates = $recovered->getRates();
        $this->assertEquals(4.15, $liveRates['USD']);
        $this->assertEquals(5.00, $liveRates['EUR']);
        $this->assertFalse($recovered->isFallback());
        Http::assertSentCount(2);
    }

    public function test_keyed_api_failure_falls_back_to_open_endpoint_and_redacts_api_key_in_logs(): void
    {
        $secretKey = 'fx-secret-key-998877';
        config([
            self::CONFIG_FX_KEY => $secretKey,
            'services.exchangerate.base_url' => 'https://v6.exchangerate-api.com/v6',
        ]);

        Log::spy();

        Http::fake([
            'https://v6.exchangerate-api.com/*' => static function () use ($secretKey): never {
                throw new ConnectionException("cURL error 28: Operation timed out for https://v6.exchangerate-api.com/v6/{$secretKey}/latest/USD");
            },
            'https://open.er-api.com/v6/latest/USD' => Http::response([
                'result' => 'success',
                'rates' => [
                    'USD' => 1,
                    'MYR' => 4.25,
                    'SGD' => 1.25,
                ],
            ], 200),
        ]);

        Cache::flush();

        $service = new FxRateService;
        $rates = $service->getRates();

        $this->assertEquals(4.25, $rates['USD']);
        $this->assertEquals(3.40, $rates['SGD']);
        $this->assertFalse($service->isFallback());

        Log::shouldHaveReceived('warning')
            ->withArgs(static function (string $message, array $context = []) use ($secretKey): bool {
                $serialized = $message.' '.json_encode($context);

                return str_contains($message, 'Keyed HTTP request failed')
                    && ! str_contains($serialized, $secretKey);
            })
            ->once();
    }
}
