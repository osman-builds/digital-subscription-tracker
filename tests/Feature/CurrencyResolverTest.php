<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSetting;
use App\Support\CurrencyResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CurrencyResolverTest extends TestCase
{
    use RefreshDatabase;

    private const COUNTRY_HEADER = 'CF-IPCountry';

    public function test_it_maps_cloudflare_country_headers_and_accept_language_locales(): void
    {
        $usRequest = Request::create('/', 'GET', [], [], [], ['HTTP_CF_IPCOUNTRY' => 'US']);
        $gbRequest = Request::create('/', 'GET', [], [], [], ['HTTP_CF_IPCOUNTRY' => 'GB']);
        $deRequest = Request::create('/', 'GET', [], [], [], ['HTTP_CF_IPCOUNTRY' => 'DE']);
        $myRequest = Request::create('/', 'GET', [], [], [], ['HTTP_CF_IPCOUNTRY' => 'MY']);
        $sgRequest = Request::create('/', 'GET', [], [], [], ['HTTP_CF_IPCOUNTRY' => 'SG']);
        $localeRequest = Request::create('/', 'GET', [], [], [], ['HTTP_ACCEPT_LANGUAGE' => 'en-GB,en;q=0.9']);
        $unknownRequest = Request::create('/', 'GET', [], [], [], ['HTTP_CF_IPCOUNTRY' => 'XX']);

        $this->assertSame('USD', CurrencyResolver::resolveForRequest($usRequest));
        $this->assertSame('GBP', CurrencyResolver::resolveForRequest($gbRequest));
        $this->assertSame('EUR', CurrencyResolver::resolveForRequest($deRequest));
        $this->assertSame('MYR', CurrencyResolver::resolveForRequest($myRequest));
        $this->assertSame('SGD', CurrencyResolver::resolveForRequest($sgRequest));
        $this->assertSame('GBP', CurrencyResolver::resolveForRequest($localeRequest));
        $this->assertSame('USD', CurrencyResolver::resolveForRequest($unknownRequest));
    }

    public function test_splash_page_renders_local_currency_based_on_cloudflare_country(): void
    {
        $this->withHeader(self::COUNTRY_HEADER, 'US')
            ->get(route('splash'))
            ->assertOk()
            ->assertSee('$ 103.49', false);

        $this->withHeader(self::COUNTRY_HEADER, 'GB')
            ->get(route('splash'))
            ->assertOk()
            ->assertSee('£ 82.23', false);

        $this->withHeader(self::COUNTRY_HEADER, 'AU')
            ->get(route('splash'))
            ->assertOk()
            ->assertSee('A$ 158.34', false);

        // MY visitors see clean international USD on the public showcase (no MYR pushed on onboarding)
        $this->withHeader(self::COUNTRY_HEADER, 'MY')
            ->get(route('splash'))
            ->assertOk()
            ->assertSee('$ 103.49', false)
            ->assertDontSee('RM MYR', false);
    }

    public function test_demo_sandbox_adopts_visitor_country_currency(): void
    {
        $this->withHeader(self::COUNTRY_HEADER, 'US')
            ->post(route('demo.start'))
            ->assertRedirect(route('dashboard'));

        $this->assertSame('USD', session('sandbox.settings.base_currency'));
    }

    public function test_new_user_registration_initializes_base_currency_from_visitor_location(): void
    {
        $this->withHeader(self::COUNTRY_HEADER, 'US')
            ->post('/register', [
                'name' => 'Alex Rivera',
                'email' => 'alex.rivera@gmail.com',
                'password' => 'StrongPass99!',
                'password_confirmation' => 'StrongPass99!',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'alex.rivera@gmail.com')->firstOrFail();
        $setting = UserSetting::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('USD', $setting->base_currency);
    }
}
