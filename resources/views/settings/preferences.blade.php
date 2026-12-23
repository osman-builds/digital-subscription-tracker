@extends('settings.layout')

@section('settings_content')
<div class="space-y-5">

    {{-- 1. Preferences & Display --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-600/12 text-brand-700 dark:text-brand-400">
                    <i class="bi bi-sliders2 text-lg"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Preferences &amp; Display</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tracking currency, appearance, and renewal notifications</p>
                </div>
            </div>
        </div>
        <div class="p-5">
            <form action="{{ route('settings.preferences') }}" method="POST" class="space-y-6">
                @csrf @method('PATCH')

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="base_currency" class="ss-label">Base Tracking Currency</label>
                        <select id="base_currency" name="base_currency" class="ss-select">
                            @foreach(\App\Support\CurrencyCatalog::all() as $code => $optionLabel)
                                <option value="{{ $code }}" {{ old('base_currency', $settings->base_currency) === $code ? 'selected' : '' }}>
                                    {{ $optionLabel }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All dashboard spend charts and expenditure reports will automatically convert and display in this currency.</p>
                    </div>

                    <div>
                        <span class="ss-label">Interface Theme</span>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/60">
                            <label for="darkModeToggle" class="flex items-center justify-between gap-3 text-sm font-semibold text-slate-800 dark:text-slate-100 cursor-pointer">
                                <span id="darkModeLabel">{{ $settings->dark_mode ? 'Dark' : 'Light' }} mode</span>
                                <input type="checkbox" role="switch" id="darkModeToggle"
                                       aria-checked="{{ $settings->dark_mode ? 'true' : 'false' }}"
                                       {{ $settings->dark_mode ? 'checked' : '' }}
                                       class="ss-switch shrink-0">
                            </label>
                            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Theme preference saves automatically and syncs instantly across devices.</p>
                        </div>
                    </div>

                    <div>
                        <label for="monthly_budget" class="ss-label">Monthly Budget Guardrail ({{ $settings->base_currency ?? 'MYR' }})</label>
                        <input type="number" step="0.01" min="0" max="999999.99" id="monthly_budget" name="monthly_budget"
                               value="{{ old('monthly_budget', $settings->monthly_budget) }}"
                               placeholder="e.g. 250.00 (Optional)"
                               class="ss-input @error('monthly_budget') ss-input-invalid @enderror">
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Set a monthly ceiling to trigger budget burn alerts and trial-conversion shock warnings.</p>
                        @error('monthly_budget')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="budget_alert_percent" class="ss-label">Early Budget Warning Threshold</label>
                        <select id="budget_alert_percent" name="budget_alert_percent" class="ss-select @error('budget_alert_percent') ss-input-invalid @enderror">
                            @foreach([70, 80, 90, 95] as $pct)
                                <option value="{{ $pct }}" {{ (int) old('budget_alert_percent', $settings->budget_alert_percent ?? 80) === $pct ? 'selected' : '' }}>
                                    Alert at {{ $pct }}% of monthly budget
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Receive a proactive dashboard warning once recurring commitments reach this threshold.</p>
                        @error('budget_alert_percent')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Alert Preferences --}}
                <div class="border-t border-slate-100 pt-5 dark:border-slate-800">
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                        <i class="bi bi-bell text-amber-500"></i><span>Renewal Alerts &amp; Lead Times</span>
                    </h3>
                    @if(auth()->user()->isSandbox())
                        <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400">
                            <i class="bi bi-envelope-slash mr-1"></i>Outbound renewal emails are reserved for verified user accounts and are disabled in sandbox mode.
                        </div>
                    @endif
                    <div class="space-y-2.5">
                        <label for="alert7" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50 {{ auth()->user()->isSandbox() ? 'cursor-not-allowed opacity-70' : 'cursor-pointer' }}">
                            <span class="text-xs">
                                <strong class="text-slate-900 dark:text-white">7-day email reminder</strong>
                                <span class="block text-slate-500 sm:ml-1 sm:inline dark:text-slate-400">— Send a renewal reminder email 7 days before billing</span>
                            </span>
                            <input type="checkbox" role="switch" name="alert_7_days" id="alert7" value="1"
                                   aria-checked="{{ $settings->alert_7_days ? 'true' : 'false' }}"
                                   {{ $settings->alert_7_days ? 'checked' : '' }}
                                   {{ auth()->user()->isSandbox() ? 'disabled' : '' }}
                                   class="ss-switch shrink-0">
                        </label>

                        <label for="alert3" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50 {{ auth()->user()->isSandbox() ? 'cursor-not-allowed opacity-70' : 'cursor-pointer' }}">
                            <span class="text-xs">
                                <strong class="text-slate-900 dark:text-white">3-day urgent email reminder</strong>
                                <span class="block text-slate-500 sm:ml-1 sm:inline dark:text-slate-400">— Send an urgent renewal reminder email 3 days before billing</span>
                            </span>
                            <input type="checkbox" role="switch" name="alert_3_days" id="alert3" value="1"
                                   aria-checked="{{ $settings->alert_3_days ? 'true' : 'false' }}"
                                   {{ $settings->alert_3_days ? 'checked' : '' }}
                                   {{ auth()->user()->isSandbox() ? 'disabled' : '' }}
                                   class="ss-switch shrink-0">
                        </label>
                    </div>
                </div>

                <button type="submit" class="ss-btn ss-btn-primary px-5">
                    <i class="bi bi-check-lg"></i><span>Save Preferences</span>
                </button>
            </form>
        </div>
    </div>

    {{-- FX Note --}}
    <div class="ss-card flex items-start gap-3 bg-slate-50/80 p-5 dark:bg-slate-900/40">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400">
            <i class="bi bi-currency-exchange text-lg"></i>
        </span>
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Multi-Currency Normalization</h3>
            <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                SubShield supports subscriptions entered in any world currency (e.g. USD Netflix, EUR Spotify, GBP AWS). Selecting your base tracking currency above instantly recomputes your monthly burn and annual forecasts using live European Central Bank and central bank FX rates without altering original invoice values.
            </p>
        </div>
    </div>
</div>
@endsection
