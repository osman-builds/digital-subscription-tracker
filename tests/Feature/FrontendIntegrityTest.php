<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subscription;
use App\Models\User;
use App\Services\FxRateService;
use App\Support\CurrencyCatalog;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class FrontendIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private const CURRENCY_USD = 'USD';

    private const CURRENCY_MYR = 'MYR';

    private const LEGACY_SLOP_PATTERN = '/\b(?:bg|text|border|ring|from|via|to|fill|stroke)-(?:indigo|purple|violet)-\d+|\bbi-stars\b|#(?:6366f1|4f46e5|818cf8|a855f7|7c3aed|8b5cf6|9333ea)\b/i';

    private const BANNED_CATEGORY_HEXES = [
        '#6366f1',
        '#4f46e5',
        '#818cf8',
        '#a855f7',
        '#7c3aed',
        '#8b5cf6',
        '#9333ea',
    ];

    public function test_frontend_assets_contain_zero_legacy_purple_or_indigo_slop(): void
    {
        $directories = [
            resource_path('views'),
            resource_path('css'),
            resource_path('js'),
        ];

        $violations = [];

        foreach ($directories as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $content = file_get_contents($file->getPathname());
                if ($content !== false && preg_match(self::LEGACY_SLOP_PATTERN, $content, $matches) === 1) {
                    $violations[] = $file->getPathname().' matched: '.$matches[0];
                }
            }
        }

        $this->assertSame([], $violations, 'Legacy indigo/purple styling or AI-slop icon detected in frontend sources.');
    }

    public function test_chart_canvases_use_fixed_height_containers_and_disable_aspect_ratio_shrink(): void
    {
        $chartViews = [
            resource_path('views/dashboard.blade.php'),
            resource_path('views/expenditure/index.blade.php'),
        ];

        foreach ($chartViews as $viewPath) {
            $content = file_get_contents($viewPath);
            $this->assertIsString($content);
            $this->assertStringContainsString('maintainAspectRatio: false', $content, "{$viewPath} must set maintainAspectRatio: false to prevent Chart.js hover collapse.");
            $this->assertDoesNotMatchRegularExpression('/<canvas[^>]*id="categoryChart"[^>]*max-h-/', $content, "{$viewPath} must not put max-h-* directly on #categoryChart canvas.");
            $this->assertMatchesRegularExpression('/class="[^"]*relative[^"]*h-\[\d+px\][^"]*"[^>]*>\s*<canvas id="categoryChart"/', $content, "{$viewPath} must wrap #categoryChart in a fixed-height relative container.");
        }
    }

    public function test_seeded_system_categories_use_brand_palette_without_purple_or_indigo(): void
    {
        $this->seed(CategorySeeder::class);

        $categories = Category::whereNull('user_id')->get();
        $this->assertGreaterThanOrEqual(8, $categories->count());

        foreach ($categories as $category) {
            $this->assertNotContains(
                strtolower($category->color),
                self::BANNED_CATEGORY_HEXES,
                "System category '{$category->name}' uses banned legacy color {$category->color}."
            );
        }
    }

    public function test_brand_mark_pwa_icons_and_og_banner_assets_exist(): void
    {
        $requiredAssets = [
            'favicon.svg',
            'icons/icon-192.png',
            'icons/icon-512.png',
            'icons/icon-512-maskable.png',
            'icons/apple-touch-icon.png',
            'icons/og-banner.png',
        ];

        foreach ($requiredAssets as $asset) {
            $fullPath = public_path($asset);
            $this->assertFileExists($fullPath, "Required brand asset missing: {$asset}");
            $this->assertGreaterThan(500, filesize($fullPath), "Brand asset appears empty or corrupt: {$asset}");
        }
    }

    public function test_all_catalog_currencies_have_fallback_conversion_rates(): void
    {
        $fx = app(FxRateService::class);
        $myrForHundredUsd = $fx->convertForSandbox(100.0, self::CURRENCY_USD, self::CURRENCY_MYR);

        foreach (array_keys(CurrencyCatalog::all()) as $code) {
            $converted = $fx->convertForSandbox(100.0, self::CURRENCY_USD, $code);
            $this->assertGreaterThan(0.0, $converted, "Currency {$code} failed fallback conversion.");
            if ($code !== self::CURRENCY_MYR) {
                $this->assertNotEquals(
                    $myrForHundredUsd,
                    $converted,
                    "Currency {$code} unexpectedly fell back to MYR rate."
                );
            }
        }
    }

    public function test_subscription_detail_displays_both_billed_foreign_and_preferred_currency(): void
    {
        $user = User::factory()->create();
        $user->settings()->create(['base_currency' => 'AED']);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Global Cloud Pro',
            'amount' => 20.00,
            'currency' => self::CURRENCY_USD,
            'amount_myr' => 89.40,
            'billing_cycle' => 'monthly',
            'start_date' => '2026-11-01',
            'next_billing_date' => '2026-12-30',
            'status' => 'active',
        ]);

        $expectedAed = number_format($subscription->effectiveAmountIn('AED'), 2);

        $response = $this->actingAs($user)->get(route('subscriptions.show', $subscription));
        $response->assertOk();
        $response->assertSee('USD 20.00');
        $response->assertSee("AED {$expectedAed}");
        $response->assertSee('USD &rarr; AED', false);
    }
}
