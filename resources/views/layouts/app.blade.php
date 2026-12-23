<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="description" content="SubShield — Privacy-first digital subscription tracker with real-time multi-currency normalisation and proactive renewal alerts.">
    <x-pwa-head />
    <title>@yield('title', 'SubShield')</title>
    <link rel="preconnect" href="https://t2.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://t2.gstatic.com">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
    <link rel="preload" href="/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" as="font" type="font/woff2" crossorigin>

    {{-- ▸ Anti-flash: apply stored theme BEFORE first paint ─────────── --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            var stored = localStorage.getItem('subshield_dark');
            var serverPref = {{ (auth()->check() && auth()->user()->getSettings()->dark_mode) ? 'true' : 'false' }};
            var dark = stored !== null ? stored === '1' : serverPref;
            if (dark) {
                document.documentElement.setAttribute('data-bs-theme', 'dark');
                document.documentElement.classList.add('dark');
            }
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
    @stack('styles')
</head>
<body x-data="appShell" class="min-h-dvh bg-[#f6f5f1] text-zinc-900 antialiased dark:bg-surface-950 dark:text-zinc-100">

{{-- Keyboard Accessibility Skip Link --}}
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
    Skip to main content
</a>

<div class="flex min-h-dvh">
    {{-- ── Desktop Sidebar ──────────────────────────────────────────── --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-surface-700/80 bg-surface-900 text-zinc-100 md:flex" aria-label="Sidebar navigation">
        <div class="flex items-center gap-2.5 border-b border-surface-700/80 px-5 py-4 text-lg font-bold tracking-tight text-white">
            <img src="/favicon.svg?v=3" width="28" height="28" alt="SubShield" class="shrink-0">
            <span>SubShield</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Primary sidebar links">
            <a href="{{ route('dashboard') }}" class="sidebar-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="bi bi-speedometer2 text-base"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('subscriptions.index') }}" class="sidebar-nav-link {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}" @if(request()->routeIs('subscriptions.*')) aria-current="page" @endif>
                <i class="bi bi-collection text-base"></i><span>Subscriptions</span>
            </a>
            <a href="{{ route('expenditure.index') }}" class="sidebar-nav-link {{ request()->routeIs('expenditure.*') ? 'active' : '' }}" @if(request()->routeIs('expenditure.*')) aria-current="page" @endif>
                <i class="bi bi-bar-chart-line text-base"></i><span>Expenditure</span>
            </a>
            <a href="{{ route('categories.index') }}" class="sidebar-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" @if(request()->routeIs('categories.*')) aria-current="page" @endif>
                <i class="bi bi-tags text-base"></i><span>Categories</span>
            </a>
            <a href="{{ route('settings.index') }}" class="sidebar-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif>
                <i class="bi bi-gear text-base"></i><span>Settings</span>
            </a>

            <div class="pt-3">
                <a href="{{ route('subscriptions.create') }}" class="ss-btn ss-btn-primary w-full py-2.5 text-xs">
                    <i class="bi bi-plus-lg"></i><span>Add Subscription</span>
                </a>
            </div>
        </nav>

        <div class="space-y-2 border-t border-surface-700/80 p-3.5">
            <button id="desktopInstallBtn" type="button" class="hidden w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-brand-500/40 bg-brand-600/15 px-3 py-2 text-xs font-semibold text-brand-300 transition hover:bg-brand-600/25">
                <i class="bi bi-download"></i><span>Install App</span>
            </button>
            <button id="sidebarDarkToggle" type="button" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-surface-700 bg-surface-850 px-3 py-2 text-xs font-semibold text-zinc-200 transition hover:bg-surface-800">
                <i class="bi bi-moon-stars-fill" id="darkIcon"></i>
                <span id="darkLabel">Dark mode</span>
            </button>
            <div class="flex items-center gap-1.5 truncate px-1 text-xs text-zinc-400">
                <i class="bi bi-person-circle shrink-0"></i>
                <span class="truncate">{{ auth()->user()->name }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-surface-700 px-3 py-2 text-xs font-semibold text-zinc-200 transition hover:bg-surface-850">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>{{ auth()->user()->isSandbox() ? 'Exit Demo' : 'Logout' }}</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- ── Mobile Frosted Top Bar (Native PWA — no redundant hamburger menu) ── --}}
    <header class="mobile-topbar fixed inset-x-0 top-0 z-30 border-b border-surface-700/80 md:hidden">
        <div class="mx-auto flex h-13 max-w-lg items-center justify-between gap-2 px-3.5">
            <a href="{{ route('dashboard') }}" class="flex min-h-10 min-w-0 items-center gap-2 text-base font-bold tracking-tight text-white">
                <img src="/favicon.svg?v=3" width="24" height="24" alt="SubShield" class="shrink-0">
                <span class="min-w-0 truncate">SubShield</span>
            </a>
            <div class="flex shrink-0 items-center gap-1.5">
                <button id="mobileInstallBtn" type="button" title="Install SubShield App"
                        class="hidden h-10 cursor-pointer items-center justify-center gap-1 rounded-xl bg-brand-600 px-2.5 text-xs font-semibold text-white shadow-xs hover:bg-brand-500">
                    <i class="bi bi-download" aria-hidden="true"></i><span class="sr-only min-[380px]:not-sr-only">Install</span>
                </button>
                <a href="{{ route('categories.index') }}" title="Categories" {{ request()->routeIs('categories.*') ? 'aria-current=page' : '' }}
                   class="flex h-10 w-10 items-center justify-center rounded-xl border transition {{ request()->routeIs('categories.*') ? 'border-brand-400/60 bg-brand-600/25 text-white' : 'border-surface-700 bg-surface-850 text-zinc-100 hover:bg-surface-800' }}">
                    <i class="bi bi-tags text-sm" aria-hidden="true"></i><span class="sr-only">Categories</span>
                </a>
                <button id="mobileDarkToggle" type="button" title="Toggle dark/light mode" aria-label="Toggle dark/light mode"
                        class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-surface-700 bg-surface-850 text-zinc-100 transition hover:bg-surface-800">
                    <i class="bi bi-moon-stars-fill text-sm" id="mobileDarkIcon"></i>
                </button>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" title="{{ auth()->user()->isSandbox() ? 'Exit Demo' : 'Logout' }}" aria-label="{{ auth()->user()->isSandbox() ? 'Exit Demo' : 'Logout' }}"
                            class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-surface-700 bg-surface-850 text-zinc-100 transition hover:bg-surface-800">
                        <i class="bi bi-box-arrow-right text-sm"></i>
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- ── Main Content Workspace ───────────────────────────────────── --}}
    <main id="main-content" class="min-w-0 flex-1 px-3.5 pt-3 pb-32 md:ml-60 md:px-7 md:pt-7 md:pb-24">
        <div class="mobile-topbar-spacer md:hidden"></div>

        <output id="pwaOfflineBanner" x-show="isOffline" x-cloak aria-live="polite"
                class="mb-3.5 flex items-center justify-center gap-2 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs">
            <i class="bi bi-wifi-off"></i>
            <span>You're offline — changes require an internet connection.</span>
        </output>

        @if(auth()->user()->isSandbox())
            @php
                $sandboxExpiresAt = (int) session(\App\Services\SandboxService::KEY_EXPIRES_AT, now()->addMinutes((int) config('demo.sandbox_ttl_minutes', 10))->timestamp);
                $sandboxRemaining = max(0, $sandboxExpiresAt - now()->timestamp);
                $sandboxInitialClock = sprintf('%02d:%02d', intdiv($sandboxRemaining, 60), $sandboxRemaining % 60);
            @endphp
            <div id="sandboxLiveBanner"
                 class="mb-3.5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-500/35 bg-amber-500/10 px-3 py-2 text-xs text-slate-800 sm:flex-nowrap sm:px-4 sm:py-2.5 dark:text-amber-100">
                <div class="flex min-w-0 flex-1 items-center gap-2">
                    <span id="sandboxCountdown"
                          data-expires-at="{{ $sandboxExpiresAt }}"
                          data-expired-url="{{ route('demo.show') }}"
                          aria-live="off"
                          class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-amber-500/40 bg-amber-500/20 px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums text-amber-800 dark:text-amber-200">
                        <i class="bi bi-clock-history text-[11px]"></i>
                        <span id="sandboxCountdownText">{{ $sandboxInitialClock }}</span>
                    </span>
                    <span class="min-w-0 leading-snug">
                        <strong class="font-semibold">Temporary Demo</strong>
                        <span class="hidden sm:inline">— Nothing is saved here; everything deletes when time ends or you leave.</span>
                        <span class="sm:hidden">· Deletes on exit, nothing saved</span>
                    </span>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <input type="hidden" name="register" value="1">
                        <button type="submit" class="ss-btn-sm ss-btn-primary px-2.5 py-1 text-[11px] whitespace-nowrap">
                            <span>Sign Up Free</span><i class="bi bi-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if(session('success'))
            <div x-data="dismissible" x-show="open" role="alert"
                 class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="bi bi-check-circle-fill shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="close" aria-label="Dismiss" class="shrink-0 text-emerald-600 hover:opacity-75 dark:text-emerald-300 cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="dismissible" x-show="open" role="alert"
                 class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-800 dark:text-rose-300">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="bi bi-exclamation-triangle-fill shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="close" aria-label="Dismiss" class="shrink-0 text-rose-600 hover:opacity-75 dark:text-rose-300 cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

{{-- ── PWA Install Guide Modal (Semantic <dialog> + CSP-Safe Alpine) ── --}}
<dialog id="appInstallGuideModal" x-show="installGuideOpen" x-cloak @keydown.escape.window="closeInstallGuide" open aria-modal="true" aria-labelledby="appInstallGuideLabel"
        class="fixed inset-0 z-50 m-0 flex h-dvh max-h-none w-screen max-w-none items-center justify-center border-0 bg-transparent p-4">
    <button type="button" @click="closeInstallGuide" data-modal-backdrop aria-label="Close install guide"
            class="fixed inset-0 h-full w-full cursor-default border-0 bg-black/75 backdrop-blur-xs"></button>
    <div class="relative z-10 w-full max-w-sm rounded-2xl border border-[#e2dfd5] bg-white p-5 shadow-2xl dark:border-surface-700 dark:bg-surface-850">
        <div class="mb-3 flex items-center justify-between">
            <h2 id="appInstallGuideLabel" class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
                <i class="bi bi-phone text-brand-600 dark:text-brand-400"></i><span>Install SubShield App</span>
            </h2>
            <button type="button" @click="closeInstallGuide" aria-label="Close" class="cursor-pointer rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-surface-800">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>
        <div id="appInstallGuideBody" class="mb-4 text-sm text-slate-600 dark:text-slate-300">
            <div x-show="isIosGuide">
                <p class="mb-2">To install SubShield on your iPhone/iPad:</p>
                <ol class="list-decimal space-y-1.5 pl-5">
                    <li>Tap the <strong class="text-slate-900 dark:text-white">Share</strong> button <i class="bi bi-box-arrow-up"></i> in Safari's toolbar.</li>
                    <li>Scroll down and tap <strong class="text-slate-900 dark:text-white">Add to Home Screen</strong>.</li>
                </ol>
            </div>
            <div x-show="isOtherGuide">
                <p class="mb-2">To install SubShield as a standalone app:</p>
                <ol class="list-decimal space-y-1.5 pl-5">
                    <li>Tap your browser menu (<strong class="text-slate-900 dark:text-white">⋮</strong>).</li>
                    <li>Tap <strong class="text-slate-900 dark:text-white">Install app</strong> or <strong class="text-slate-900 dark:text-white">Add to Home screen</strong>.</li>
                </ol>
            </div>
        </div>
        <button type="button" @click="closeInstallGuide" class="ss-btn ss-btn-primary w-full py-2 text-xs">Got it</button>
    </div>
</dialog>

{{-- ── Native Mobile Bottom Tab Bar (Centered & Evenly Proportioned) ── --}}
<nav class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-30 border-t border-[#e2dfd5] bg-white/95 shadow-[0_-4px_20px_rgba(0,0,0,0.06)] md:hidden dark:border-surface-700/80 dark:bg-surface-950/95 dark:shadow-[0_-6px_24px_rgba(0,0,0,0.5)]" aria-label="Bottom app navigation">
    <div class="mx-auto flex w-full max-w-sm items-center justify-evenly gap-1 px-2">
        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif class="flex min-h-[44px] w-16 flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-[10px] font-semibold transition active:scale-95 {{ request()->routeIs('dashboard') ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-500 dark:text-zinc-400' }}">
            <i class="bi bi-speedometer2 text-[17px] leading-none"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('subscriptions.index') }}" @if(request()->routeIs('subscriptions.index', 'subscriptions.show', 'subscriptions.edit')) aria-current="page" @endif class="flex min-h-[44px] w-16 flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-[10px] font-semibold transition active:scale-95 {{ request()->routeIs('subscriptions.index', 'subscriptions.show', 'subscriptions.edit') ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-500 dark:text-zinc-400' }}">
            <i class="bi bi-collection text-[17px] leading-none"></i>
            <span>Subs</span>
        </a>
        <a href="{{ route('subscriptions.create') }}" @if(request()->routeIs('subscriptions.create')) aria-current="page" @endif class="flex min-h-[44px] w-16 items-center justify-center" aria-label="Add Subscription">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-lg text-white shadow-sm shadow-black/30 transition hover:bg-brand-500 active:scale-90">
                <i class="bi bi-plus-lg"></i>
            </span>
        </a>
        <a href="{{ route('expenditure.index') }}" @if(request()->routeIs('expenditure.*')) aria-current="page" @endif class="flex min-h-[44px] w-16 flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-[10px] font-semibold transition active:scale-95 {{ request()->routeIs('expenditure.*') ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-500 dark:text-zinc-400' }}">
            <i class="bi bi-bar-chart-line text-[17px] leading-none"></i>
            <span>Spend</span>
        </a>
        <a href="{{ route('settings.index') }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif class="flex min-h-[44px] w-16 flex-col items-center justify-center gap-0.5 rounded-xl py-1 text-[10px] font-semibold transition active:scale-95 {{ request()->routeIs('settings.*') ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-500 dark:text-zinc-400' }}">
            <i class="bi bi-gear text-[17px] leading-none"></i>
            <span>Settings</span>
        </a>
    </div>
</nav>

<script nonce="{{ Vite::cspNonce() }}">
(function () {
    var CSRF = '{{ csrf_token() }}';
    var ENDPOINT = '{{ route("settings.dark_mode") }}';

    function isDark() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark';
    }

    function applyTheme(dark) {
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('subshield_dark', dark ? '1' : '0');

        ['darkIcon', 'mobileDarkIcon'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            var base = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            el.className = id === 'mobileDarkIcon' ? (base + ' text-sm') : base;
        });
        var lbl = document.getElementById('darkLabel');
        if (lbl) lbl.textContent = dark ? 'Light mode' : 'Dark mode';

        var settingsToggle = document.getElementById('darkModeToggle');
        if (settingsToggle) {
            settingsToggle.checked = dark;
            settingsToggle.setAttribute('aria-checked', dark ? 'true' : 'false');
        }
        var settingsLabel = document.getElementById('darkModeLabel');
        if (settingsLabel) settingsLabel.textContent = (dark ? 'Dark' : 'Light') + ' mode';
    }

    function persistToServer(dark) {
        fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ dark_mode: dark })
        }).catch(function () {});
    }

    applyTheme(isDark());

    ['sidebarDarkToggle', 'mobileDarkToggle'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (btn) {
            btn.addEventListener('click', function () {
                var next = !isDark();
                applyTheme(next);
                persistToServer(next);
            });
        }
    });

    var settingsToggle = document.getElementById('darkModeToggle');
    if (settingsToggle) {
        settingsToggle.addEventListener('change', function () {
            var next = this.checked;
            applyTheme(next);
            persistToServer(next);
        });
    }

    // Fallback handler for brand logo images that fail to load
    document.addEventListener('error', function (event) {
        var img = event.target;
        if (img && img.classList && img.classList.contains('brand-fallback-img')) {
            var fallbackSrc = img.getAttribute('data-fallback-src');
            if (fallbackSrc && img.getAttribute('data-fallback-tried') !== '1') {
                img.setAttribute('data-fallback-tried', '1');
                img.src = fallbackSrc;
                return;
            }
            img.style.display = 'none';
            if (img.nextElementSibling) {
                img.nextElementSibling.classList.remove('hidden');
                img.nextElementSibling.classList.add('flex');
            }
        }
    }, true);

    // CSP-safe delegated confirmation dialogs on forms
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.hasAttribute && form.hasAttribute('data-confirm')) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        }
    });

    // CSP-safe delegated auto-submit for filter dropdowns
    document.addEventListener('change', function (event) {
        var el = event.target;
        if (el && el.hasAttribute && el.hasAttribute('data-auto-submit') && el.form) {
            el.form.submit();
        }
    });

    // ── PWA Service Worker & Install Prompt ────────────────────────────
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/pwa-sw', { scope: '/' }).catch(function () {});
        });
    }

    var deferredInstallPrompt = null;
    var mobileInstallBtn = document.getElementById('mobileInstallBtn');
    var desktopInstallBtn = document.getElementById('desktopInstallBtn');
    var installButtons = [mobileInstallBtn, desktopInstallBtn].filter(Boolean);
    var isStandaloneApp = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    var isIosDevice = /iphone|ipad|ipod/i.test(navigator.userAgent);
    var isMobileDevice = /android|iphone|ipad|ipod/i.test(navigator.userAgent);

    if (mobileInstallBtn && !isStandaloneApp && (isIosDevice || isMobileDevice)) {
        mobileInstallBtn.classList.remove('hidden');
        mobileInstallBtn.classList.add('inline-flex');
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredInstallPrompt = event;
        if (!isStandaloneApp) {
            installButtons.forEach(function (btn) {
                btn.classList.remove('hidden');
                btn.classList.add('inline-flex');
            });
        }
    });

    installButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (deferredInstallPrompt) {
                deferredInstallPrompt.prompt();
                deferredInstallPrompt.userChoice.finally(function () {
                    deferredInstallPrompt = null;
                    installButtons.forEach(function (b) {
                        b.classList.add('hidden');
                        b.classList.remove('inline-flex');
                    });
                });
                return;
            }
            window.dispatchEvent(new CustomEvent('subshield:open-install-guide', {
                detail: { mode: isIosDevice ? 'ios' : 'other' }
            }));
        });
    });

    window.addEventListener('appinstalled', function () {
        installButtons.forEach(function (b) {
            b.classList.add('hidden');
            b.classList.remove('inline-flex');
        });
    });

    // ── Live 10-Minute Sandbox Countdown Timer ─────────────────────────
    var countdownBadge = document.getElementById('sandboxCountdown');
    var countdownText = document.getElementById('sandboxCountdownText');
    if (countdownBadge && countdownText) {
        var expiresAtMs = Number(countdownBadge.getAttribute('data-expires-at') || '0') * 1000;
        var expiredUrl = countdownBadge.getAttribute('data-expired-url') || '/demo';
        var countdownTimer = null;

        function tickSandboxCountdown() {
            var remainingSec = Math.max(0, Math.floor((expiresAtMs - Date.now()) / 1000));
            var mins = String(Math.floor(remainingSec / 60)).padStart(2, '0');
            var secs = String(remainingSec % 60).padStart(2, '0');
            countdownText.textContent = mins + ':' + secs;

            if (remainingSec <= 120) {
                countdownBadge.classList.add('border-rose-500/50', 'bg-rose-500/20', 'text-rose-700', 'dark:text-rose-200');
                countdownBadge.classList.remove('border-amber-500/40', 'bg-amber-500/20', 'text-amber-800', 'dark:text-amber-200');
            }

            if (remainingSec <= 0) {
                if (countdownTimer) clearInterval(countdownTimer);
                window.location.href = expiredUrl;
            }
        }

        if (expiresAtMs > 0) {
            tickSandboxCountdown();
            countdownTimer = setInterval(tickSandboxCountdown, 1000);
            window.addEventListener('pagehide', function () {
                if (countdownTimer) clearInterval(countdownTimer);
            });
        }
    }
})();
</script>
@stack('scripts')
<script type="speculationrules" nonce="{{ Vite::cspNonce() }}">
{
    "prefetch": [
        {
            "where": {
                "and": [
                    { "href_matches": "/*" },
                    { "not": { "href_matches": "/logout*" } },
                    { "not": { "href_matches": "/api/*" } },
                    { "not": { "href_matches": "/*/export*" } },
                    { "not": { "href_matches": "/*/renew*" } },
                    { "not": { "href_matches": "/*/apply-receipt*" } },
                    { "not": { "selector_matches": "[target=_blank], [data-no-prefetch]" } }
                ]
            },
            "eagerness": "moderate"
        }
    ]
}
</script>
<x-accessibility-widget :workspace="true" />
<x-ai-chat-bubble mode="copilot" />
</body>
</html>
