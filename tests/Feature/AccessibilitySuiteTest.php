<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilitySuiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_accessibility_widget_and_skip_link_render_on_public_and_auth_pages(): void
    {
        foreach ([
            route('splash'),
            route('login'),
            route('register'),
            route('demo.show'),
            route('password.request'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="a11yWidgetDetails"', false)
                ->assertSee('id="a11yWidgetBtn"', false)
                ->assertSee('href="#main-content"', false);
        }
    }

    public function test_accessibility_widget_and_skip_link_render_across_authenticated_workspace_pages(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach ([
            route('dashboard'),
            route('subscriptions.index'),
            route('subscriptions.create'),
            route('expenditure.index'),
            route('categories.index'),
            route('settings.index'),
            route('settings.profile'),
            route('settings.security'),
            route('settings.about'),
        ] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('id="a11yWidgetDetails"', false)
                ->assertSee('id="a11yWidgetBtn"', false)
                ->assertSee('href="#main-content"', false);
        }
    }
}
