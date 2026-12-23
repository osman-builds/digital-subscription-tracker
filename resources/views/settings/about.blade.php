@extends('settings.layout')

@section('settings_content')
<div class="space-y-5">

    {{-- 1. Overview --}}
    <div class="ss-card overflow-hidden">
        <div class="h-[2px] w-full bg-gradient-to-r from-brand-600 via-brand-400 to-gold-400"></div>
        <div class="flex flex-wrap items-center gap-3.5 bg-surface-900 p-5 text-white">
            <img src="/favicon.svg?v=3" width="52" height="52" alt="SubShield icon" class="shrink-0">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-bold">{{ config('branding.name', 'SubShield') }}</h2>
                    <span class="ss-badge border border-gold-400/35 bg-gold-400/10 text-gold-300">v{{ config('branding.version', '2.0.0') }}</span>
                </div>
                <p class="text-xs text-zinc-400">Digital Subscription &amp; Renewal Manager</p>
            </div>
        </div>
        <div class="p-5">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                SubShield helps you track recurring software, cloud, and entertainment subscriptions across currencies with automatic exchange rate conversion, renewal reminders, and spending insights.
            </p>
        </div>
    </div>

    {{-- 2. Core Principles --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
                <i class="bi bi-shield-check text-brand-600 dark:text-brand-400"></i><span>Built for Clarity &amp; Privacy</span>
            </h2>
        </div>
        <div class="grid gap-3.5 p-5 md:grid-cols-2">
            @foreach([
                ['bi-shield-check', 'bg-brand-600/12 text-brand-700 dark:text-brand-400', 'No Bank Logins Required', 'Track every subscription without linking bank accounts or sharing card numbers.'],
                ['bi-currency-exchange', 'bg-gold-400/15 text-gold-600 dark:text-gold-300', 'Automatic Multi-Currency Conversion', 'Enter bills in their original currency and view unified monthly and annual totals in your preferred currency.'],
                ['bi-bell', 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-400', 'Proactive Renewal Alerts', 'Get ahead of upcoming renewals, expiring free trials, and unexpected price increases.'],
                ['bi-trash3-fill', 'bg-rose-500/12 text-rose-600 dark:text-rose-400', 'Full Control of Your Data', 'Export your records anytime or permanently delete your account and all data in one step.'],
            ] as [$icon, $tint, $title, $desc])
                <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-900/50">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $tint }}"><i class="bi {{ $icon }}"></i></span>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-white">{{ $title }}</div>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 3. Currency & FX Status --}}
    <div class="ss-card overflow-hidden">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-currency-exchange text-slate-500"></i><span>Currency Status</span>
            </h2>
        </div>
        <div class="grid gap-3.5 p-5 md:grid-cols-2">
            <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-900/50">
                <div class="text-xs text-slate-500 dark:text-slate-400">Base Currency</div>
                <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                    {{ $settings->base_currency }} ({{ app(\App\Services\FxRateService::class)->symbol($settings->base_currency) }})
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-900/50">
                <div class="text-xs text-slate-500 dark:text-slate-400">Exchange Rates</div>
                @php
                    $fxService = app(\App\Services\FxRateService::class);
                    $fxTs = $fxService->lastUpdated();
                    $isFallback = $fxService->isFallback();
                @endphp
                <div class="mt-1 text-sm font-bold {{ $isFallback ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400' }}">
                    <i class="bi {{ $isFallback ? 'bi-exclamation-triangle-fill' : 'bi-check2-circle' }} mr-1"></i>
                    {{ $isFallback ? 'Offline Fallback Rates' : ($fxTs ? 'Updated ' . \Carbon\Carbon::parse($fxTs)->diffForHumans() : 'Up to date') }}
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Support --}}
    <div class="ss-card flex flex-wrap items-center justify-between gap-3 bg-slate-50/80 p-5 dark:bg-slate-900/40">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Support &amp; Feedback</h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Questions, suggestions, or issues? Reach out anytime.</p>
        </div>
        <a href="mailto:{{ config('branding.support_email') }}" class="ss-btn ss-btn-outline-primary py-2 text-xs">
            <i class="bi bi-envelope"></i><span>{{ config('branding.support_email') }}</span>
        </a>
    </div>
</div>
@endsection
