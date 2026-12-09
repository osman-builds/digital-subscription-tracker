<!DOCTYPE html>
<html lang="en" data-bs-theme="dark" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>@yield('title', 'Site Control Console — '.config('branding.name', 'SubShield'))</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="preload" href="/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/vendor/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3">
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            var stored = localStorage.getItem('subshield_dark');
            var dark = stored !== null ? stored === '1' : true;
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', dark);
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
</head>
<body class="min-h-dvh bg-slate-100 text-slate-900 antialiased dark:bg-[#090d16] dark:text-slate-100">

<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
    Skip to main content
</a>

<div class="flex min-h-dvh">
    {{-- Dedicated Admin Sidebar (Zero user subscription tracker menus) --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-slate-800 bg-[#0b101d] text-slate-100 md:flex" aria-label="Admin console navigation">
        <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
            <a href="{{ route('admin.index') }}#overview" data-admin-tab="overview" class="flex items-center gap-2.5 text-base font-bold tracking-tight text-white">
                <img src="/favicon.svg?v=2" width="26" height="26" alt="{{ config('branding.name') }}" class="shrink-0">
                <span>{{ config('branding.name') }}</span>
            </a>
            <span class="rounded-md border border-rose-400/40 bg-rose-500/20 px-1.5 py-0.5 text-[10px] font-bold tracking-wider text-rose-200 uppercase">Admin</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Admin sections">
            <a href="#overview" data-admin-tab="overview" class="sidebar-nav-link active">
                <i class="bi bi-grid-1x2 text-base"></i><span>Site Overview</span>
            </a>
            <a href="#system-controls" data-admin-tab="system-controls" class="sidebar-nav-link">
                <i class="bi bi-sliders text-base"></i><span>System Controls</span>
            </a>
            <a href="#security-bans" data-admin-tab="security-bans" class="sidebar-nav-link">
                <i class="bi bi-shield-x text-base"></i><span>Security Bans</span>
            </a>
            <a href="#users-directory" data-admin-tab="users-directory" class="sidebar-nav-link">
                <i class="bi bi-people text-base"></i><span>Users Directory</span>
            </a>
        </nav>

        <div class="space-y-2 border-t border-white/10 p-3.5">
            <button id="adminDarkToggle" type="button" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/8 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:bg-white/15">
                <i class="bi bi-sun-fill" id="adminDarkIcon"></i>
                <span id="adminDarkLabel">Light mode</span>
            </button>
            <div class="flex items-center gap-1.5 truncate px-1 text-xs text-slate-400">
                <i class="bi bi-shield-lock-fill shrink-0 text-indigo-400"></i>
                <span class="truncate">{{ auth()->user()->email }}</span>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-white/15 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:bg-white/10">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Admin Header + Interactive Section Tabs --}}
    <header class="mobile-topbar fixed inset-x-0 top-0 z-30 border-b border-white/10 md:hidden">
        <div class="mx-auto flex h-13 max-w-2xl items-center justify-between px-3.5">
            <a href="#overview" data-admin-tab="overview" class="flex items-center gap-2 text-sm font-bold text-white">
                <img src="/favicon.svg?v=2" width="22" height="22" alt="{{ config('branding.name') }}">
                <span>{{ config('branding.name') }} Console</span>
                <span class="rounded bg-rose-500/25 px-1.5 py-0.5 text-[10px] font-bold text-rose-200 uppercase">Admin</span>
            </a>
            <div class="flex items-center gap-1.5">
                <button id="adminMobileDarkToggle" type="button" aria-label="Toggle dark/light mode"
                        class="flex h-8.5 w-8.5 cursor-pointer items-center justify-center rounded-xl border border-white/15 bg-white/8 text-slate-100">
                    <i class="bi bi-sun-fill text-sm" id="adminMobileDarkIcon"></i>
                </button>
                <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                    @csrf
                    <button type="submit" aria-label="Sign Out"
                            class="flex h-8.5 w-8.5 cursor-pointer items-center justify-center rounded-xl border border-white/15 bg-white/8 text-slate-100">
                        <i class="bi bi-box-arrow-right text-sm"></i>
                    </button>
                </form>
            </div>
        </div>
        <nav class="flex gap-1 overflow-x-auto border-t border-white/10 px-3 py-1.5" aria-label="Mobile admin sections">
            <a href="#overview" data-admin-tab="overview" aria-current="page" class="admin-mobile-tab inline-flex min-h-[38px] shrink-0 items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">Overview</a>
            <a href="#system-controls" data-admin-tab="system-controls" class="admin-mobile-tab inline-flex min-h-[38px] shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-300">Controls</a>
            <a href="#security-bans" data-admin-tab="security-bans" class="admin-mobile-tab inline-flex min-h-[38px] shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-300">Bans</a>
            <a href="#users-directory" data-admin-tab="users-directory" class="admin-mobile-tab inline-flex min-h-[38px] shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-300">Users</a>
        </nav>
    </header>

    {{-- Main Admin Workspace --}}
    <main id="main-content" class="min-w-0 flex-1 px-3.5 pt-3 pb-24 md:ml-60 md:px-7 md:pt-7 md:pb-24">
        <div class="h-[calc(6.5rem+env(safe-area-inset-top,0px))] md:hidden" aria-hidden="true"></div>

        @if(session('success'))
            <div x-data="dismissible" x-show="open" role="alert"
                 class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                <div class="flex min-w-0 items-center gap-2">
                    <i class="bi bi-check-circle-fill shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="close" aria-label="Dismiss" class="shrink-0 cursor-pointer text-emerald-600 hover:opacity-75 dark:text-emerald-300">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="dismissible" x-show="open" role="alert"
                 class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-800 dark:text-rose-300">
                <div class="flex min-w-0 items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="close" aria-label="Dismiss" class="shrink-0 cursor-pointer text-rose-600 hover:opacity-75 dark:text-rose-300">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="mb-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-800 dark:text-rose-300">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script nonce="{{ Vite::cspNonce() }}">
(function () {
    function isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function syncAdminTheme(dark) {
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('subshield_dark', dark ? '1' : '0');

        ['adminDarkIcon', 'adminMobileDarkIcon'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            var base = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            el.className = id === 'adminMobileDarkIcon' ? (base + ' text-sm') : base;
        });
        var lbl = document.getElementById('adminDarkLabel');
        if (lbl) lbl.textContent = dark ? 'Light mode' : 'Dark mode';
    }

    syncAdminTheme(isDark());

    ['adminDarkToggle', 'adminMobileDarkToggle'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (btn) {
            btn.addEventListener('click', function () {
                syncAdminTheme(!isDark());
            });
        }
    });

    // ── Interactive Panel Switcher (Desktop Sidebar + Mobile Tabs + Quick-Jump Buttons) ──
    var validTabs = ['overview', 'system-controls', 'security-bans', 'users-directory'];

    function activateAdminTab(tabName, updateHash) {
        var target = validTabs.indexOf(tabName) !== -1 ? tabName : 'overview';
        var panels = document.querySelectorAll('[data-admin-panel]');
        panels.forEach(function (panel) {
            var name = panel.getAttribute('data-admin-panel');
            var visible = (target === 'overview') ? (name === 'overview') : (name === target);
            panel.classList.toggle('hidden', !visible);
        });

        document.querySelectorAll('aside [data-admin-tab]').forEach(function (link) {
            if (!link.classList.contains('sidebar-nav-link')) return;
            var active = link.getAttribute('data-admin-tab') === target;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        document.querySelectorAll('.admin-mobile-tab').forEach(function (link) {
            var active = link.getAttribute('data-admin-tab') === target;
            link.classList.toggle('bg-indigo-600', active);
            link.classList.toggle('text-white', active);
            link.classList.toggle('text-slate-300', !active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        if (updateHash && window.history && window.history.replaceState) {
            window.history.replaceState(null, '', '#' + target);
        }
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-admin-tab]');
        if (!trigger) return;
        var tab = trigger.getAttribute('data-admin-tab');
        if (validTabs.indexOf(tab) !== -1) {
            event.preventDefault();
            activateAdminTab(tab, true);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    var initialHash = (window.location.hash || '').replace('#', '');
    var searchInput = document.getElementById('admin_user_search');
    if (initialHash && validTabs.indexOf(initialHash) !== -1) {
        activateAdminTab(initialHash, false);
    } else if (searchInput && searchInput.value.trim() !== '') {
        activateAdminTab('users-directory', true);
    } else {
        activateAdminTab('overview', false);
    }

    // Toggle optional hours field only when admin explicitly switches policy to "temporary"
    var policySelect = document.getElementById('ban_policy');
    var hoursWrap = document.getElementById('ban_hours_wrap');
    var hoursInput = document.getElementById('ban_hours');
    function syncBanPolicy() {
        if (!policySelect || !hoursWrap) return;
        var isTemp = policySelect.value === 'temporary';
        hoursWrap.classList.toggle('hidden', !isTemp);
        if (hoursInput) {
            hoursInput.required = isTemp;
            if (!isTemp) hoursInput.value = '';
        }
    }
    if (policySelect) {
        policySelect.addEventListener('change', syncBanPolicy);
        syncBanPolicy();
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.hasAttribute && form.hasAttribute('data-confirm')) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        }
    });
})();
</script>
<x-accessibility-widget :workspace="false" :sidebar="true" />
</body>
</html>
