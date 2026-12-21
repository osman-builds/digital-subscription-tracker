<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndCrawlabilityTest extends TestCase
{
    use RefreshDatabase;

    private const CANONICAL_BASE = 'https://mysubshield.me';

    private const SITEMAP_PATH = '/sitemap.xml';

    private const PRIVACY_PATH = '/privacy';

    private const META_INDEX = '<meta name="robots" content="index, follow">';

    private const GOOGLEBOT_UA = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    private const BINGBOT_UA = 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)';

    private const HEADER_UA = 'User-Agent';

    public function test_sitemap_xml_is_valid_stateless_and_lists_only_public_canonical_urls(): void
    {
        config()->set('app.url', self::CANONICAL_BASE);

        $response = $this->get(self::SITEMAP_PATH);
        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);

        $locs = [];
        foreach ($xml->url as $entry) {
            $locs[] = (string) $entry->loc;
        }

        $this->assertContains(self::CANONICAL_BASE.'/', $locs);
        $this->assertContains(self::CANONICAL_BASE.'/demo', $locs);
        $this->assertContains(self::CANONICAL_BASE.self::PRIVACY_PATH, $locs);
        $this->assertNotContains(self::CANONICAL_BASE.'/login', $locs);
        $this->assertNotContains(self::CANONICAL_BASE.'/dashboard', $locs);
    }

    public function test_robots_txt_declares_sitemap_and_protects_private_and_auth_paths(): void
    {
        $robotsPath = public_path('robots.txt');
        $this->assertFileExists($robotsPath);

        $content = (string) file_get_contents($robotsPath);
        $this->assertStringContainsString('Sitemap: '.self::CANONICAL_BASE.self::SITEMAP_PATH, $content);
        $this->assertStringContainsString('Allow: '.self::PRIVACY_PATH, $content);
        $this->assertStringContainsString('Disallow: /dashboard', $content);
        $this->assertStringContainsString('Disallow: /login', $content);
        $this->assertStringContainsString('Disallow: /forgot-password', $content);
    }

    public function test_splash_renders_locked_canonical_og_banner_json_ld_and_product_faq(): void
    {
        config()->set('app.url', self::CANONICAL_BASE);
        $this->assertFileExists(public_path('icons/og-banner.png'));

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.self::CANONICAL_BASE.'/">', false);
        $response->assertSee(self::META_INDEX, false);
        $response->assertSee('<meta property="og:image" content="'.self::CANONICAL_BASE.'/icons/og-banner.png">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('Frequently Asked Questions', false);
        $response->assertDontSee('mailto:support@mysubshield.me', false);

        $html = (string) $response->getContent();
        preg_match('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $decoded = json_decode($matches[1], true);
        $this->assertIsArray($decoded);
        $types = array_column($decoded['@graph'] ?? [], '@type');
        $this->assertContains('WebSite', $types);
        $this->assertContains('Organization', $types);
        $this->assertContains('SoftwareApplication', $types);
        $this->assertContains('FAQPage', $types);
    }

    public function test_privacy_and_demo_are_indexable_while_auth_and_authenticated_pages_are_noindex(): void
    {
        config()->set('app.url', self::CANONICAL_BASE);

        $privacy = $this->get(self::PRIVACY_PATH);
        $privacy->assertOk();
        $privacy->assertSee('<link rel="canonical" href="'.self::CANONICAL_BASE.self::PRIVACY_PATH.'">', false);
        $privacy->assertSee(self::META_INDEX, false);
        $privacy->assertSee('Zero Bank Logins', false);

        $demo = $this->get('/demo');
        $demo->assertOk();
        $demo->assertSee('<link rel="canonical" href="'.self::CANONICAL_BASE.'/demo">', false);
        $demo->assertSee(self::META_INDEX, false);

        foreach (['/login', '/register', '/forgot-password'] as $authPath) {
            $res = $this->get($authPath);
            $res->assertOk();
            $res->assertSee('<meta name="robots" content="noindex, follow">', false);
        }

        $user = User::factory()->create(['email_verified_at' => now()]);
        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $this->assertSame('noindex, nofollow, noarchive', $dashboard->headers->get('X-Robots-Tag'));
    }

    public function test_search_crawlers_can_access_public_pages_while_scanners_stay_blocked_and_version_is_v2(): void
    {
        $this->assertSame('2.0.0', config('app.version'));
        $this->assertSame('2.0.0', config('branding.version'));

        foreach ([self::GOOGLEBOT_UA, self::BINGBOT_UA] as $crawlerUa) {
            $this->withHeaders([self::HEADER_UA => $crawlerUa])->get('/')->assertOk();
            $this->withHeaders([self::HEADER_UA => $crawlerUa])->get(self::PRIVACY_PATH)->assertOk();
            $this->withHeaders([self::HEADER_UA => $crawlerUa])->get(self::SITEMAP_PATH)->assertOk();
        }

        $this->withHeaders([self::HEADER_UA => 'sqlmap/1.8'])
            ->get('/')
            ->assertStatus(403);
    }
}
