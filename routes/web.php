<?php

use App\Http\Controllers\AiChatController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoSandboxController;
use App\Http\Controllers\ExpenditureController;
use App\Http\Controllers\InsightAlertController;
use App\Http\Controllers\ReceiptScanController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Middleware\EnforceSessionSecurity;
use App\Http\Middleware\EnsureSandboxSessionValid;
use App\Http\Middleware\RejectBotSubmissions;
use App\Support\CurrencyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ── Public: Stateless PWA manifest & non-cached Service Worker ────────────
Route::get('/manifest.webmanifest', function () {
    return response()->file(resource_path('pwa/manifest.json'), [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->withoutMiddleware('web')->name('pwa.manifest');

Route::get('/pwa-sw', function () {
    return response()->file(resource_path('pwa/sw.js'), [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Service-Worker-Allowed' => '/',
    ]);
})->withoutMiddleware('web')->name('pwa.sw');

Route::view('/offline', 'offline')->name('pwa.offline');

// ── Public SEO: Stateless XML Sitemap & Consumer Privacy Policy ───────────
Route::get('/sitemap.xml', function () {
    $baseUrl = rtrim((string) config('app.url', 'https://mysubshield.me'), '/');
    $lastmod = now()->toDateString();
    $urls = [
        ['loc' => $baseUrl.'/', 'changefreq' => 'weekly', 'priority' => '1.0'],
        ['loc' => $baseUrl.'/demo', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => $baseUrl.'/privacy', 'changefreq' => 'monthly', 'priority' => '0.7'],
    ];

    $entries = array_map(
        static fn (array $item): string => '  <url>'."\n"
            .'    <loc>'.e($item['loc']).'</loc>'."\n"
            .'    <lastmod>'.$lastmod.'</lastmod>'."\n"
            .'    <changefreq>'.$item['changefreq'].'</changefreq>'."\n"
            .'    <priority>'.$item['priority'].'</priority>'."\n"
            .'  </url>',
        $urls
    );

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
        .implode("\n", $entries)."\n"
        .'</urlset>'."\n";

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->withoutMiddleware('web')->name('seo.sitemap');

Route::get('/privacy', function () {
    return response()
        ->view('privacy')
        ->header('Cache-Control', 'public, max-age=3600');
})->withoutMiddleware('web')->name('privacy');

// ── Public: splash landing page ───────────────────────────────────────────
Route::get('/', function (Request $request) {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('splash', [
        'initialCurrency' => CurrencyResolver::resolveSplashCurrency($request),
        'hasServerCountry' => $request->headers->has('CF-IPCountry') || $request->headers->has('X-Country-Code'),
    ]);
})->middleware('throttle:web-public')->name('splash');

Route::middleware('guest')->group(function () {
    Route::get('/demo', [DemoSandboxController::class, 'show'])
        ->middleware('throttle:web-public')
        ->name('demo.show');
    Route::post('/demo/start', [DemoSandboxController::class, 'start'])
        ->middleware([RejectBotSubmissions::class.':sandbox', 'throttle:demo-start'])
        ->name('demo.start');
});

// ── Public AI Concierge (rate-limited per IP: burst + hourly quota) ───────
Route::post('/api/ai/concierge', [AiChatController::class, 'concierge'])
    ->middleware('throttle:ai-concierge')
    ->name('ai.concierge');

// ── Protected routes (require login) ─────────────────────────────────────
Route::middleware(['auth', 'verified', EnforceSessionSecurity::class, EnsureSandboxSessionValid::class, 'throttle:web-authenticated'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/subscriptions/export', [SubscriptionController::class, 'export'])
        ->middleware('throttle:30,1')
        ->name('subscriptions.export');
    Route::get('/subscriptions/export/pdf', [SubscriptionController::class, 'exportPdf'])
        ->middleware('throttle:30,1')
        ->name('subscriptions.export_pdf');
    Route::get('/subscriptions/resolve-icon', [SubscriptionController::class, 'resolveIcon'])
        ->middleware('throttle:60,1')
        ->name('subscriptions.resolve_icon');
    Route::post('/subscriptions/scan-receipt', [ReceiptScanController::class, 'scan'])
        ->middleware('throttle:ai-receipt-scan')
        ->name('subscriptions.scan_receipt');
    Route::post('/subscriptions/{subscription}/apply-receipt', [ReceiptScanController::class, 'applyToExisting'])
        ->middleware('throttle:60,1')
        ->name('subscriptions.apply_receipt');
    Route::post('/subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])
        ->middleware('throttle:60,1')
        ->name('subscriptions.renew');
    Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'create', 'show', 'edit']);
    Route::resource('subscriptions', SubscriptionController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('throttle:authenticated-write');

    Route::post('/insights/{insightAlert}/read', [InsightAlertController::class, 'markRead'])
        ->middleware('throttle:60,1')
        ->name('insights.read');
    Route::post('/insights/{insightAlert}/dismiss', [InsightAlertController::class, 'dismiss'])
        ->middleware('throttle:60,1')
        ->name('insights.dismiss');

    Route::resource('categories', CategoryController::class)->only(['index']);
    Route::resource('categories', CategoryController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('throttle:authenticated-write');

    Route::get('/expenditure', [ExpenditureController::class, 'index'])->name('expenditure.index');
    Route::get('/expenditure/export/csv', [ExpenditureController::class, 'exportCsv'])
        ->middleware('throttle:30,1')
        ->name('expenditure.export_csv');
    Route::get('/expenditure/export/pdf', [ExpenditureController::class, 'exportPdf'])
        ->middleware('throttle:30,1')
        ->name('expenditure.export_pdf');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/profile', [SettingsController::class, 'profile'])->name('settings.profile');
    Route::get('/settings/security', [SettingsController::class, 'security'])->name('settings.security');
    Route::get('/settings/about', [SettingsController::class, 'about'])->name('settings.about');

    Route::patch('/settings/preferences', [SettingsController::class, 'updatePreferences'])
        ->middleware('throttle:30,1')
        ->name('settings.preferences');
    Route::patch('/settings/account', [SettingsController::class, 'updateAccount'])
        ->middleware('throttle:15,1')
        ->name('settings.account');
    Route::patch('/settings/password', [SettingsController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('settings.password');
    Route::delete('/settings/account', [SettingsController::class, 'deleteAccount'])
        ->middleware('throttle:6,1')
        ->name('settings.delete_account');
    Route::post('/settings/dark-mode', [SettingsController::class, 'updateDarkMode'])
        ->middleware('throttle:60,1')
        ->name('settings.dark_mode');

    // ── Personal Financial AI Copilot (user/session scoped: burst + hourly) ──
    Route::post('/api/ai/copilot', [AiChatController::class, 'copilot'])
        ->middleware('throttle:ai-copilot')
        ->name('ai.copilot');
});

// ── Authentication routes ──────────────────────────────────────────────────
require __DIR__.'/auth.php';
