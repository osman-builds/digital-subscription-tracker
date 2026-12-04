<!DOCTYPE html>
<html lang="en" class="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <x-pwa-head />
    <title>SubShield — Digital Subscription Tracker &amp; Financial Intelligence</title>
    <meta name="description" content="A modern, privacy-first subscription tracker with multimodal AI receipt scanning, live foreign currency normalisation, proactive renewal countdowns, and inflation creep defense. Zero bank logins required.">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://t2.gstatic.com" crossorigin>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3Jxw4gZQcNoSCxCIFNJVCx7/D55/wXsrNIRANwdD" crossorigin="anonymous">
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
<body x-data="splashShell" class="bg-[#0b0f19] text-slate-100 antialiased selection:bg-indigo-500/30 selection:text-white">

{{-- ── Sticky Glass Navbar ────────────────────────────────────────────── --}}
<header class="fixed inset-x-0 top-0 z-40 border-b border-white/10 bg-[#0b0f19]/90 backdrop-blur-xl">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
        <a href="{{ route('splash') }}" class="flex items-center gap-2.5 text-lg font-bold tracking-tight text-white">
            <img src="/favicon.svg?v=2" width="32" height="32" alt="SubShield">
            <span>SubShield</span>
        </a>

        <nav class="hidden items-center gap-7 text-sm font-medium text-slate-300 lg:flex" aria-label="Primary navigation">
            <a href="#features" class="transition hover:text-white">Features</a>
            <a href="#intelligence" class="transition hover:text-white">AI Intelligence</a>
            <a href="#how-it-works" class="transition hover:text-white">Fast Onboarding</a>
            <a href="{{ route('demo.show') }}" class="transition hover:text-white">Try Demo</a>
        </nav>

        <div class="hidden items-center gap-2.5 lg:flex">
            <a href="{{ route('demo.show') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/10">
                <i class="bi bi-play-circle text-indigo-400"></i><span>Demo Sandbox</span>
            </a>
            <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:text-white">
                Sign In
            </a>
            <a href="{{ route('register') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-500/30 transition hover:bg-indigo-500">
                Get Started Free
            </a>
        </div>

        <div class="flex items-center gap-2 lg:hidden">
            <button id="splashInstallBtn" type="button"
                    class="hidden items-center gap-1.5 rounded-xl border border-indigo-400/40 bg-indigo-500/20 px-3 py-1.5 text-xs font-semibold text-indigo-100 transition hover:bg-indigo-500/30 cursor-pointer">
                <i class="bi bi-download"></i><span>Install App</span>
            </button>
            <button type="button" @click="toggleNav" aria-label="Toggle navigation"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-white/5 text-white cursor-pointer">
                <i class="bi bi-list text-lg"></i>
            </button>
        </div>
    </div>

    {{-- Mobile Dropdown Nav --}}
    <div x-show="navOpen" x-cloak class="border-t border-white/10 bg-[#0d1322] px-4 py-4 lg:hidden">
        <div class="flex flex-col gap-3 text-sm font-medium text-slate-200">
            <a href="#features" @click="closeNav" class="rounded-lg px-2 py-1.5 hover:bg-white/5">Features</a>
            <a href="#intelligence" @click="closeNav" class="rounded-lg px-2 py-1.5 hover:bg-white/5">AI Intelligence</a>
            <a href="#how-it-works" @click="closeNav" class="rounded-lg px-2 py-1.5 hover:bg-white/5">Fast Onboarding</a>
            <a href="{{ route('demo.show') }}" class="rounded-lg px-2 py-1.5 hover:bg-white/5">Try Demo</a>
            <div class="mt-2 grid grid-cols-2 gap-2 border-t border-white/10 pt-3">
                <a href="{{ route('login') }}" class="rounded-xl border border-white/15 py-2.5 text-center text-xs font-semibold text-white">Sign In</a>
                <a href="{{ route('register') }}" class="rounded-xl bg-indigo-600 py-2.5 text-center text-xs font-semibold text-white">Get Started Free</a>
            </div>
        </div>
    </div>
</header>

<main>
    <x-landing.hero :initial-currency="$initialCurrency ?? 'USD'" />
    <x-landing.intelligence-showcase />
    <x-landing.features />
</main>

<x-landing.footer />

{{-- ── Mobile PWA Install Guide Modal (CSP-Safe Alpine) ─────────────── --}}
<div id="pwaInstallGuideModal" x-show="installGuideOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="pwaInstallGuideLabel">
    <div @click="closeInstallGuide" class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs"></div>
    <div class="relative z-10 w-full max-w-sm rounded-2xl border border-white/15 bg-[#111827] p-5 text-white shadow-2xl">
        <div class="mb-3 flex items-center justify-between">
            <h6 id="pwaInstallGuideLabel" class="flex items-center gap-2 text-sm font-bold">
                <i class="bi bi-phone text-indigo-400"></i><span>Install SubShield App</span>
            </h6>
            <button type="button" @click="closeInstallGuide" aria-label="Close" class="rounded-lg p-1 text-slate-400 hover:bg-white/10 cursor-pointer">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>
        <div id="pwaInstallGuideBody" class="mb-4 text-sm text-slate-300">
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
        <button type="button" @click="closeInstallGuide" class="ss-btn ss-btn-primary w-full py-2 text-xs">Got it</button>
    </div>
</div>

<script nonce="{{ Vite::cspNonce() }}">
    function applyPreviewCurrency(curr, instant) {
        document.querySelectorAll('.currency-pill-btn').forEach(function (b) {
            var isActive = b.getAttribute('data-curr') === curr;
            b.classList.toggle('active', isActive);
            b.classList.toggle('bg-indigo-600', isActive);
            b.classList.toggle('text-white', isActive);
            b.classList.toggle('border-indigo-400', isActive);
            b.classList.toggle('bg-white/5', !isActive);
            b.classList.toggle('text-slate-300', !isActive);
            b.classList.toggle('border-white/10', !isActive);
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
            monthly.style.opacity = '0.4';
            setTimeout(update, 100);
        }
    }

    document.querySelectorAll('.currency-pill-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyPreviewCurrency(this.getAttribute('data-curr'), false);
        });
    });

    if (!@json($hasServerCountry ?? false)) {
        try {
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
            if (tz === 'Europe/London') {
                applyPreviewCurrency('GBP', true);
            } else if (tz.indexOf('Europe/') === 0) {
                applyPreviewCurrency('EUR', true);
            } else if (tz.indexOf('Australia/') === 0) {
                applyPreviewCurrency('AUD', true);
            }
        } catch (e) {}
    }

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

<x-ai-chat-bubble mode="concierge" />
</body>
</html>
