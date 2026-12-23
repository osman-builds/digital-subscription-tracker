<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_fallback_page_renders_and_security_headers_allow_manifest(): void
    {
        $response = $this->get(route('pwa.offline'));

        $response->assertOk()
            ->assertSee("You're offline", false);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("manifest-src 'self'", $csp);
        $this->assertStringContainsString("worker-src 'self'", $csp);
    }

    public function test_public_splash_exposes_pwa_manifest_and_apple_touch_icon(): void
    {
        $this->get(route('splash'))
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest?v=6">', false)
            ->assertSee('<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png?v=4">', false)
            ->assertSee('<link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png?v=4">', false)
            ->assertSee("navigator.serviceWorker.register('/pwa-sw', { scope: '/' })", false);
    }

    public function test_pwa_manifest_icons_and_privacy_safe_service_worker_exist(): void
    {
        $swPath = resource_path('pwa/sw.js');

        $this->assertFileExists(resource_path('pwa/manifest.json'));
        $this->assertFileExists($swPath);
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon-512-maskable.png'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));

        $manifestResponse = $this->get(route('pwa.manifest'));
        $manifestResponse->assertOk();
        $this->assertStringContainsString(
            'application/manifest+json',
            (string) $manifestResponse->headers->get('Content-Type')
        );
        $this->assertEmpty($manifestResponse->headers->getCookies());

        $swResponse = $this->get(route('pwa.sw'));
        $swResponse->assertOk();
        $this->assertStringContainsString(
            'application/javascript',
            (string) $swResponse->headers->get('Content-Type')
        );
        $this->assertStringContainsString(
            'no-cache',
            (string) $swResponse->headers->get('Cache-Control')
        );
        $this->assertSame('/', $swResponse->headers->get('Service-Worker-Allowed'));
        $this->assertEmpty($swResponse->headers->getCookies());

        $manifest = json_decode((string) file_get_contents(resource_path('pwa/manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('SubShield', $manifest['short_name'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/?source=pwa', $manifest['start_url'] ?? null);
        $this->assertNotEmpty($manifest['icons'] ?? []);
        foreach ($manifest['icons'] as $icon) {
            $this->assertSame('image/png', $icon['type'] ?? null);
        }
        $this->assertNotEmpty($manifest['shortcuts'] ?? []);

        $sw = (string) file_get_contents($swPath);
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $sw);
        $this->assertStringContainsString("const OFFLINE_URL = '/offline'", $sw);
    }
}
