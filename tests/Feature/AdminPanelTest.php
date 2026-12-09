<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SecurityBan;
use App\Models\User;
use App\Services\SecurityBanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_EMAIL = 'owner.admin@gmail.com';

    private const ADMIN_PASSWORD = 'StrongAdminPass99!';

    private const TARGET_BAN_IP = '203.0.113.77';

    private const ADMIN_IP = '198.51.100.15';

    private const HONEYPOT_ADMIN_PATH = '/admin';

    private const SANDBOX_TEST_IP = '198.51.100.203';

    private const TAB_SECURITY_BANS = '#security-bans';

    private const TAB_USERS_DIRECTORY = '#users-directory';

    private const TAB_SYSTEM_CONTROLS = '#system-controls';

    public function test_guests_sandbox_and_regular_users_cannot_access_admin_panel(): void
    {
        $stealthPath = (string) config('admin.path');
        $this->assertNotSame('', $stealthPath);
        $this->assertNotSame('admin', strtolower($stealthPath));

        // Predictable /admin is unmounted honeypot (404)
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.201'])
            ->get(self::HONEYPOT_ADMIN_PATH)
            ->assertNotFound();

        // Stealth admin path is completely hidden (404) from guests, sandbox visitors, and non-admin users
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.202'])
            ->get(route('admin.index'))
            ->assertNotFound();

        $this->withServerVariables(['REMOTE_ADDR' => self::SANDBOX_TEST_IP])
            ->post(route('demo.start'))
            ->assertRedirect(route('dashboard'));
        $this->withServerVariables(['REMOTE_ADDR' => self::SANDBOX_TEST_IP])
            ->get(route('admin.index'))
            ->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => self::SANDBOX_TEST_IP])
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_IP,
                'value' => self::TARGET_BAN_IP,
                'reason' => 'Unauthorized attempt',
            ])->assertNotFound();

        $this->flushSession();

        $regularUser = User::factory()->create([
            'email' => 'regular.member@gmail.com',
            'email_verified_at' => now(),
        ]);

        // Single unauthorized hit on each endpoint returns 404 (distinct users/IPs before auto-ban escalation)
        $this->actingAs($regularUser)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.204'])
            ->get(route('admin.index'))
            ->assertNotFound();

        $otherEndpoints = [
            route('admin.backup'),
            route('admin.fx_refresh'),
            route('admin.reminders'),
            route('admin.cache_clear'),
            route('admin.users.revoke_sessions', $regularUser),
        ];
        foreach ($otherEndpoints as $idx => $endpoint) {
            $probeUser = User::factory()->create(['email_verified_at' => now()]);
            $this->actingAs($probeUser)
                ->withServerVariables(['REMOTE_ADDR' => '198.51.100.'.(205 + $idx)])
                ->post($endpoint)
                ->assertNotFound();
        }

        // Confirm zero references to /admin or the stealth admin path leak anywhere on public/auth/user pages
        $this->actingAs($regularUser)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.210'])
            ->get(route('dashboard'))
            ->assertDontSee($stealthPath)
            ->assertDontSee(self::HONEYPOT_ADMIN_PATH);
        $this->post(route('logout'));
        $this->get(route('splash'))->assertDontSee($stealthPath)->assertDontSee(self::HONEYPOT_ADMIN_PATH);
        $this->get(route('login'))->assertDontSee($stealthPath)->assertDontSee(self::HONEYPOT_ADMIN_PATH);
        $this->get(route('register'))->assertDontSee($stealthPath)->assertDontSee(self::HONEYPOT_ADMIN_PATH);
    }

    public function test_continuous_probing_of_honeypot_or_stealth_admin_path_triggers_unlimited_permanent_ban(): void
    {
        // 1. Guest/bot probing predictable /admin or /.env 3 times gets an unlimited permanent ban
        $hackerIp = '198.51.100.230';
        $this->withServerVariables(['REMOTE_ADDR' => $hackerIp])->get(self::HONEYPOT_ADMIN_PATH)->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => $hackerIp])->get('/.env')->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => $hackerIp])->get('/wp-admin')->assertForbidden();

        Cache::flush();
        $ipBan = SecurityBan::where('type', SecurityBan::TYPE_IP)->where('identifier_label', $hackerIp)->firstOrFail();
        $this->assertTrue($ipBan->is_permanent);
        $this->assertNull($ipBan->banned_until);

        // 2. Verified regular user probing the stealth admin path 3 times gets IP + Account permanently banned
        $curiousUser = User::factory()->create([
            'email' => 'curious.prober@gmail.com',
            'email_verified_at' => now(),
        ]);
        $userIp = '198.51.100.231';

        $this->actingAs($curiousUser)->withServerVariables(['REMOTE_ADDR' => $userIp])->get(route('admin.index'))->assertNotFound();
        $this->actingAs($curiousUser)->withServerVariables(['REMOTE_ADDR' => $userIp])->get(route('admin.index'))->assertNotFound();
        $this->actingAs($curiousUser)->withServerVariables(['REMOTE_ADDR' => $userIp])->get(route('admin.index'))->assertForbidden();

        Cache::flush();
        $this->assertTrue(app(SecurityBanService::class)->isIpBanned($userIp));
        $this->assertTrue(app(SecurityBanService::class)->isUserBanned($curiousUser));
    }

    public function test_mass_assignment_cannot_escalate_is_admin_during_registration(): void
    {
        $this->post(route('register'), [
            'name' => 'Attacker',
            'email' => 'attacker.mass@gmail.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'is_admin' => true,
        ])->assertRedirect(route('dashboard'));

        $created = User::where('email', 'attacker.mass@gmail.com')->firstOrFail();
        $this->assertFalse($created->isAdmin());
    }

    public function test_artisan_command_promotes_and_revokes_verified_admin_only(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'pending.admin@gmail.com']);
        $this->artisan('security:admin', ['email' => $unverified->email])->assertFailed();

        $owner = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'email_verified_at' => now(),
        ]);

        $this->artisan('security:admin', ['email' => $owner->email])->assertSuccessful();
        $owner->refresh();
        $this->assertTrue($owner->isAdmin());

        $this->artisan('security:admin', ['email' => $owner->email, '--revoke' => true])->assertSuccessful();
        $owner->refresh();
        $this->assertFalse($owner->isAdmin());
    }

    public function test_verified_admin_can_view_panel_issue_permanent_ban_upgrade_temp_ban_and_unban(): void
    {
        $admin = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->get(route('admin.index'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Site Control Console')
            ->assertSee('Site-Wide Operations')
            ->assertSee('Registered Accounts Directory')
            ->assertSee('Permanent (Unlimited)')
            ->assertDontSee('Add Subscription')
            ->assertDontSee('ssAiToggleBtn');

        // Self-banning own IP or email is blocked cleanly
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_IP,
                'value' => self::ADMIN_IP,
                'reason' => 'Accidental self-ban',
            ])
            ->assertSessionHas('error');

        $this->assertFalse(app(SecurityBanService::class)->isIpBanned(self::ADMIN_IP));

        // Default admin ban is Unlimited Permanent (is_permanent = true, banned_until = null)
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_IP,
                'value' => self::TARGET_BAN_IP,
                'reason' => 'Manual admin permanent ban test',
            ])
            ->assertRedirect(route('admin.index').self::TAB_SECURITY_BANS)
            ->assertSessionHas('success');

        $banRecord = SecurityBan::where('type', SecurityBan::TYPE_IP)->firstOrFail();
        $this->assertTrue($banRecord->is_permanent);
        $this->assertNull($banRecord->banned_until);

        // Upgrade a temporary ban into an unlimited permanent ban in 1 click
        $tempBan = app(SecurityBanService::class)->banIp('203.0.113.88', 'Temp probe', null, 3600);
        $this->assertNotNull($tempBan);
        $this->assertFalse($tempBan->is_permanent);

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->patch(route('admin.bans.make_permanent', $tempBan))
            ->assertRedirect(route('admin.index').self::TAB_SECURITY_BANS)
            ->assertSessionHas('success');

        $tempBan->refresh();
        $this->assertTrue($tempBan->is_permanent);
        $this->assertNull($tempBan->banned_until);

        // Unban cleanly
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->delete(route('admin.bans.destroy', $banRecord))
            ->assertRedirect(route('admin.index').self::TAB_SECURITY_BANS)
            ->assertSessionHas('success');

        $this->assertFalse(app(SecurityBanService::class)->isIpBanned(self::TARGET_BAN_IP));
    }

    public function test_public_login_silently_blocks_admin_and_isolated_admin_portal_authenticates_and_isolates_admin(): void
    {
        $admin = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        // 1. Public /login strictly rejects admin credentials identically to invalid user credentials (zero leak)
        $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('login'), [
                'email' => self::ADMIN_EMAIL,
                'password' => self::ADMIN_PASSWORD,
            ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 2. Public /forgot-password silently ignores admin accounts without leaking existence
        $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('password.email'), ['email' => self::ADMIN_EMAIL])
            ->assertSessionHas('status', __('passwords.sent'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => self::ADMIN_EMAIL]);

        // 3. Isolated admin login page renders standalone console UI with strict isolation headers
        $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->get(route('admin.login'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('Admin Console')
            ->assertDontSee('name="remember"', false)
            ->assertDontSee(route('register'))
            ->assertDontSee(route('demo.show'));

        // 4. Signing in through isolated admin login authenticates strictly to admin console
        $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.login.store'), [
                'email' => self::ADMIN_EMAIL,
                'password' => self::ADMIN_PASSWORD,
            ])
            ->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($admin);

        // 5. Signed-in admin is strictly isolated from ALL end-user pages and user AI APIs
        foreach ([
            route('splash'),
            route('login'),
            route('dashboard'),
            route('subscriptions.index'),
            route('categories.index'),
            route('expenditure.index'),
            route('settings.index'),
        ] as $userRoute) {
            $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
                ->get($userRoute)
                ->assertRedirect(route('admin.index'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->postJson(route('ai.copilot'), ['query' => 'Summarize my spending'])
            ->assertForbidden();

        // 6. Admin logout returns strictly to the isolated admin login screen
        $this->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_isolated_admin_login_actively_bans_brute_force_non_admin_and_hammering_ips(): void
    {
        $admin = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $regularUser = User::factory()->create([
            'email' => 'standard.user@gmail.com',
            'password' => 'UserPass123!',
            'email_verified_at' => now(),
        ]);

        // 1. 3 consecutive failed credential attempts on isolated admin login actively issue unlimited permanent IP ban
        $bruteForceIp = '198.51.100.250';
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $bruteForceIp])
                ->post(route('admin.login.store'), [
                    'email' => self::ADMIN_EMAIL,
                    'password' => 'WrongAdminPass'.$attempt,
                ])
                ->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => $bruteForceIp])
            ->post(route('admin.login.store'), [
                'email' => self::ADMIN_EMAIL,
                'password' => 'WrongAdminPass3',
            ])
            ->assertForbidden();

        Cache::flush();
        $bruteBan = SecurityBan::where('type', SecurityBan::TYPE_IP)
            ->where('identifier_label', $bruteForceIp)
            ->firstOrFail();
        $this->assertTrue($bruteBan->is_permanent);
        $this->assertNull($bruteBan->banned_until);

        // Banned IP is actively blocked at the edge on subsequent requests
        $this->withServerVariables(['REMOTE_ADDR' => $bruteForceIp])
            ->get(route('splash'))
            ->assertForbidden();

        // 2. Regular user credentials cannot sign into isolated admin portal
        $nonAdminIp = '198.51.100.252';
        $this->withServerVariables(['REMOTE_ADDR' => $nonAdminIp])
            ->post(route('admin.login.store'), [
                'email' => $regularUser->email,
                'password' => 'UserPass123!',
            ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. Logged-in regular user probing isolated admin login gets 404 then permanent IP + account ban
        $snoopingIp = '198.51.100.251';
        $this->actingAs($regularUser)
            ->withServerVariables(['REMOTE_ADDR' => $snoopingIp])
            ->get(route('admin.login'))
            ->assertNotFound();
        $this->actingAs($regularUser)
            ->withServerVariables(['REMOTE_ADDR' => $snoopingIp])
            ->post(route('admin.login.store'), [])
            ->assertNotFound();
        $this->actingAs($regularUser)
            ->withServerVariables(['REMOTE_ADDR' => $snoopingIp])
            ->get(route('admin.login'))
            ->assertForbidden();

        Cache::flush();
        $this->assertTrue(app(SecurityBanService::class)->isIpBanned($snoopingIp));
        $this->assertTrue(app(SecurityBanService::class)->isUserBanned($regularUser));

        // 4. Rapid hammering (>6 POSTs/min, even malformed) triggers instant permanent IP ban
        $this->flushSession();
        auth()->logout();
        $hammerIp = '198.51.100.253';
        for ($i = 1; $i <= 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $hammerIp])
                ->post(route('admin.login.store'), []);
        }
        $this->withServerVariables(['REMOTE_ADDR' => $hammerIp])
            ->post(route('admin.login.store'), [])
            ->assertForbidden();

        Cache::flush();
        $this->assertTrue(app(SecurityBanService::class)->isIpBanned($hammerIp));
    }

    public function test_admin_can_manage_users_sessions_unban_and_site_operations_safely(): void
    {
        $admin = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $secondAdmin = User::factory()->create([
            'email' => 'second.admin@gmail.com',
            'email_verified_at' => now(),
        ]);
        $secondAdmin->forceFill(['is_admin' => true])->save();

        $member = User::factory()->create([
            'name' => 'Target Member',
            'email' => 'member.search@gmail.com',
            'email_verified_at' => now(),
        ]);

        // Search directory finds matching member
        $this->actingAs($admin)
            ->get(route('admin.index', ['q' => 'member.search']))
            ->assertOk()
            ->assertSee('member.search@gmail.com')
            ->assertDontSee('second.admin@gmail.com');

        // Admin can force-revoke a regular user's sessions, but cannot revoke own active session here
        $this->actingAs($admin)
            ->post(route('admin.users.revoke_sessions', $member))
            ->assertRedirect(route('admin.index').self::TAB_USERS_DIRECTORY)
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.users.revoke_sessions', $admin))
            ->assertRedirect(route('admin.index').self::TAB_USERS_DIRECTORY)
            ->assertSessionHas('error');

        // Admin can permanently ban and unban a regular member from Users Directory
        $this->actingAs($admin)
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_USER,
                'value' => $member->email,
                'policy' => 'permanent',
                'return_tab' => 'users-directory',
                'reason' => 'Abuse ban from directory',
            ])
            ->assertRedirect(route('admin.index').self::TAB_USERS_DIRECTORY)
            ->assertSessionHas('success');
        $this->assertTrue(app(SecurityBanService::class)->isUserBanned($member));

        $this->actingAs($admin)
            ->post(route('admin.users.unban', $member))
            ->assertRedirect(route('admin.index').self::TAB_USERS_DIRECTORY)
            ->assertSessionHas('success');
        $this->assertFalse(app(SecurityBanService::class)->isUserBanned($member));

        // Admin cannot ban another admin account
        $this->actingAs($admin)
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_USER,
                'value' => $secondAdmin->email,
                'reason' => 'Should be rejected',
            ])
            ->assertSessionHas('error');
        $this->assertFalse(app(SecurityBanService::class)->isUserBanned($secondAdmin));

        // Site-wide operations: reminders sweep + selective app cache clear (must preserve security cache keys!)
        Cache::put('sec_offense:v1:ip:keep_me', 4, 300);

        $this->actingAs($admin)
            ->post(route('admin.reminders'))
            ->assertRedirect(route('admin.index').self::TAB_SYSTEM_CONTROLS)
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.cache_clear'))
            ->assertRedirect(route('admin.index').self::TAB_SYSTEM_CONTROLS)
            ->assertSessionHas('success');

        $this->assertSame(4, Cache::get('sec_offense:v1:ip:keep_me'));
    }

    public function test_unverified_admin_is_rejected_with_404_on_stealth_console(): void
    {
        $unverifiedAdmin = User::factory()->unverified()->create([
            'email' => 'unverified.admin@gmail.com',
        ]);
        $unverifiedAdmin->forceFill(['is_admin' => true])->save();

        $this->actingAs($unverifiedAdmin)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.245'])
            ->get(route('admin.index'))
            ->assertNotFound();
    }

    public function test_admin_can_issue_temporary_and_device_bans_and_trigger_fx_refresh_and_backup(): void
    {
        $admin = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        // 1. Temporary IP ban (policy=temporary, hours=12)
        $tempIp = '203.0.113.190';
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_IP,
                'value' => $tempIp,
                'policy' => 'temporary',
                'hours' => 12,
                'reason' => 'Short-term rate abuse',
            ])
            ->assertRedirect(route('admin.index').self::TAB_SECURITY_BANS)
            ->assertSessionHas('success');

        $tempRecord = SecurityBan::where('type', SecurityBan::TYPE_IP)
            ->where('identifier_label', $tempIp)
            ->firstOrFail();
        $this->assertFalse($tempRecord->is_permanent);
        $this->assertNotNull($tempRecord->banned_until);

        // 2. Device ban (type=device)
        $deviceId = str_repeat('a', 32);
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_DEVICE,
                'value' => $deviceId,
                'policy' => 'permanent',
                'reason' => 'Device fingerprint abuse',
            ])
            ->assertRedirect(route('admin.index').self::TAB_SECURITY_BANS)
            ->assertSessionHas('success');

        $this->assertTrue(app(SecurityBanService::class)->isDeviceBanned($deviceId));

        // 3. Admin FX refresh action
        Http::fake([
            '*' => Http::response([
                'result' => 'success',
                'rates' => ['USD' => 1, 'MYR' => 4.30],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.fx_refresh'))
            ->assertRedirect(route('admin.index').self::TAB_SYSTEM_CONTROLS)
            ->assertSessionHas('success');

        // 4. Admin encrypted backup action (clean up created test snapshot cleanly)
        $backupDir = storage_path('app/backups');
        $beforeFiles = $this->listBackupFiles($backupDir);

        try {
            $this->actingAs($admin)
                ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
                ->post(route('admin.backup'))
                ->assertRedirect(route('admin.index').self::TAB_SYSTEM_CONTROLS)
                ->assertSessionHas('success');

            $afterFiles = File::glob("{$backupDir}/subshield-backup-*.json.enc") ?: [];
            $newFiles = array_values(array_diff($afterFiles, $beforeFiles));
            $this->assertNotEmpty($newFiles);
        } finally {
            $afterCleanup = $this->listBackupFiles($backupDir);
            foreach (array_diff($afterCleanup, $beforeFiles) as $createdFile) {
                File::delete($createdFile);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function listBackupFiles(string $backupDir): array
    {
        if (! File::isDirectory($backupDir)) {
            return [];
        }

        return File::glob("{$backupDir}/subshield-backup-*.json*") ?: [];
    }
}
