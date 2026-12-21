@php
    $canonicalBase = rtrim((string) config('app.url', 'https://mysubshield.me'), '/');
    $canonicalUrl = $canonicalBase.'/';
    $ogBannerUrl = $canonicalBase.'/icons/og-banner.png';
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                'name' => 'SubShield',
                'alternateName' => 'SubShield Subscription Tracker',
                'url' => $canonicalUrl,
            ],
            [
                '@type' => 'Organization',
                'name' => 'SubShield',
                'url' => $canonicalUrl,
                'logo' => $canonicalBase.'/icons/icon-512.png',
            ],
            [
                '@type' => 'SoftwareApplication',
                'name' => 'SubShield',
                'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'Web, iOS, Android',
                'url' => $canonicalUrl,
                'image' => $ogBannerUrl,
                'description' => 'Privacy-first digital subscription tracker across 160+ currencies with AI receipt and PDF scanning, price-hike alerts, renewal forecasting, and an installable mobile PWA — without linking a bank account.',
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
                'featureList' => [
                    'Track recurring subscriptions with zero bank logins',
                    'Normalize spending across 160+ currencies automatically',
                    'AI receipt screenshot and PDF invoice auto-fill',
                    'Stealth price-hike and free-trial expiration alerts',
                    '12-month renewal spike forecast and CSV/PDF exports',
                    'Installable mobile PWA for iOS and Android',
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Can I track my subscriptions without linking a bank account?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes. SubShield is built with zero bank logins and zero card scraping. You add subscriptions manually, pick from popular services, or upload a billing receipt or PDF invoice to pre-fill details in seconds.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Are my uploaded receipt screenshots or PDF invoices stored?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'No. Uploaded receipt images and PDF invoices are analyzed transiently to extract the service name, amount, billing cycle, and renewal date, then immediately discarded. Nothing is added to your account until you review and confirm.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Does SubShield support multiple currencies?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes. You can record each subscription in its original billing currency across 160+ world currencies (such as USD, EUR, GBP, AUD, SGD, and MYR) and automatically see unified monthly and annual totals in your preferred display currency.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Can I install SubShield as a mobile app on iPhone or Android?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes. SubShield is an installable Progressive Web App (PWA) with a dedicated mobile interface, 5-tab bottom navigation, and dark/light themes that you can add directly to your iOS or Android home screen from Safari or Chrome.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Can I try SubShield for free before creating an account?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes. Launch the instant 10-minute Demo Sandbox with pre-loaded sample subscriptions, expenditure forecasts, and AI tools—no sign-up or email required. Temporary demo edits clear automatically when you exit.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" class="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <x-pwa-head />
    <title>SubShield — Privacy-First Subscription Tracker &amp; Renewal Alerts</title>
    <meta name="robots" content="index, follow">
    <meta name="description" content="Track recurring subscriptions across 160+ currencies, scan receipts and PDFs, and catch silent price hikes and trial renewals — with zero bank logins required.">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SubShield">
    <meta property="og:title" content="SubShield — Track Subscriptions Without Linking Your Bank">
    <meta property="og:description" content="Track 160+ currencies, scan receipts and PDFs with AI, and catch expiring trials and price hikes before billing — free with zero bank logins.">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogBannerUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="SubShield privacy-first multi-currency subscription tracker dashboard preview">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="SubShield — Track Subscriptions Without Linking Your Bank">
    <meta name="twitter:description" content="Track recurring bills across 160+ currencies, scan receipts and PDFs, and catch silent price hikes — zero bank logins required.">
    <meta name="twitter:image" content="{{ $ogBannerUrl }}">
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <link rel="preconnect" href="https://t2.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://t2.gstatic.com">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="preload" href="/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/vendor/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3">
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            try {
                var p = JSON.parse(localStorage.getItem('subshield_a11y_prefs') || '{}');
                var r = document.documentElement.classList;
                if (p.fontScale === 1) r.add('ss-font-lg');
                if (p.fontScale === 2) r.add('ss-font-xl');
                if (p.highContrast) r.add('ss-high-contrast');
                if (p.dyslexia) r.add('ss-dyslexia');
                if (p.highlightLinks) r.add('ss-highlight-links');
                if (p.grayscale) r.add('ss-grayscale');
                if (p.reduceMotion) r.add('ss-reduce-motion');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes ssMarquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        .ss-marquee-track {
            display: flex;
            gap: 2.5rem;
            width: max-content;
            animation: ssMarquee 32s linear infinite;
        }
        .ss-marquee-track:hover {
            animation-play-state: paused;
        }
    </style>
</head>
<body x-data="splashShell" @keydown.escape.window="handleEscape" class="bg-[#0b0f19] text-slate-100 antialiased selection:bg-indigo-500/40 selection:text-white">

{{-- Keyboard Accessibility Skip Link --}}
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-amber-300 focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-slate-950 focus:shadow-lg">
    Skip to main content
</a>

{{-- ── Sticky Glass Navbar ────────────────────────────────────────────── --}}
<header class="fixed inset-x-0 top-0 z-40 border-b border-slate-700/70 bg-[#0b0f19]/95 backdrop-blur-xl">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
        <a href="{{ route('splash') }}" class="flex items-center gap-2.5 text-lg font-bold tracking-tight text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 rounded-lg">
            <img src="/favicon.svg?v=2" width="32" height="32" alt="SubShield">
            <span>SubShield</span>
        </a>

        <nav class="hidden items-center gap-7 text-sm font-semibold text-slate-200 lg:flex" aria-label="Primary navigation">
            <a href="#intelligence" class="rounded-lg px-1.5 py-1 transition hover:text-white focus-visible:outline-2 focus-visible:outline-amber-300">Features &amp; AI</a>
            <a href="#how-it-works" class="rounded-lg px-1.5 py-1 transition hover:text-white focus-visible:outline-2 focus-visible:outline-amber-300">Fast Onboarding</a>
            <a href="#security" class="rounded-lg px-1.5 py-1 transition hover:text-white focus-visible:outline-2 focus-visible:outline-amber-300">Privacy</a>
            <a href="{{ route('demo.show') }}" class="rounded-lg px-1.5 py-1 transition hover:text-white focus-visible:outline-2 focus-visible:outline-amber-300">Try Demo</a>
        </nav>

        <div class="hidden items-center gap-2.5 lg:flex">
            <a href="{{ route('demo.show') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-600/80 bg-white/8 px-3.5 py-2 text-xs font-semibold text-white transition hover:border-indigo-400/70 hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-amber-300">
                <i class="bi bi-play-circle text-indigo-300"></i><span>Demo Sandbox</span>
            </a>
            <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-100 transition hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-amber-300">
                Sign In
            </a>
            <a href="{{ route('register') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-500/40 transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-amber-300">
                Get Started Free
            </a>
        </div>

        <div class="flex items-center gap-2 lg:hidden">
            <button id="splashInstallBtn" type="button"
                    class="hidden cursor-pointer items-center gap-1.5 rounded-xl border border-indigo-400/50 bg-indigo-500/25 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-500/35">
                <i class="bi bi-download"></i><span>Install App</span>
            </button>
            <button type="button" @click="toggleNav" :aria-expanded="navOpen" aria-controls="splashMobileNav" aria-label="Toggle navigation"
                    class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl border border-slate-600/80 bg-white/8 text-white">
                <i class="bi bi-list text-lg"></i>
            </button>
        </div>
    </div>

    {{-- Mobile Dropdown Nav --}}
    <div id="splashMobileNav" x-show="navOpen" x-cloak class="border-t border-slate-700/80 bg-[#0d1322] px-4 py-4 lg:hidden">
        <div class="flex flex-col gap-2 text-sm font-semibold text-slate-100">
            <a href="#intelligence" @click="closeNav" class="rounded-lg px-3 py-2 hover:bg-white/10">Features &amp; AI</a>
            <a href="#how-it-works" @click="closeNav" class="rounded-lg px-3 py-2 hover:bg-white/10">Fast Onboarding</a>
            <a href="#security" @click="closeNav" class="rounded-lg px-3 py-2 hover:bg-white/10">Privacy</a>
            <a href="{{ route('demo.show') }}" class="rounded-lg px-3 py-2 hover:bg-white/10">Try Demo</a>
            <div class="mt-2 flex flex-wrap items-center justify-center gap-2.5 border-t border-slate-700/80 pt-3">
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/10">Sign In</a>
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-500">Get Started Free</a>
            </div>
        </div>
    </div>
</header>

<main id="main-content">
    <x-landing.hero :initial-currency="$initialCurrency ?? 'USD'" />
    <x-landing.intelligence-showcase />
    <x-landing.features />
    <x-landing.faq />
</main>

<x-landing.footer />

{{-- ── Mobile PWA Install Guide Modal (Semantic <dialog> + CSP-Safe Alpine) ── --}}
<dialog id="pwaInstallGuideModal" x-show="installGuideOpen" x-cloak open aria-modal="true" aria-labelledby="pwaInstallGuideLabel"
        class="fixed inset-0 z-50 m-0 flex h-dvh max-h-none w-screen max-w-none items-center justify-center border-0 bg-transparent p-4">
    <button type="button" @click="closeInstallGuide" data-modal-backdrop aria-label="Close install guide"
            class="fixed inset-0 h-full w-full cursor-default border-0 bg-slate-950/80 backdrop-blur-xs"></button>
    <div class="relative z-10 w-full max-w-sm rounded-2xl border border-slate-600 bg-[#111827] p-5 text-white shadow-2xl">
        <div class="mb-3 flex items-center justify-between">
            <h2 id="pwaInstallGuideLabel" class="flex items-center gap-2 text-sm font-bold">
                <i class="bi bi-phone text-indigo-300"></i><span>Install SubShield App</span>
            </h2>
            <button type="button" @click="closeInstallGuide" aria-label="Close" class="cursor-pointer rounded-lg p-1 text-slate-300 hover:bg-white/10">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>
        <div id="pwaInstallGuideBody" class="mb-4 text-sm text-slate-200">
            <div x-show="isIosGuide">
                <p class="mb-2">To install SubShield on your iPhone/iPad:</p>
                <ol class="list-decimal space-y-1.5 pl-5">
                    <li>Tap the <strong class="text-white">Share</strong> button <i class="bi bi-box-arrow-up"></i> in Safari's toolbar.</li>
                    <li>Scroll down and tap <strong class="text-white">Add to Home Screen</strong>.</li>
                </ol>
            </div>
            <div x-show="isOtherGuide">
                <p class="mb-2">To install SubShield as an app:</p>
                <ol class="list-decimal space-y-1.5 pl-5">
                    <li>Open your browser menu (<strong class="text-white">⋮</strong>).</li>
                    <li>Tap <strong class="text-white">Install app</strong> or <strong class="text-white">Add to Home screen</strong>.</li>
                </ol>
            </div>
        </div>
        <div class="flex justify-center">
            <button type="button" @click="closeInstallGuide" class="ss-btn ss-btn-primary px-6 py-2 text-xs">Got it</button>
        </div>
    </div>
</dialog>

<script nonce="{{ Vite::cspNonce() }}">
    (function () {
        var currencies = ['USD', 'EUR', 'GBP', 'AUD'];
        var currentCurr = @json($initialCurrency ?? 'USD');
        if (currencies.indexOf(currentCurr) === -1) currentCurr = 'USD';

        var storedA11y = {};
        try { storedA11y = JSON.parse(localStorage.getItem('subshield_a11y_prefs') || '{}'); } catch (e) {}
        var autoCycleEnabled = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)
            && !storedA11y.reduceMotion;
        var hoverPaused = false;
        var cycleTimer = null;

        window.addEventListener('subshield:a11y-changed', function (event) {
            if (event.detail && event.detail.reduceMotion) {
                autoCycleEnabled = false;
                stopAutoCycle();
                syncAutoToggleUi();
            }
        });

        var autoToggleBtn = document.getElementById('currencyAutoToggle');
        var previewCard = document.getElementById('heroPreviewWindow');

        function syncAutoToggleUi() {
            if (!autoToggleBtn) return;
            autoToggleBtn.setAttribute('aria-pressed', autoCycleEnabled ? 'true' : 'false');
            autoToggleBtn.innerHTML = autoCycleEnabled
                ? '<i class="bi bi-pause-fill"></i><span>Auto FX</span>'
                : '<i class="bi bi-play-fill"></i><span>Auto FX</span>';
            autoToggleBtn.classList.toggle('border-emerald-400/50', autoCycleEnabled);
            autoToggleBtn.classList.toggle('bg-emerald-500/15', autoCycleEnabled);
            autoToggleBtn.classList.toggle('text-emerald-200', autoCycleEnabled);
            autoToggleBtn.classList.toggle('border-slate-600', !autoCycleEnabled);
            autoToggleBtn.classList.toggle('bg-slate-800/80', !autoCycleEnabled);
            autoToggleBtn.classList.toggle('text-slate-300', !autoCycleEnabled);
        }

        function applyPreviewCurrency(curr, instant) {
            currentCurr = curr;
            document.querySelectorAll('.currency-pill-btn').forEach(function (b) {
                var isActive = b.getAttribute('data-curr') === curr;
                b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                b.classList.toggle('active', isActive);
                b.classList.toggle('bg-indigo-600', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('border-indigo-300', isActive);
                b.classList.toggle('bg-slate-800/80', !isActive);
                b.classList.toggle('text-slate-200', !isActive);
                b.classList.toggle('border-slate-600/80', !isActive);
            });

            var monthly = document.getElementById('stat-monthly');
            var budget = document.getElementById('stat-budget');
            var creep = document.getElementById('stat-creep-impact');
            if (!monthly) return;

            var update = function () {
                if (curr === 'EUR') {
                    monthly.textContent = '€ 95.94';
                    if (budget) budget.textContent = '€ 108.33';
                    if (creep) creep.textContent = '+€ 27.80/yr';
                } else if (curr === 'GBP') {
                    monthly.textContent = '£ 82.23';
                    if (budget) budget.textContent = '£ 92.85';
                    if (creep) creep.textContent = '+£ 23.85/yr';
                } else if (curr === 'AUD') {
                    monthly.textContent = 'A$ 158.34';
                    if (budget) budget.textContent = 'A$ 178.80';
                    if (creep) creep.textContent = '+A$ 45.90/yr';
                } else {
                    monthly.textContent = '$ 103.49';
                    if (budget) budget.textContent = '$ 116.85';
                    if (creep) creep.textContent = '+$ 30.00/yr';
                }

                document.querySelectorAll('.sub-amount').forEach(function (row) {
                    var sym = curr === 'EUR' ? '€' : (curr === 'GBP' ? '£' : (curr === 'AUD' ? 'A$' : '$'));
                    var val = row.getAttribute('data-' + curr.toLowerCase()) || row.getAttribute('data-usd');
                    row.textContent = sym + ' ' + val;
                });
                monthly.style.opacity = '1';
            };

            if (instant) {
                update();
            } else {
                monthly.style.opacity = '0.35';
                setTimeout(update, 110);
            }
        }

        function startAutoCycle() {
            stopAutoCycle();
            if (!autoCycleEnabled) return;
            cycleTimer = setInterval(function () {
                if (hoverPaused || document.hidden) return;
                var idx = currencies.indexOf(currentCurr);
                var next = currencies[(idx + 1) % currencies.length];
                applyPreviewCurrency(next, false);
            }, 3200);
        }

        function stopAutoCycle() {
            if (cycleTimer) {
                clearInterval(cycleTimer);
                cycleTimer = null;
            }
        }

        // Manual click selects that currency and pauses auto-cycling so user stays in control
        document.querySelectorAll('.currency-pill-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                autoCycleEnabled = false;
                stopAutoCycle();
                syncAutoToggleUi();
                applyPreviewCurrency(this.getAttribute('data-curr'), false);
            });
        });

        if (autoToggleBtn) {
            autoToggleBtn.addEventListener('click', function () {
                autoCycleEnabled = !autoCycleEnabled;
                syncAutoToggleUi();
                if (autoCycleEnabled) {
                    var idx = currencies.indexOf(currentCurr);
                    applyPreviewCurrency(currencies[(idx + 1) % currencies.length], false);
                    startAutoCycle();
                } else {
                    stopAutoCycle();
                }
            });
        }

        if (previewCard) {
            previewCard.addEventListener('mouseenter', function () { hoverPaused = true; });
            previewCard.addEventListener('mouseleave', function () { hoverPaused = false; });
            previewCard.addEventListener('focusin', function () { hoverPaused = true; });
            previewCard.addEventListener('focusout', function () { hoverPaused = false; });
        }

        if (!@json($hasServerCountry ?? false)) {
            try {
                var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
                if (tz === 'Europe/London') applyPreviewCurrency('GBP', true);
                else if (tz.indexOf('Europe/') === 0) applyPreviewCurrency('EUR', true);
                else if (tz.indexOf('Australia/') === 0) applyPreviewCurrency('AUD', true);
            } catch (e) {}
        }

        syncAutoToggleUi();
        startAutoCycle();
        window.addEventListener('pagehide', stopAutoCycle);
    })();

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/pwa-sw', { scope: '/' }).catch(function () {});
        });
    }

    (function () {
        var installBtn = document.getElementById('splashInstallBtn');
        var deferredPrompt = null;
        var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
        var isMobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent);

        if (installBtn && !isStandalone && (isIos || isMobile)) {
            installBtn.classList.remove('hidden');
            installBtn.classList.add('inline-flex');
        }

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;
            if (installBtn && !isStandalone) {
                installBtn.classList.remove('hidden');
                installBtn.classList.add('inline-flex');
            }
        });

        if (installBtn) {
            installBtn.addEventListener('click', function () {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.finally(function () {
                        deferredPrompt = null;
                    });
                    return;
                }
                window.dispatchEvent(new CustomEvent('subshield:open-install-guide', {
                    detail: { mode: isIos ? 'ios' : 'other' }
                }));
            });
        }

        window.addEventListener('appinstalled', function () {
            if (installBtn) {
                installBtn.classList.add('hidden');
                installBtn.classList.remove('inline-flex');
            }
        });
    })();
</script>

<script type="speculationrules" nonce="{{ Vite::cspNonce() }}">
{
    "prefetch": [
        {
            "urls": ["/demo", "/login", "/register"],
            "eagerness": "moderate"
        }
    ]
}
</script>

<x-accessibility-widget />
<x-ai-chat-bubble mode="concierge" />
</body>
</html>
