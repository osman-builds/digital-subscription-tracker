<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountRequest;
use App\Http\Requests\UpdatePreferencesRequest;
use App\Models\User;
use App\Notifications\SecurityEmailChangedNotification;
use App\Services\SandboxService;
use App\Services\SecurityBanService;
use App\Support\SessionRevoker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function __construct(private SandboxService $sandbox) {}

    public function index()
    {
        $settings = auth()->user()->getSettings();

        return view('settings.preferences', compact('settings'));
    }

    /** Profile & identity management view */
    public function profile()
    {
        $user = auth()->user();

        return view('settings.profile', compact('user'));
    }

    /** Security & authentication credential view */
    public function security()
    {
        $user = auth()->user();

        return view('settings.security', compact('user'));
    }

    /** About & privacy architecture view */
    public function about()
    {
        $user = auth()->user();
        $settings = $user->getSettings();

        return view('settings.about', compact('user', 'settings'));
    }

    /** Save preferences: base currency, budget guardrail + alert toggles */
    public function updatePreferences(UpdatePreferencesRequest $request)
    {
        $validated = $request->validated();

        $user = $request->user();
        $settings = $user->getSettings();
        if ($request->exists('monthly_budget')) {
            $monthlyBudget = $validated['monthly_budget'] !== null ? round((float) $validated['monthly_budget'], 2) : null;
        } else {
            $monthlyBudget = $settings->monthly_budget !== null ? (float) $settings->monthly_budget : null;
        }
        $alertPercent = isset($validated['budget_alert_percent'])
            ? (int) $validated['budget_alert_percent']
            : (int) ($settings->budget_alert_percent ?? 80);

        if ($user->isSandbox()) {
            $this->sandbox->updatePreferences($user->id, $validated['base_currency'], $monthlyBudget, $alertPercent);

            return back()->with('success', 'Currency preference updated for this sandbox session (email alerts remain disabled in sandbox mode).');
        }

        $settings->update([
            'base_currency' => strtoupper($validated['base_currency']),
            'monthly_budget' => $monthlyBudget,
            'budget_alert_percent' => $alertPercent,
            'alert_7_days' => $request->boolean('alert_7_days'),
            'alert_3_days' => $request->boolean('alert_3_days'),
        ]);

        return back()->with('success', 'Preferences saved.');
    }

    /** Save dark mode preference from server (also backed by localStorage) */
    public function updateDarkMode(Request $request)
    {
        $user = auth()->user();

        if ($user->isSandbox()) {
            $darkMode = $this->sandbox->updateDarkMode($user->id, $request->boolean('dark_mode'));

            return response()->json(['dark_mode' => $darkMode]);
        }

        $settings = $user->getSettings();
        $settings->update(['dark_mode' => $request->boolean('dark_mode')]);

        return response()->json(['dark_mode' => $settings->dark_mode]);
    }

    /** Update account name + email */
    public function updateAccount(UpdateAccountRequest $request)
    {
        $user = $request->user();

        $response = null;

        if ($user->isSandbox()) {
            $response = back()->with('error', 'The demo evaluation account email cannot be modified.');
        } else {
            $validated = $request->validated();
            unset($validated['current_password']);

            $oldEmail = (string) $user->email;
            $newEmail = strtolower(trim((string) $validated['email']));
            $emailChanged = $newEmail !== strtolower(trim($oldEmail));

            if ($emailChanged && User::where('email', $newEmail)->where('id', '!=', $user->id)->exists()) {
                app(SecurityBanService::class)->recordMaliciousOffense(
                    $request,
                    'Account email collision enumeration attempt',
                    1
                );

                $response = back()->withErrors([
                    'email' => 'Unable to update to that email address. Please verify and try again.',
                ]);
            } else {
                $user->fill([
                    'name' => $validated['name'],
                    'email' => $newEmail,
                ]);

                if ($emailChanged) {
                    $user->email_verified_at = null;
                }

                $user->save();

                $response = $emailChanged
                    ? $this->completeEmailChange($request, $user, $oldEmail, $newEmail)
                    : back()->with('success', 'Account details updated.');
            }
        }

        return $response;
    }

    private function completeEmailChange(Request $request, User $user, string $oldEmail, string $newEmail): RedirectResponse
    {
        SessionRevoker::revokeOtherSessions($user, $request);

        if (! User::isNonRoutableEmail($oldEmail)) {
            Notification::route('mail', $oldEmail)->notify(
                new SecurityEmailChangedNotification($newEmail, (string) $request->ip())
            );
        }

        $verifyKey = 'email-change-verify:'.$user->id;
        if (! RateLimiter::tooManyAttempts($verifyKey, 3)) {
            RateLimiter::hit($verifyKey, 3600);
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('verification.notice')
            ->with('status', 'verification-link-sent');
    }

    /** Change password */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        if ($user->isSandbox()) {
            return back()->with('error', 'The demo evaluation account password cannot be changed.');
        }

        $passwordRule = app()->isProduction()
            ? Password::min(10)->mixedCase()->numbers()->uncompromised()
            : Password::min(8)->mixedCase()->numbers();

        $request->validate([
            'current_password' => ['required', 'string', 'max:128', 'current_password'],
            'password' => ['required', 'string', 'max:128', 'confirmed', $passwordRule],
        ]);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        SessionRevoker::revokeOtherSessions($user, $request);

        return back()->with('success', 'Password changed successfully.');
    }

    /** Permanently delete user account and erase all associated data */
    public function deleteAccount(Request $request)
    {
        $user = $request->user();

        if ($user->isSandbox()) {
            return back()->with('error', 'The demo evaluation account cannot be deleted.');
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'string', 'max:128', 'current_password'],
        ]);

        Auth::logout();

        DB::transaction(function () use ($user) {
            SessionRevoker::revokeAllSessions($user);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->subscriptions()->delete();
            $user->categories()->delete();
            $user->settings()->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'Your account and all associated data have been permanently deleted.');
    }
}
