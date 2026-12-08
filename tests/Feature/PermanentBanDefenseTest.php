<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SecurityBan;
use App\Models\User;
use App\Services\SecurityBanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PermanentBanDefenseTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36';

    private const BOT_IP = '198.51.100.41';

    private const ROTATED_IP = '203.0.113.92';

    private const VERIFIED_ATTACKER_IP = '198.51.100.52';

    private const SANDBOX_ATTACKER_IP = '198.51.100.63';

    private const CLEAN_VISITOR_IP = '203.0.113.144';

    public function test_repeated_malicious_bot_attempts_escalate_to_permanent_ip_and_device_ban(): void
    {
        $cookie = app(SecurityBanService::class)->issueSignedDeviceCookie(request());
        $deviceCookieValue = (string) $cookie->getValue();

        for ($attempt = 1; $attempt <= SecurityBanService::PERMANENT_BAN_VIOLATION_THRESHOLD; $attempt++) {
            $this->withCredentials()
                ->withServerVariables(['REMOTE_ADDR' => self::BOT_IP])
                ->withHeaders(['User-Agent' => 'curl/8.6.0'])
                ->withUnencryptedCookie(SecurityBanService::DEVICE_COOKIE_NAME, $deviceCookieValue)
                ->postJson(route('ai.concierge'), ['query' => 'Probe '.$attempt]);
        }

        // Flush cache to verify the permanent ban persists in the database.
        Cache::flush();

        $this->assertDatabaseHas('security_bans', [
            'type' => SecurityBan::TYPE_IP,
            'is_permanent' => true,
        ]);
        $this->assertDatabaseHas('security_bans', [
            'type' => SecurityBan::TYPE_DEVICE,
            'is_permanent' => true,
        ]);

        // Even switching to a clean browser UA from the banned IP is permanently blocked (403).
        $this->withServerVariables(['REMOTE_ADDR' => self::BOT_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->get(route('splash'))
            ->assertStatus(403);

        // Rotating to a brand-new IP while reusing the banned device cookie is ALSO blocked
        // AND automatically bans the newly rotated IP too.
        $this->withServerVariables(['REMOTE_ADDR' => self::ROTATED_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->withUnencryptedCookie(SecurityBanService::DEVICE_COOKIE_NAME, $deviceCookieValue)
            ->get(route('splash'))
            ->assertStatus(403);

        Cache::flush();
        $this->assertTrue(app(SecurityBanService::class)->isIpBanned(self::ROTATED_IP));
    }

    public function test_sustained_high_request_rate_limit_flood_escalates_to_permanent_ban(): void
    {
        $floodIp = '198.51.100.74';

        // Trigger the 5/10min registration rate limit, then keep hammering 429s until permanent ban threshold.
        $totalRequests = 5 + SecurityBanService::PERMANENT_BAN_FLOOD_THRESHOLD;
        for ($i = 1; $i <= $totalRequests; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $floodIp])
                ->withHeaders(['User-Agent' => self::BROWSER_UA])
                ->post(route('password.email'), ['email' => "flood{$i}@gmail.com"]);
        }

        Cache::flush();

        $this->assertTrue(app(SecurityBanService::class)->isIpBanned($floodIp));

        $this->withServerVariables(['REMOTE_ADDR' => $floodIp])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->get(route('splash'))
            ->assertStatus(403);
    }

    public function test_verified_user_exploitation_permanently_bans_account_ip_and_device_and_blocks_relogin(): void
    {
        $attacker = User::factory()->create(['email_verified_at' => now()]);
        $cookie = app(SecurityBanService::class)->issueSignedDeviceCookie(request());
        $deviceCookieValue = (string) $cookie->getValue();

        for ($i = 1; $i <= SecurityBanService::PERMANENT_BAN_VIOLATION_THRESHOLD; $i++) {
            $this->actingAs($attacker)
                ->withCredentials()
                ->withServerVariables(['REMOTE_ADDR' => self::VERIFIED_ATTACKER_IP])
                ->withHeaders(['User-Agent' => 'python-requests/2.32.0'])
                ->withUnencryptedCookie(SecurityBanService::DEVICE_COOKIE_NAME, $deviceCookieValue)
                ->getJson(route('subscriptions.resolve_icon', ['domain' => 'netflix.com']));
        }

        Cache::flush();

        $bans = app(SecurityBanService::class);
        $this->assertTrue($bans->isUserBanned($attacker));
        $this->assertTrue($bans->isIpBanned(self::VERIFIED_ATTACKER_IP));
        $this->assertTrue($bans->isDeviceBanned(explode('.', $deviceCookieValue)[0]));

        $freshDeviceCookie = (string) $bans->issueSignedDeviceCookie(request())->getValue();

        // Even from a brand-new clean IP & clean device, the banned verified user's session is terminated (403).
        $this->actingAs($attacker)
            ->withServerVariables(['REMOTE_ADDR' => self::CLEAN_VISITOR_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->withUnencryptedCookie(SecurityBanService::DEVICE_COOKIE_NAME, $freshDeviceCookie)
            ->get(route('dashboard'))
            ->assertStatus(403);

        // Attempting to log back in as the banned user from a brand-new clean IP & clean device is also denied.
        $secondCleanDeviceCookie = (string) $bans->issueSignedDeviceCookie(request())->getValue();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.155'])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->withUnencryptedCookie(SecurityBanService::DEVICE_COOKIE_NAME, $secondCleanDeviceCookie)
            ->post(route('login'), [
                'email' => $attacker->email,
                'password' => 'password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue($bans->isIpBanned('203.0.113.155'));
    }

    public function test_sandbox_attacker_is_permanently_banned_without_locking_out_other_demo_visitors(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => self::SANDBOX_ATTACKER_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('demo.start'))
            ->assertRedirect(route('dashboard'));

        for ($i = 1; $i <= SecurityBanService::PERMANENT_BAN_VIOLATION_THRESHOLD; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => self::SANDBOX_ATTACKER_IP])
                ->withHeaders(['User-Agent' => 'sqlmap/1.8'])
                ->postJson(route('ai.copilot'), ['query' => 'Probe '.$i]);
        }

        Cache::flush();

        // The sandbox attacker's IP is permanently banned (403).
        $this->withServerVariables(['REMOTE_ADDR' => self::SANDBOX_ATTACKER_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->get(route('dashboard'))
            ->assertStatus(403);

        // A legitimate separate visitor can still start and use the demo sandbox normally.
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => self::CLEAN_VISITOR_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->post(route('demo.start'))
            ->assertRedirect(route('dashboard'));

        $this->withServerVariables(['REMOTE_ADDR' => self::CLEAN_VISITOR_IP])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_artisan_command_can_ban_list_and_unban_targets(): void
    {
        $targetIp = '198.51.100.99';

        $this->artisan('security:bans', [
            'action' => 'ban',
            '--type' => SecurityBan::TYPE_IP,
            '--value' => $targetIp,
            '--reason' => 'Manual red-team test',
        ])->assertSuccessful();

        $this->assertTrue(app(SecurityBanService::class)->isIpBanned($targetIp));

        $this->artisan('security:bans', ['action' => 'list'])->assertSuccessful();

        $this->artisan('security:bans', [
            'action' => 'unban',
            '--type' => SecurityBan::TYPE_IP,
            '--value' => $targetIp,
        ])->assertSuccessful();

        $this->assertFalse(app(SecurityBanService::class)->isIpBanned($targetIp));
    }

    public function test_continuous_login_brute_force_escalates_to_unlimited_permanent_ban(): void
    {
        $attackerIp = '198.51.100.188';
        User::factory()->create([
            'email' => 'victim.login@gmail.com',
            'email_verified_at' => now(),
        ]);

        // 5 failed attempts hit lockout; 3 more continued hammers while locked out trigger unlimited permanent ban
        for ($i = 1; $i <= 8; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
                ->withHeaders(['User-Agent' => self::BROWSER_UA])
                ->post(route('login'), [
                    'email' => 'victim.login@gmail.com',
                    'password' => 'WrongPass'.$i,
                ]);
        }

        Cache::flush();
        $ban = SecurityBan::where('type', SecurityBan::TYPE_IP)
            ->where('identifier_label', $attackerIp)
            ->firstOrFail();
        $this->assertTrue($ban->is_permanent);
        $this->assertNull($ban->banned_until);

        // Even a subsequent temporary ban call can NEVER downgrade a permanent ban
        app(SecurityBanService::class)->banIp($attackerIp, 'Later temp call', null, 3600);
        $ban->refresh();
        $this->assertTrue($ban->is_permanent);
        $this->assertNull($ban->banned_until);

        // Permanently blocked site-wide (403)
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->withHeaders(['User-Agent' => self::BROWSER_UA])
            ->get(route('splash'))
            ->assertStatus(403);
    }
}
