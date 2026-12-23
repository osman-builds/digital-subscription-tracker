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

    private const META_NOINDEX = '<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">';

    private const HEADER_NOINDEX = 'noindex, nofollow, noarchive, nosnippet, noimageindex';

    private const HEADER_UA = 'User-Agent';

    public function test_sitemaps_return_410_gone_with_noindex_header(): void
    {
        foreach ([self::SITEMAP_PATH, '/sitemap_index.xml'] as $path) {
            $response = $this->get($path);
            $response->assertStatus(410);
            $this->assertSame(self::HEADER_NOINDEX, $response->headers->get('X-Robots-Tag'));
        }
    }

    public function test_robots_txt_disallows_all_crawlers_and_omits_sitemap(): void
    {
        $robotsPath = public_path('robots.txt');
        $this->assertFileExists($robotsPath);

        $content = trim((string) file_get_contents($robotsPath));
        $this->assertSame("User-agent: *\nDisallow: /", str_replace("\r\n", "\n", $content));
        $this->assertStringNotContainsString('Sitemap:', $content);
        $this->assertStringNotContainsString('Allow:', $content);
    }

    public function test_all_public_auth_and_authenticated_pages_emit_strict_noindex_headers_and_meta(): void
    {
        config()->set('app.url', self::CANONICAL_BASE);
        $this->assertFileExists(public_path('icons/og-banner.png'));

        foreach (['/', self::PRIVACY_PATH, '/demo', '/login', '/register', '/forgot-password'] as $path) {
            $res = $this->get($path);
            $res->assertOk();
            $res->assertSee(self::META_NOINDEX, false);
            $this->assertSame(self::HEADER_NOINDEX, $res->headers->get('X-Robots-Tag'));
        }

        $splash = $this->get('/');
        $splash->assertDontSee('application/ld+json', false);
        $splash->assertDontSee('mailto:support@mysubshield.me', false);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee(self::META_NOINDEX, false);
        $this->assertSame(self::HEADER_NOINDEX, $dashboard->headers->get('X-Robots-Tag'));
    }

    public function test_all_internet_bots_scrapers_and_nemesiis_exploit_probes_are_blocked(): void
    {
        $this->assertSame('2.0.0', config('app.version'));
        $this->assertSame('2.0.0', config('branding.version'));

        $blockedAgents = [
            'bissa-nemesiis/1.0',
            'Mozilla/5.0 (compatible; InternetMeasurement/1.0; +https://internet-measurement.com/)',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2)',
            'sqlmap/1.8',
        ];

        foreach ($blockedAgents as $index => $ua) {
            $ip = '198.51.100.'.(210 + $index);
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->withHeaders([self::HEADER_UA => $ua])
                ->get('/')
                ->assertStatus(403);
        }

        $probePaths = [
            '/config.js',
            '/config.json',
            '/env.js',
            '/appsettings.json',
            '/openapi.json',
            '/@vite/client',
            '/(X(A))/a:HttpContext.Current/Windows/WinSxS/error.aspx',
        ];

        foreach ($probePaths as $index => $probePath) {
            $ip = '198.51.100.'.(220 + $index);
            $res = $this->withServerVariables(['REMOTE_ADDR' => $ip])->get($probePath);
            $this->assertContains($res->getStatusCode(), [403, 404], "Probe {$probePath} should be rejected.");
        }
    }
}
