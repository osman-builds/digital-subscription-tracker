<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionSecurity;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\CurrencyResolver;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:'.User::class,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::isNonRoutableEmail((string) $value)) {
                        $fail('Please register using a real, deliverable email address.');
                    }
                },
            ],
            'password' => ['required', 'string', 'max:128', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        UserSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'base_currency' => CurrencyResolver::resolveForRequest($request, CurrencyResolver::GLOBAL_DEFAULT),
                'monthly_budget' => null,
                'budget_alert_percent' => 80,
                'alert_7_days' => true,
                'alert_3_days' => true,
                'dark_mode' => false,
            ]
        );

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        EnforceSessionSecurity::stampSession($request, $user);

        return redirect(route('dashboard', absolute: false));
    }
}
