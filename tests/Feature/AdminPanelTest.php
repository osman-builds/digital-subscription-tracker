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
            ->assertSee('Admin Security &amp; Operations', false);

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
}
