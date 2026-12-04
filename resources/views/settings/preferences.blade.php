@extends('settings.layout')

@section('settings_content')
<div class="space-y-5">

    {{-- 1. Preferences & Display --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-500/12 text-indigo-600 dark:text-indigo-400">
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
                            <optgroup label="Popular Global Currencies">
                                <option value="USD" {{ $settings->base_currency === 'USD' ? 'selected' : '' }}>USD – US Dollar ($)</option>
                                <option value="EUR" {{ $settings->base_currency === 'EUR' ? 'selected' : '' }}>EUR – Euro (€)</option>
                                <option value="GBP" {{ $settings->base_currency === 'GBP' ? 'selected' : '' }}>GBP – British Pound (£)</option>
                                <option value="MYR" {{ $settings->base_currency === 'MYR' ? 'selected' : '' }}>MYR – Malaysian Ringgit (RM)</option>
                                <option value="SGD" {{ $settings->base_currency === 'SGD' ? 'selected' : '' }}>SGD – Singapore Dollar (S$)</option>
                                <option value="AUD" {{ $settings->base_currency === 'AUD' ? 'selected' : '' }}>AUD – Australian Dollar (A$)</option>
                                <option value="CAD" {{ $settings->base_currency === 'CAD' ? 'selected' : '' }}>CAD – Canadian Dollar (C$)</option>
                                <option value="JPY" {{ $settings->base_currency === 'JPY' ? 'selected' : '' }}>JPY – Japanese Yen (¥)</option>
                                <option value="CNY" {{ $settings->base_currency === 'CNY' ? 'selected' : '' }}>CNY – Chinese Yuan (¥)</option>
                                <option value="INR" {{ $settings->base_currency === 'INR' ? 'selected' : '' }}>INR – Indian Rupee (₹)</option>
                            </optgroup>
                            <optgroup label="Asia &amp; Pacific">
                                <option value="IDR" {{ $settings->base_currency === 'IDR' ? 'selected' : '' }}>IDR – Indonesian Rupiah (Rp)</option>
                                <option value="PHP" {{ $settings->base_currency === 'PHP' ? 'selected' : '' }}>PHP – Philippine Peso (₱)</option>
                                <option value="THB" {{ $settings->base_currency === 'THB' ? 'selected' : '' }}>THB – Thai Baht (฿)</option>
                                <option value="VND" {{ $settings->base_currency === 'VND' ? 'selected' : '' }}>VND – Vietnamese Dong (₫)</option>
                                <option value="KRW" {{ $settings->base_currency === 'KRW' ? 'selected' : '' }}>KRW – South Korean Won (₩)</option>
                                <option value="HKD" {{ $settings->base_currency === 'HKD' ? 'selected' : '' }}>HKD – Hong Kong Dollar (HK$)</option>
                                <option value="TWD" {{ $settings->base_currency === 'TWD' ? 'selected' : '' }}>TWD – New Taiwan Dollar (NT$)</option>
                                <option value="NZD" {{ $settings->base_currency === 'NZD' ? 'selected' : '' }}>NZD – New Zealand Dollar (NZ$)</option>
                                <option value="PKR" {{ $settings->base_currency === 'PKR' ? 'selected' : '' }}>PKR – Pakistani Rupee (₨)</option>
                                <option value="BDT" {{ $settings->base_currency === 'BDT' ? 'selected' : '' }}>BDT – Bangladeshi Taka (৳)</option>
                            </optgroup>
                            <optgroup label="Middle East &amp; Africa">
                                <option value="SAR" {{ $settings->base_currency === 'SAR' ? 'selected' : '' }}>SAR – Saudi Riyal (SAR)</option>
                                <option value="AED" {{ $settings->base_currency === 'AED' ? 'selected' : '' }}>AED – UAE Dirham (AED)</option>
                                <option value="QAR" {{ $settings->base_currency === 'QAR' ? 'selected' : '' }}>QAR – Qatari Riyal (QAR)</option>
                                <option value="KWD" {{ $settings->base_currency === 'KWD' ? 'selected' : '' }}>KWD – Kuwaiti Dinar (KWD)</option>
                                <option value="EGP" {{ $settings->base_currency === 'EGP' ? 'selected' : '' }}>EGP – Egyptian Pound (EGP)</option>
                                <option value="ZAR" {{ $settings->base_currency === 'ZAR' ? 'selected' : '' }}>ZAR – South African Rand (R)</option>
                                <option value="NGN" {{ $settings->base_currency === 'NGN' ? 'selected' : '' }}>NGN – Nigerian Naira (₦)</option>
                                <option value="KES" {{ $settings->base_currency === 'KES' ? 'selected' : '' }}>KES – Kenyan Shilling (KES)</option>
                            </optgroup>
                            <optgroup label="Europe &amp; Americas">
                                <option value="CHF" {{ $settings->base_currency === 'CHF' ? 'selected' : '' }}>CHF – Swiss Franc (CHF)</option>
                                <option value="SEK" {{ $settings->base_currency === 'SEK' ? 'selected' : '' }}>SEK – Swedish Krona (SEK)</option>
                                <option value="NOK" {{ $settings->base_currency === 'NOK' ? 'selected' : '' }}>NOK – Norwegian Krone (NOK)</option>
                                <option value="DKK" {{ $settings->base_currency === 'DKK' ? 'selected' : '' }}>DKK – Danish Krone (DKK)</option>
                                <option value="PLN" {{ $settings->base_currency === 'PLN' ? 'selected' : '' }}>PLN – Polish Zloty (zł)</option>
                                <option value="TRY" {{ $settings->base_currency === 'TRY' ? 'selected' : '' }}>TRY – Turkish Lira (₺)</option>
                                <option value="BRL" {{ $settings->base_currency === 'BRL' ? 'selected' : '' }}>BRL – Brazilian Real (R$)</option>
                                <option value="MXN" {{ $settings->base_currency === 'MXN' ? 'selected' : '' }}>MXN – Mexican Peso ($)</option>
                                <option value="CLP" {{ $settings->base_currency === 'CLP' ? 'selected' : '' }}>CLP – Chilean Peso ($)</option>
                                <option value="COP" {{ $settings->base_currency === 'COP' ? 'selected' : '' }}>COP – Colombian Peso ($)</option>
                                <option value="ARS" {{ $settings->base_currency === 'ARS' ? 'selected' : '' }}>ARS – Argentine Peso ($)</option>
                            </optgroup>
                        </select>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">All dashboard spend charts and expenditure reports will automatically convert and display in this currency.</p>
                    </div>

                    <div>
                        <span class="ss-label">Interface Theme</span>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/60">
                            <label for="darkModeToggle" class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800 dark:text-slate-100 cursor-pointer">
                                <input type="checkbox" role="switch" id="darkModeToggle"
                                       aria-checked="{{ $settings->dark_mode ? 'true' : 'false' }}"
                                       {{ $settings->dark_mode ? 'checked' : '' }}
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span id="darkModeLabel">{{ $settings->dark_mode ? 'Dark' : 'Light' }} mode</span>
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
                        <label for="alert7" class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50 cursor-pointer">
                            <input type="checkbox" role="switch" name="alert_7_days" id="alert7" value="1"
                                   aria-checked="{{ $settings->alert_7_days ? 'true' : 'false' }}"
                                   {{ $settings->alert_7_days ? 'checked' : '' }}
                                   {{ auth()->user()->isSandbox() ? 'disabled' : '' }}
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs">
                                <strong class="text-slate-900 dark:text-white">7-day reminder</strong>
                                <span class="block text-slate-500 sm:ml-1 sm:inline dark:text-slate-400">— Display on upcoming dashboard renewals 7 days prior</span>
                            </span>
                        </label>

                        <label for="alert3" class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50 cursor-pointer">
                            <input type="checkbox" role="switch" name="alert_3_days" id="alert3" value="1"
                                   aria-checked="{{ $settings->alert_3_days ? 'true' : 'false' }}"
                                   {{ $settings->alert_3_days ? 'checked' : '' }}
                                   {{ auth()->user()->isSandbox() ? 'disabled' : '' }}
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs">
                                <strong class="text-slate-900 dark:text-white">3-day urgent reminder</strong>
                                <span class="block text-slate-500 sm:ml-1 sm:inline dark:text-slate-400">— Highlight urgently on dashboard 3 days prior</span>
                            </span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="ss-btn ss-btn-primary px-5">
                    <i class="bi bi-check-lg"></i><span>Save Preferences</span>
                </button>
            </form>
        </div>
    </div>

    {{-- 2. Accessibility Settings --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/12 text-amber-600 dark:text-amber-400">
                    <i class="bi bi-universal-access text-lg"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Accessibility</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Optional visual and motion comfort settings saved on this device</p>
                </div>
            </div>
        </div>
        <div class="space-y-3 p-5">
            <label for="highContrastToggle" class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50 cursor-pointer">
                <input type="checkbox" role="switch" id="highContrastToggle"
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="text-xs">
                    <strong class="text-slate-900 dark:text-white">High Contrast &amp; Larger Text</strong>
                    <span class="mt-0.5 block text-slate-500 dark:text-slate-400">Increases text size (+12.5%), boosts contrast, strengthens card borders, and highlights keyboard focus outlines for users with low vision.</span>
                </span>
            </label>

            <label for="reduceMotionToggle" class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50 cursor-pointer">
                <input type="checkbox" role="switch" id="reduceMotionToggle"
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="text-xs">
                    <strong class="text-slate-900 dark:text-white">Reduce Motion</strong>
                    <span class="mt-0.5 block text-slate-500 dark:text-slate-400">Turns off floating animations, marquee motion, and transitions across SubShield.</span>
                </span>
            </label>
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
