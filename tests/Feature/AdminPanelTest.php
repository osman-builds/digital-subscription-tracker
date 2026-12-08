<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SecurityBan;
use App\Models\User;
use App\Services\SecurityBanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_EMAIL = 'owner.admin@gmail.com';

    private const TARGET_BAN_IP = '203.0.113.77';

    private const ADMIN_IP = '198.51.100.15';

    public function test_guests_sandbox_and_regular_users_cannot_access_admin_panel(): void
    {
        // Admin panel is completely hidden (404) from guests, sandbox visitors, and non-admin users
        $this->get(route('admin.index'))->assertNotFound();

        $this->post(route('demo.start'))->assertRedirect(route('dashboard'));
        $this->get(route('admin.index'))->assertNotFound();
        $this->post(route('admin.bans.store'), [
            'type' => SecurityBan::TYPE_IP,
            'value' => self::TARGET_BAN_IP,
            'reason' => 'Unauthorized attempt',
        ])->assertNotFound();

        $this->flushSession();

        $regularUser = User::factory()->create([
            'email' => 'regular.member@gmail.com',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($regularUser)->get(route('admin.index'))->assertNotFound();
        $this->actingAs($regularUser)->post(route('admin.backup'))->assertNotFound();
        $this->actingAs($regularUser)->post(route('admin.fx_refresh'))->assertNotFound();
        $this->actingAs($regularUser)->post(route('admin.reminders'))->assertNotFound();
        $this->actingAs($regularUser)->post(route('admin.cache_clear'))->assertNotFound();
        $this->actingAs($regularUser)->post(route('admin.users.revoke_sessions', $regularUser))->assertNotFound();

        // Confirm zero admin links leak onto public onboarding, login, register, or regular user pages
        $this->actingAs($regularUser)->get(route('dashboard'))->assertDontSee(route('admin.index'));
        $this->post(route('logout'));
        $this->get(route('splash'))->assertDontSee('/admin');
        $this->get(route('login'))->assertDontSee('/admin');
        $this->get(route('register'))->assertDontSee('/admin');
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

    public function test_verified_admin_can_view_panel_ban_unban_and_is_protected_from_self_ban(): void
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
            ->assertSee('Site Control Console')
            ->assertSee('Site-Wide Operations')
            ->assertSee('Registered Accounts Directory')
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

        // Admin can permanently ban a malicious IP and then unban it cleanly
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_IP,
                'value' => self::TARGET_BAN_IP,
                'reason' => 'Manual admin ban test',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(app(SecurityBanService::class)->isIpBanned(self::TARGET_BAN_IP));

        $banRecord = SecurityBan::where('type', SecurityBan::TYPE_IP)->firstOrFail();

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => self::ADMIN_IP])
            ->delete(route('admin.bans.destroy', $banRecord))
            ->assertSessionHas('success');

        $this->assertFalse(app(SecurityBanService::class)->isIpBanned(self::TARGET_BAN_IP));
    }

    public function test_admin_login_and_root_redirect_straight_to_admin_console(): void
    {
        $admin = User::factory()->create([
            'email' => self::ADMIN_EMAIL,
            'password' => 'StrongAdminPass99!',
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        // Signing in through standard /login routes verified admins straight to /admin (not /dashboard)
        $this->post(route('login'), [
            'email' => self::ADMIN_EMAIL,
            'password' => 'StrongAdminPass99!',
        ])->assertRedirect(route('admin.index'));

        // Visiting /, /login, or /dashboard while signed in as admin also lands on /admin
        $this->get(route('splash'))->assertRedirect(route('admin.index'));
        $this->get(route('login'))->assertRedirect(route('admin.index'));
        $this->get(route('dashboard'))->assertRedirect(route('admin.index'));
    }

    public function test_admin_can_manage_users_sessions_and_site_operations(): void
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
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.users.revoke_sessions', $admin))
            ->assertSessionHas('error');

        // Admin cannot ban another admin account
        $this->actingAs($admin)
            ->post(route('admin.bans.store'), [
                'type' => SecurityBan::TYPE_USER,
                'value' => $secondAdmin->email,
                'reason' => 'Should be rejected',
            ])
            ->assertSessionHas('error');
        $this->assertFalse(app(SecurityBanService::class)->isUserBanned($secondAdmin));

        // Site-wide operations: reminders sweep + app cache flush
        $this->actingAs($admin)
            ->post(route('admin.reminders'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.cache_clear'))
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
