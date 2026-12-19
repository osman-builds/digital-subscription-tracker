@props(['initialCurrency' => 'USD'])

@php
    $curr = in_array($initialCurrency, ['USD', 'EUR', 'GBP', 'AUD'], true) ? $initialCurrency : 'USD';
    $previewMap = [
        'USD' => ['sym' => '$', 'monthly' => '$ 103.49', 'budget' => '$ 116.85', 'creep' => '+$ 30.00/yr', 'netflix' => '$ 15.49', 'chatgpt' => '$ 20.00', 'icloud' => '$ 10.09', 'spotify' => '$ 11.85'],
        'EUR' => ['sym' => '€', 'monthly' => '€ 95.94', 'budget' => '€ 108.33', 'creep' => '+€ 27.80/yr', 'netflix' => '€ 14.36', 'chatgpt' => '€ 18.54', 'icloud' => '€ 9.35', 'spotify' => '€ 10.99'],
        'GBP' => ['sym' => '£', 'monthly' => '£ 82.23', 'budget' => '£ 92.85', 'creep' => '+£ 23.85/yr', 'netflix' => '£ 12.31', 'chatgpt' => '£ 15.89', 'icloud' => '£ 8.02', 'spotify' => '£ 9.42'],
        'AUD' => ['sym' => 'A$', 'monthly' => 'A$ 158.34', 'budget' => 'A$ 178.80', 'creep' => '+A$ 45.90/yr', 'netflix' => 'A$ 23.70', 'chatgpt' => 'A$ 30.60', 'icloud' => 'A$ 15.44', 'spotify' => 'A$ 18.13'],
    ];
    $p = $previewMap[$curr];
@endphp

<section class="relative overflow-hidden pt-22 pb-14 sm:pt-36 sm:pb-24">
    <div class="hero-grid pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute top-4 left-1/2 h-[480px] w-[820px] -translate-x-1/2 rounded-full bg-indigo-500/20 blur-[120px]"></div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
            {{-- Left: High-Contrast Value Proposition --}}
            <div class="min-w-0 text-center lg:col-span-6 lg:text-left">
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-indigo-400/50 bg-indigo-500/20 px-3 py-1 text-[11px] font-semibold text-indigo-100 shadow-sm shadow-indigo-500/15 sm:mb-6 sm:gap-2.5 sm:px-4 sm:py-1.5 sm:text-sm">
                    <span class="h-2 w-2 shrink-0 animate-pulse rounded-full bg-emerald-400 shadow-[0_0_8px_#10b981] sm:h-2.5 sm:w-2.5" aria-hidden="true"></span>
                    <span>No Bank Login Required</span>
                </div>

                <h1 class="mb-4 text-[2rem] leading-[1.12] font-extrabold tracking-tight text-white sm:mb-5 sm:text-5xl lg:text-[3.4rem] lg:leading-[1.1]">
                    Take Control of<br>
                    <span class="bg-gradient-to-r from-white via-indigo-200 to-indigo-300 bg-clip-text text-transparent">Recurring Subscriptions</span><br>
                    With Proactive Defense.
                </h1>

                <p class="mx-auto mb-6 max-w-xl text-sm leading-relaxed text-slate-200 sm:mb-8 sm:text-lg lg:mx-0">
                    A modern defense against silent price creep, expiring trial shocks, and currency exchange surprises.
                </p>

                <div class="mb-6 flex flex-wrap items-center justify-center gap-2.5 sm:mb-8 sm:gap-3 lg:justify-start">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 px-4 py-2.5 text-xs font-bold whitespace-nowrap text-white shadow-[0_0_24px_rgba(99,102,241,0.45)] transition duration-200 hover:-translate-y-0.5 hover:from-indigo-400 hover:to-indigo-500 hover:shadow-[0_0_32px_rgba(99,102,241,0.65)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 sm:px-5 sm:py-2.5 sm:text-sm">
                        <i class="bi bi-shield-check"></i><span>Get Started Free</span>
                    </a>
                    <a href="{{ route('demo.show') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-500/80 bg-slate-800/80 px-4 py-2.5 text-xs font-bold whitespace-nowrap text-white backdrop-blur-sm transition duration-200 hover:-translate-y-0.5 hover:border-indigo-300 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 sm:px-5 sm:py-2.5 sm:text-sm">
                        <i class="bi bi-box-arrow-in-right"></i><span>Try 10-Min Demo</span>
                    </a>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-medium text-slate-100 sm:gap-x-6 sm:gap-y-3 sm:text-sm lg:justify-start">
                    <div class="flex items-center gap-1.5 sm:gap-2"><i class="bi bi-check2-circle text-base text-emerald-300 sm:text-lg" aria-hidden="true"></i><span>AI Receipt &amp; PDF Import</span></div>
                    <div class="flex items-center gap-1.5 sm:gap-2"><i class="bi bi-check2-circle text-base text-emerald-300 sm:text-lg" aria-hidden="true"></i><span>160+ World Currencies</span></div>
                    <div class="flex items-center gap-1.5 sm:gap-2"><i class="bi bi-check2-circle text-base text-emerald-300 sm:text-lg" aria-hidden="true"></i><span>Price Creep &amp; Trial-Shock Guard</span></div>
                </div>
            </div>

            {{-- Right: Floating 3D Auto-Cycling Multi-Currency Dashboard Preview --}}
            <div class="relative mx-auto w-full min-w-0 max-w-xl lg:col-span-6 lg:max-w-none">
                <div class="ss-ambient-aura pointer-events-none absolute -inset-2 rounded-3xl bg-gradient-to-tr from-indigo-500/25 via-purple-500/15 to-emerald-500/20 blur-2xl sm:-inset-4"></div>
                <div id="heroPreviewWindow" class="ss-float-card relative w-full max-w-full overflow-hidden rounded-2xl border border-slate-600/80 bg-[#11192c] shadow-[0_28px_65px_-12px_rgba(0,0,0,0.8)] ring-1 ring-indigo-400/30">
                    {{-- Window Header + Auto-Cycling Currency Switcher --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-700/80 bg-[#0d1424] px-3 py-3 sm:gap-2.5 sm:px-4 sm:py-3.5">
                        <div class="flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#ff5f56]" aria-hidden="true"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#ffbd2e]" aria-hidden="true"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#27c93f]" aria-hidden="true"></span>
                            <span class="ml-2 text-xs font-bold text-white sm:text-sm">SubShield · Live FX Preview</span>
                        </div>
                        <fieldset class="m-0 flex flex-wrap items-center gap-1.5 border-0 p-0">
                            <legend class="sr-only">Preview display currency</legend>
                            @foreach(['USD' => '$ USD', 'EUR' => '€ EUR', 'GBP' => '£ GBP', 'AUD' => 'A$ AUD'] as $code => $label)
                                <button type="button"
                                        data-curr="{{ $code }}"
                                        aria-pressed="{{ $curr === $code ? 'true' : 'false' }}"
                                        class="currency-pill-btn cursor-pointer rounded-lg border px-2.5 py-1 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-amber-300 {{ $curr === $code ? 'active border-indigo-300 bg-indigo-600 text-white' : 'border-slate-600/80 bg-slate-800/80 text-slate-200 hover:border-indigo-400 hover:text-white' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                            <button type="button" id="currencyAutoToggle" aria-pressed="true" title="Pause or resume automatic currency cycling"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-emerald-400/50 bg-emerald-500/15 px-2 py-1 text-xs font-semibold text-emerald-200 transition hover:bg-emerald-500/25 focus-visible:outline-2 focus-visible:outline-amber-300">
                                <i class="bi bi-pause-fill"></i><span>Auto FX</span>
                            </button>
                        </fieldset>
                    </div>

                    <div class="space-y-3 p-3 sm:space-y-3.5 sm:p-5">
                        {{-- KPI Row --}}
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="min-w-0 rounded-xl border border-slate-700/80 bg-[#162038] p-3.5 sm:p-4">
                                <div class="text-xs font-bold tracking-wider text-slate-300 uppercase">Monthly Commitment</div>
                                <div id="stat-monthly" aria-live="polite" class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-300 transition-opacity">{{ $p['monthly'] }}</div>
                                <div class="mt-1 text-xs font-medium text-slate-300">Cap: <span id="stat-budget" class="tabular-nums text-white">{{ $p['budget'] }}</span> (88.6%)</div>
                            </div>
                            <div class="min-w-0 rounded-xl border border-slate-700/80 bg-[#162038] p-3.5 sm:p-4">
                                <div class="text-xs font-bold tracking-wider text-slate-300 uppercase">Optimization Score</div>
                                <div class="mt-1 flex items-baseline gap-1 text-2xl font-extrabold text-indigo-300">
                                    <span>88</span><span class="text-sm font-medium text-slate-300">/ 100</span>
                                </div>
                                <span class="mt-1.5 inline-block rounded-full border border-indigo-400/40 bg-indigo-500/25 px-2.5 py-0.5 text-xs font-semibold text-indigo-100">Good · 2 Factor Deductions</span>
                            </div>
                        </div>

                        {{-- Price Creep Banner --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-400/50 bg-rose-500/15 px-3 py-2.5 sm:px-3.5">
                            <div class="flex min-w-0 flex-wrap items-center gap-2 text-xs sm:text-sm">
                                <span class="rounded-md bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white uppercase">Price Creep</span>
                                <span class="font-medium text-white">Netflix increased +10.7% (+$2.50 USD) detected from your receipt</span>
                            </div>
                            <span id="stat-creep-impact" class="shrink-0 rounded-md border border-slate-500 bg-slate-900 px-2.5 py-0.5 text-xs font-bold tabular-nums text-slate-100">{{ $p['creep'] }}</span>
                        </div>

                        {{-- Portfolio Rows --}}
                        <div class="space-y-2 rounded-xl border border-slate-700/80 bg-[#0b101d] p-2.5 sm:space-y-2.5 sm:p-3.5">
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-1.5 sm:gap-2">
                                <span class="text-xs font-bold tracking-wider text-white uppercase">
                                    <i class="bi bi-shield-check mr-1.5 text-emerald-300" aria-hidden="true"></i>Active Portfolio
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/40 bg-emerald-500/20 px-2 py-0.5 text-[11px] font-semibold text-emerald-200 sm:px-2.5 sm:text-xs">
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-300" aria-hidden="true"></span>Live Rates
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-700/70 bg-[#131c31] px-2.5 py-2 sm:gap-3 sm:px-3.5 sm:py-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-slate-600 sm:h-9 sm:w-9">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://netflix.com&size=64" alt="Netflix" width="20" height="20" loading="lazy" decoding="async" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white sm:text-sm">Netflix Premium</div>
                                    <div class="truncate text-[11px] text-slate-300 sm:text-xs">USD 15.49 · Entertainment</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-xs font-bold tabular-nums text-emerald-300 sm:text-sm" data-usd="15.49" data-aud="23.70" data-eur="14.36" data-gbp="12.31">{{ $p['netflix'] }}</div>
                                    <span class="inline-block rounded-full border border-rose-400/50 bg-rose-500/25 px-1.5 py-0.5 text-[10px] font-semibold text-rose-200 sm:px-2 sm:text-[11px]">+10.7% Creep</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-700/70 bg-[#131c31] px-2.5 py-2 sm:gap-3 sm:px-3.5 sm:py-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-slate-600 sm:h-9 sm:w-9">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://openai.com&size=64" alt="ChatGPT" width="20" height="20" loading="lazy" decoding="async" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white sm:text-sm">ChatGPT Plus</div>
                                    <div class="truncate text-[11px] text-slate-300 sm:text-xs">USD 20.00 · Free Trial Ending</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-xs font-bold tabular-nums text-amber-300 sm:text-sm" data-usd="20.00" data-aud="30.60" data-eur="18.54" data-gbp="15.89">{{ $p['chatgpt'] }}</div>
                                    <span class="inline-block rounded-full bg-amber-300 px-1.5 py-0.5 text-[10px] font-bold text-slate-950 sm:px-2 sm:text-[11px]">Trial: 3d Left</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-700/70 bg-[#131c31] px-2.5 py-2 sm:gap-3 sm:px-3.5 sm:py-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-slate-600 sm:h-9 sm:w-9">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://apple.com&size=64" alt="iCloud+" width="20" height="20" loading="lazy" decoding="async" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white sm:text-sm">iCloud+ 2TB</div>
                                    <div class="truncate text-[11px] text-slate-300 sm:text-xs">USD 9.99 · Cloud Storage</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-xs font-bold tabular-nums text-emerald-300 sm:text-sm" data-usd="10.09" data-aud="15.44" data-eur="9.35" data-gbp="8.02">{{ $p['icloud'] }}</div>
                                    <span class="inline-block rounded-full border border-sky-300/50 bg-sky-500/25 px-1.5 py-0.5 text-[10px] font-semibold text-sky-100 sm:px-2 sm:text-[11px]">Overlap: Google One</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-700/70 bg-[#131c31] px-2.5 py-2 sm:gap-3 sm:px-3.5 sm:py-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-slate-600 sm:h-9 sm:w-9">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://spotify.com&size=64" alt="Spotify" width="20" height="20" loading="lazy" decoding="async" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white sm:text-sm">Spotify Family</div>
                                    <div class="truncate text-[11px] text-slate-300 sm:text-xs">EUR 10.99 · Music</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-xs font-bold tabular-nums text-emerald-300 sm:text-sm" data-usd="11.85" data-aud="18.13" data-eur="10.99" data-gbp="9.42">{{ $p['spotify'] }}</div>
                                    <div class="text-[11px] font-medium text-slate-300 sm:text-xs">in 5 days</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ── Brand Marquee ──────────────────────────────────────────────────── --}}
<section class="overflow-hidden border-y border-slate-700/70 bg-[#0d1220] py-7">
    <div class="mx-auto mb-4 max-w-7xl px-4 text-center">
        <span class="text-xs font-bold tracking-widest text-slate-200 uppercase">
            Seamlessly monitor recurring subscriptions from global digital providers
        </span>
    </div>
    <div class="ss-marquee-track">
        @php
            $marqueeBrands = [
                ['Netflix', 'netflix.com'],
                ['Spotify', 'spotify.com'],
                ['GitHub', 'github.com'],
                ['ChatGPT Plus', 'openai.com'],
                ['Adobe Creative Cloud', 'adobe.com'],
                ['Apple iCloud+', 'apple.com'],
                ['Google One', 'google.com'],
                ['JetBrains', 'jetbrains.com'],
                ['Notion', 'notion.so'],
                ['Canva', 'canva.com'],
                ['Disney+', 'disneyplus.com'],
                ['Microsoft 365', 'microsoft.com'],
            ];
            $allMarquee = array_merge($marqueeBrands, $marqueeBrands);
        @endphp
        @foreach($allMarquee as $b)
            <div class="flex shrink-0 items-center gap-2.5 text-sm font-semibold text-slate-200 transition hover:text-white">
                <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://{{ $b[1] }}&size=64" alt="{{ $b[0] }}" width="20" height="20" loading="lazy" decoding="async" class="h-5 w-5 rounded">
                <span>{{ $b[0] }}</span>
            </div>
        @endforeach
    </div>
</section>

{{-- ── Human Trust & Impact Ribbon ────────────────────────────────────── --}}
<section class="border-b border-slate-800/80 bg-[#0a0e18] py-8" aria-label="Key platform highlights">
    <div class="mx-auto grid max-w-6xl grid-cols-2 gap-4 px-4 text-center sm:px-6 lg:grid-cols-4 lg:px-8">
        <div class="rounded-2xl border border-slate-800/90 bg-[#101728] px-4 py-3.5">
            <div class="text-xl font-extrabold text-emerald-300 sm:text-2xl">Avg. $348/yr</div>
            <div class="mt-0.5 text-xs font-medium text-slate-300">Forgotten spend prevented</div>
        </div>
        <div class="rounded-2xl border border-slate-800/90 bg-[#101728] px-4 py-3.5">
            <div class="text-xl font-extrabold text-indigo-300 sm:text-2xl">&lt; 60 sec</div>
            <div class="mt-0.5 text-xs font-medium text-slate-300">Fast workspace setup</div>
        </div>
        <div class="rounded-2xl border border-slate-800/90 bg-[#101728] px-4 py-3.5">
            <div class="text-xl font-extrabold text-sky-300 sm:text-2xl">160+ FX</div>
            <div class="mt-0.5 text-xs font-medium text-slate-300">Automatic currency conversion</div>
        </div>
        <div class="rounded-2xl border border-slate-800/90 bg-[#101728] px-4 py-3.5">
            <div class="text-xl font-extrabold text-amber-300 sm:text-2xl">AI Import</div>
            <div class="mt-0.5 text-xs font-medium text-slate-300">Instant screenshot &amp; PDF extract</div>
        </div>
    </div>
</section>
