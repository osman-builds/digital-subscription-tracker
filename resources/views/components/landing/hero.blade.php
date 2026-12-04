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

<section class="relative overflow-hidden pt-28 pb-16 sm:pt-36 sm:pb-24">
    <div class="hero-grid pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute top-4 left-1/2 h-[480px] w-[820px] -translate-x-1/2 rounded-full bg-indigo-500/20 blur-[120px]"></div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-12">
            {{-- Left: Value Proposition --}}
            <div class="lg:col-span-6">
                <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-indigo-400/35 bg-indigo-500/15 px-3.5 py-1.5 text-xs font-semibold text-indigo-200 shadow-sm shadow-indigo-500/10">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-400 shadow-[0_0_8px_#10b981]"></span>
                    <span>Zero Bank Logins Required · Privacy-First Architecture</span>
                </div>

                <h1 class="mb-4 text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-[3.4rem] lg:leading-[1.08]">
                    Take Control of<br>
                    <span class="bg-gradient-to-r from-white via-indigo-200 to-indigo-400 bg-clip-text text-transparent">Recurring Subscriptions</span><br>
                    With Proactive Defense.
                </h1>

                <p class="mb-7 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                    A modern, privacy-preserving defense against silent price creep, expiring trial shocks, and currency exchange surprises. Zero bank credentials needed.
                </p>

                <div class="mb-7 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 px-6 py-3.5 text-sm font-semibold text-white shadow-[0_0_26px_rgba(99,102,241,0.45)] transition duration-200 hover:-translate-y-0.5 hover:from-indigo-400 hover:to-indigo-500 hover:shadow-[0_0_36px_rgba(99,102,241,0.65)]">
                        <i class="bi bi-shield-check"></i><span>Start Free — No Card Needed</span>
                    </a>
                    <a href="{{ route('demo.show') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur-sm transition duration-200 hover:-translate-y-0.5 hover:border-white/25 hover:bg-white/10">
                        <i class="bi bi-box-arrow-in-right"></i><span>Launch 1-Hour Sandbox</span>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2.5 text-xs font-medium text-slate-200 sm:text-sm">
                    <div class="flex items-center gap-2"><i class="bi bi-check2-circle text-base text-emerald-400"></i><span>Multimodal AI Receipt Scanner</span></div>
                    <div class="flex items-center gap-2"><i class="bi bi-check2-circle text-base text-emerald-400"></i><span>160+ World Currencies via ECB</span></div>
                    <div class="flex items-center gap-2"><i class="bi bi-check2-circle text-base text-emerald-400"></i><span>Price Creep &amp; Trial-Shock Guard</span></div>
                </div>
            </div>

            {{-- Right: Floating 3D Interactive Dashboard Preview --}}
            <div class="relative lg:col-span-6">
                <div class="pointer-events-none absolute -inset-4 rounded-3xl bg-gradient-to-tr from-indigo-500/20 via-purple-500/10 to-emerald-500/15 blur-2xl"></div>
                <div class="ss-float-card relative overflow-hidden rounded-2xl border border-white/15 bg-[#12192b]/95 shadow-[0_28px_65px_-12px_rgba(0,0,0,0.75)] ring-1 ring-indigo-500/25">
                    {{-- Window Header + Live Currency Switcher --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 bg-[#0e1526] px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#ff5f56]"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#ffbd2e]"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#27c93f]"></span>
                            <span class="ml-2 text-xs font-bold text-white">SubShield · Intelligence Dashboard</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach(['USD' => '$ USD', 'EUR' => '€ EUR', 'GBP' => '£ GBP', 'AUD' => 'A$ AUD'] as $code => $label)
                                <button type="button"
                                        data-curr="{{ $code }}"
                                        class="currency-pill-btn cursor-pointer rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $curr === $code ? 'active border-indigo-400 bg-indigo-600 text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-3 p-4 sm:p-5">
                        {{-- KPI Row --}}
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                                <div class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Monthly Commitment</div>
                                <div id="stat-monthly" class="mt-1 text-2xl font-extrabold text-emerald-400 transition-opacity">{{ $p['monthly'] }}</div>
                                <div class="mt-0.5 text-xs text-slate-400">Cap: <span id="stat-budget">{{ $p['budget'] }}</span> (88.6%)</div>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                                <div class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Optimization Score</div>
                                <div class="mt-1 flex items-baseline gap-1 text-2xl font-extrabold text-indigo-400">
                                    <span>88</span><span class="text-sm font-normal text-slate-400">/ 100</span>
                                </div>
                                <span class="mt-1 inline-block rounded-full bg-indigo-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-200">Good · 2 Factor Deductions</span>
                            </div>
                        </div>

                        {{-- Price Creep Banner --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-500/30 bg-rose-500/12 px-3.5 py-2.5">
                            <div class="flex min-w-0 flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-md bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold text-white uppercase">Price Creep</span>
                                <span class="text-slate-100">Netflix increased +10.7% (+$2.50 USD) detected via AI Scan</span>
                            </div>
                            <span id="stat-creep-impact" class="shrink-0 rounded-md border border-white/15 bg-slate-900 px-2 py-0.5 text-[11px] font-semibold text-slate-300">{{ $p['creep'] }}</span>
                        </div>

                        {{-- Portfolio Rows --}}
                        <div class="space-y-2 rounded-xl border border-white/10 bg-[#0b101d] p-3.5">
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-bold tracking-wider text-white uppercase">
                                    <i class="bi bi-shield-check mr-1 text-emerald-400"></i>Active Portfolio
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>Live ECB FX Sync
                                </span>
                            </div>

                            <div class="flex items-center gap-3 rounded-xl border border-white/8 bg-white/[0.03] px-3 py-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-white/10">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://netflix.com&size=64" alt="Netflix" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white">Netflix Premium</div>
                                    <div class="truncate text-[11px] text-slate-400">USD 15.49 · Entertainment</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-sm font-bold text-emerald-400" data-usd="15.49" data-aud="23.70" data-eur="14.36" data-gbp="12.31">{{ $p['netflix'] }}</div>
                                    <span class="inline-block rounded-full border border-rose-500/30 bg-rose-500/20 px-2 py-0.5 text-[10px] font-semibold text-rose-300">+10.7% Creep</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 rounded-xl border border-white/8 bg-white/[0.03] px-3 py-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-white/10">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://openai.com&size=64" alt="ChatGPT" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white">ChatGPT Plus</div>
                                    <div class="truncate text-[11px] text-slate-400">USD 20.00 · Free Trial Ending</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-sm font-bold text-amber-400" data-usd="20.00" data-aud="30.60" data-eur="18.54" data-gbp="15.89">{{ $p['chatgpt'] }}</div>
                                    <span class="inline-block rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-bold text-slate-950">Trial: 3d Left</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 rounded-xl border border-white/8 bg-white/[0.03] px-3 py-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-white/10">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://apple.com&size=64" alt="iCloud+" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white">iCloud+ 2TB</div>
                                    <div class="truncate text-[11px] text-slate-400">USD 9.99 · Cloud Storage</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-sm font-bold text-emerald-400" data-usd="10.09" data-aud="15.44" data-eur="9.35" data-gbp="8.02">{{ $p['icloud'] }}</div>
                                    <span class="inline-block rounded-full border border-sky-400/30 bg-sky-500/20 px-2 py-0.5 text-[10px] font-semibold text-sky-300">Overlap with Google One</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 rounded-xl border border-white/8 bg-white/[0.03] px-3 py-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-900 ring-1 ring-white/10">
                                    <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://spotify.com&size=64" alt="Spotify" class="h-5 w-5 rounded object-contain">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-white">Spotify Family</div>
                                    <div class="truncate text-[11px] text-slate-400">EUR 10.99 · Music</div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="sub-amount text-sm font-bold text-emerald-400" data-usd="11.85" data-aud="18.13" data-eur="10.99" data-gbp="9.42">{{ $p['spotify'] }}</div>
                                    <div class="text-[11px] text-slate-400">in 5 days</div>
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
<section class="overflow-hidden border-y border-white/10 bg-[#0d1220] py-7">
    <div class="mx-auto mb-4 max-w-7xl px-4 text-center">
        <span class="text-[11px] font-semibold tracking-widest text-slate-400 uppercase">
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
            <div class="flex shrink-0 items-center gap-2.5 text-sm font-semibold text-slate-300 opacity-80 transition hover:text-white hover:opacity-100">
                <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://{{ $b[1] }}&size=64" alt="{{ $b[0] }}" class="h-5 w-5 rounded">
                <span>{{ $b[0] }}</span>
            </div>
        @endforeach
    </div>
</section>
