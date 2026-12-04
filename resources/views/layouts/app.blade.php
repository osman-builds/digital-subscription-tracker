<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="SubShield — Privacy-first digital subscription tracker with real-time multi-currency normalisation and proactive renewal alerts.">
    <x-pwa-head />
    <title>@yield('title', 'SubShield')</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://t2.gstatic.com" crossorigin>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3Jxw4gZQcNoSCxCIFNJVCx7/D55/wXsrNIRANwdD" crossorigin="anonymous">

    {{-- ▸ Anti-flash: apply stored theme BEFORE first paint ─────────── --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            var stored = localStorage.getItem('subshield_dark');
            var serverPref = {{ (auth()->check() && auth()->user()->getSettings()->dark_mode) ? 'true' : 'false' }};
            // localStorage wins; fall back to server preference
            var dark = stored !== null ? stored === '1' : serverPref;
            if (dark) document.documentElement.setAttribute('data-bs-theme', 'dark');
        })();
    </script>

    <style>
        /* ──────────────────────────────────────────────────────────────
           DESIGN TOKENS
        ────────────────────────────────────────────────────────────── */
        :root {
            --ss-body-bg:        #f0f2f5;
            --ss-card-bg:        #ffffff;
            --ss-card-header-bg: #ffffff;
            --ss-card-border:    rgba(0,0,0,.075);
            --ss-card-shadow:    0 2px 8px rgba(0,0,0,.06);
            --ss-table-head-bg:  #f8f9fa;
            --ss-muted:          #6c757d;
            --ss-border:         #dee2e6;
        }

        [data-bs-theme="dark"] {
            --ss-body-bg:        #0d1117;
            --ss-card-bg:        #161b22;
            --ss-card-header-bg: #161b22;
            --ss-card-border:    rgba(255,255,255,.07);
            --ss-card-shadow:    0 2px 12px rgba(0,0,0,.4);
            --ss-table-head-bg:  #1c2128;
            --ss-muted:          #8b949e;
            --ss-border:         #30363d;
        }

        /* WCAG AA High Contrast Overrides for Dark Mode */
        [data-bs-theme="dark"] .text-success { color: #34d399 !important; }
        [data-bs-theme="dark"] .text-danger { color: #f87171 !important; }
        [data-bs-theme="dark"] .text-warning { color: #fbbf24 !important; }
        [data-bs-theme="dark"] .btn-outline-primary {
            color: #818cf8 !important;
            border-color: #818cf8 !important;
        }
        [data-bs-theme="dark"] .btn-outline-primary:hover {
            background-color: #6366f1 !important;
            border-color: #6366f1 !important;
            color: #ffffff !important;
        }

        /* ──────────────────────────────────────────────────────────────
           BASE
        ────────────────────────────────────────────────────────────── */
        html, body {
            overflow-x: clip;
        }
        body {
            background-color: var(--ss-body-bg);
            transition: background-color .25s, color .25s;
        }
        .table-responsive {
            -webkit-overflow-scrolling: touch;
        }

        /* ──────────────────────────────────────────────────────────────
           CARDS — override Bootstrap + our hardcoded bg-white headers
        ────────────────────────────────────────────────────────────── */
        .card {
            background-color: var(--ss-card-bg) !important;
            border-color: var(--ss-card-border) !important;
        }
        /* Every card-header we wrote as "bg-white border-0" */
        .card-header,
        .card-header.bg-white,
        .card-footer,
        .card-footer.bg-white {
            background-color: var(--ss-card-header-bg) !important;
            border-color: var(--ss-card-border) !important;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: var(--ss-card-shadow);
        }

        /* ──────────────────────────────────────────────────────────────
           TABLES
        ────────────────────────────────────────────────────────────── */
        .table th {
            font-weight: 600;
            font-size: .85rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--ss-muted);
        }
        /* table-light thead in dark mode */
        [data-bs-theme="dark"] .table-light th,
        [data-bs-theme="dark"] .table-light td,
        [data-bs-theme="dark"] thead.table-light tr {
            background-color: var(--ss-table-head-bg) !important;
            color: var(--ss-muted) !important;
            border-color: var(--ss-border) !important;
        }
        /* table-hover rows */
        [data-bs-theme="dark"] .table-hover > tbody > tr:hover > * {
            background-color: rgba(255,255,255,.03);
        }

        /* ──────────────────────────────────────────────────────────────
           FORMS — inputs look washed out in dark mode without this
        ────────────────────────────────────────────────────────────── */
        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select {
            background-color: #0d1117;
            border-color: var(--ss-border);
            color: #e6edf3;
        }
        [data-bs-theme="dark"] .form-control:focus,
        [data-bs-theme="dark"] .form-select:focus {
            background-color: #161b22;
            border-color: #6366f1;
            box-shadow: 0 0 0 .2rem rgba(99,102,241,.25);
            color: #e6edf3;
        }
        [data-bs-theme="dark"] .form-control::placeholder { color: #6e7681; }
        [data-bs-theme="dark"] .input-group-text {
            background-color: #1c2128;
            border-color: var(--ss-border);
            color: #8b949e;
        }
        [data-bs-theme="dark"] .form-text { color: #8b949e; }

        /* ──────────────────────────────────────────────────────────────
           BORDERS & DIVIDERS
        ────────────────────────────────────────────────────────────── */
        [data-bs-theme="dark"] .border-bottom,
        [data-bs-theme="dark"] .border-top,
        [data-bs-theme="dark"] hr {
            border-color: var(--ss-border) !important;
        }

        /* ──────────────────────────────────────────────────────────────
           BADGES — bg-light text-dark won't show in dark mode
        ────────────────────────────────────────────────────────────── */
        [data-bs-theme="dark"] .badge.bg-light {
            background-color: #1c2128 !important;
            color: #8b949e !important;
            border-color: var(--ss-border) !important;
        }
        /* text-muted override */
        [data-bs-theme="dark"] .text-muted { color: var(--ss-muted) !important; }

        /* ──────────────────────────────────────────────────────────────
           SIDEBAR — always dark regardless of theme
        ────────────────────────────────────────────────────────────── */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            width: 250px;
            position: fixed;
            top: 0; left: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
        }
        .sidebar .brand {
            color: #fff;
            font-size: 1.2rem;
            font-weight: 700;
            padding: 1rem 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.65);
            padding: .6rem 1.5rem;
            border-radius: 0;
            transition: all .2s;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,.1);
        }
        .sidebar .nav-link i { width: 20px; }
        .sidebar-footer {
            margin-top: auto;
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255,255,255,.1);
        }
        .dark-toggle-btn {
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            color: rgba(255,255,255,.8);
            border-radius: 20px;
            padding: .3rem .9rem;
            font-size: .8rem;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: .4rem;
        }
        .dark-toggle-btn:hover { background: rgba(255,255,255,.2); color: #fff; }

        /* ──────────────────────────────────────────────────────────────
           LAYOUT
        ────────────────────────────────────────────────────────────── */
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            min-width: 0;
            width: 100%;
            overflow-x: clip;
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            .sidebar { width: 220px; }
            .main-content { margin-left: 220px; padding: 1.5rem; }
        }

        @media (max-width: 767.98px) {
            body {
                -webkit-tap-highlight-color: transparent;
                overscroll-behavior-y: contain;
            }
            .sidebar { position: relative; width: 100%; min-height: auto; }
            .main-content {
                margin-left: 0;
                padding: 0.9rem 0.875rem calc(6.25rem + env(safe-area-inset-bottom, 0px));
            }
            .form-control,
            .form-select {
                font-size: 16px;
            }
            .stat-card {
                border-radius: 14px;
            }
        }

        /* ──────────────────────────────────────────────────────────────
           MOBILE PWA APP SHELL — Glass Top Bar & Native Bottom Tab Bar
        ────────────────────────────────────────────────────────────── */
        .mobile-topbar {
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: env(safe-area-inset-top, 0px);
            z-index: 1030;
        }
        .mobile-topbar-spacer {
            height: calc(56px + env(safe-area-inset-top, 0px));
        }
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 1035;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-top: 1px solid rgba(15, 23, 42, 0.09);
            padding: 0.35rem 0.25rem calc(0.4rem + env(safe-area-inset-bottom, 0px));
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            align-items: end;
            box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.08);
        }
        [data-bs-theme="dark"] .mobile-bottom-nav {
            background: rgba(13, 17, 23, 0.94);
            border-top-color: rgba(255, 255, 255, 0.08);
            box-shadow: 0 -8px 28px rgba(0, 0, 0, 0.45);
        }
        .mobile-tab-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 0.3rem 0.2rem;
            min-height: 46px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.68rem;
            font-weight: 600;
            border-radius: 10px;
            transition: color 0.15s ease, transform 0.15s ease;
        }
        [data-bs-theme="dark"] .mobile-tab-item {
            color: #8b949e;
        }
        .mobile-tab-item i {
            font-size: 1.2rem;
            line-height: 1.1;
        }
        .mobile-tab-item.active {
            color: #6366f1;
        }
        [data-bs-theme="dark"] .mobile-tab-item.active {
            color: #818cf8;
        }
        .mobile-tab-item:active {
            transform: scale(0.94);
        }
        .mobile-tab-fab {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            box-shadow: 0 6px 18px rgba(99, 102, 241, 0.45);
            margin-bottom: 2px;
            transition: transform 0.15s ease;
        }
        .mobile-tab-fab:active {
            transform: scale(0.92);
        }
        .min-w-0 {
            min-width: 0 !important;
        }
        .mobile-sub-card {
            border-radius: 14px;
            border: 1px solid var(--ss-card-border);
            background-color: var(--ss-card-bg);
            overflow: hidden;
            max-width: 100%;
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .mobile-sub-card:active {
            transform: scale(0.99);
        }
        .pwa-offline-banner {
            background: linear-gradient(90deg, #b45309 0%, #d97706 100%);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.45rem 0.9rem;
            border-radius: 10px;
            margin-bottom: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }

        /* ──────────────────────────────────────────────────────────────
           SETTINGS PAGE — about card inner banner always dark
        ────────────────────────────────────────────────────────────── */
        .about-banner {
            background: linear-gradient(135deg,#1e293b 0%,#0f172a 100%) !important;
        }

        /* ──────────────────────────────────────────────────────────────
           PAGINATION
        ────────────────────────────────────────────────────────────── */
        [data-bs-theme="dark"] .page-link {
            background-color: var(--ss-card-bg);
            border-color: var(--ss-border);
            color: #8b949e;
        }
        [data-bs-theme="dark"] .page-item.active .page-link {
            background-color: #6366f1;
            border-color: #6366f1;
            color: #fff;
        }
    </style>
    @stack('styles')
</head>
<body>

<div class="d-flex">
    {{-- ── Desktop Sidebar (always dark-themed) ─────────────────────── --}}
    <nav class="sidebar d-none d-md-flex flex-column" aria-label="Sidebar navigation">
        <div class="brand d-flex align-items-center gap-2">
            <img src="/favicon.svg?v=2" width="26" height="26" alt="SubShield">
            <span>SubShield</span>
        </div>
        <ul class="nav flex-column mt-3 flex-grow-1">
            <li class="nav-item">
                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('subscriptions.index') }}"
                   class="nav-link {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
                    <i class="bi bi-list-ul me-2"></i>Subscriptions
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('expenditure.index') }}"
                   class="nav-link {{ request()->routeIs('expenditure.*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line me-2"></i>Expenditure
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('categories.index') }}"
                   class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <i class="bi bi-tags me-2"></i>Categories
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('settings.index') }}"
                   class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear me-2"></i>Settings
                </a>
            </li>
            <li class="nav-item mt-3 px-3">
                <a href="{{ route('subscriptions.create') }}" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-plus-lg me-1"></i>Add Subscription
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <button id="desktopInstallBtn" class="dark-toggle-btn w-100 justify-content-center mb-2 d-none" type="button">
                <i class="bi bi-download"></i>
                <span>Install App</span>
            </button>
            <button id="sidebarDarkToggle" class="dark-toggle-btn w-100 justify-content-center mb-2" type="button">
                <i class="bi bi-moon-stars-fill" id="darkIcon"></i>
                <span id="darkLabel">Dark mode</span>
            </button>
            <div class="text-white-50 small mb-2">
                <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>{{ auth()->user()->isSandbox() ? 'Exit Demo' : 'Logout' }}
                </button>
            </form>
        </div>
    </nav>

    {{-- ── Mobile top bar (Frosted Glass PWA Header) ────────────────── --}}
    <nav class="navbar navbar-dark mobile-topbar d-md-none w-100 position-fixed top-0" aria-label="Mobile navigation">
        <div class="container-fluid px-3">
            <a href="{{ route('dashboard') }}" class="navbar-brand fw-bold d-flex align-items-center gap-2 py-1 me-auto">
                <img src="/favicon.svg?v=2" width="24" height="24" alt="SubShield">
                <span>SubShield</span>
            </a>
            <div class="d-flex gap-2 align-items-center">
                <button id="mobileInstallBtn" class="btn btn-sm btn-primary px-2 py-1 d-none" type="button" title="Install SubShield App">
                    <i class="bi bi-download me-1"></i><span style="font-size: 0.75rem;">Install</span>
                </button>
                <button id="mobileDarkToggle" class="btn btn-sm btn-outline-light d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" type="button" title="Toggle dark/light mode" aria-label="Toggle dark/light mode">
                    <i class="bi bi-moon-stars-fill" id="mobileDarkIcon"></i>
                </button>
                <button class="btn btn-sm btn-outline-light d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-label="Open menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
            </div>
        </div>
    </nav>

    <div class="offcanvas offcanvas-start bg-dark text-white" id="mobileNav" style="max-width: 82vw;">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <div class="d-flex align-items-center gap-2">
                <img src="/favicon.svg?v=2" width="24" height="24" alt="SubShield">
                <h5 class="offcanvas-title fw-bold mb-0">SubShield</h5>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <ul class="nav flex-column flex-grow-1 py-2">
                <li class="nav-item"><a href="{{ route('dashboard') }}"          class="nav-link {{ request()->routeIs('dashboard') ? 'text-white fw-semibold bg-white bg-opacity-10' : 'text-white-50' }} px-4 py-3"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                <li class="nav-item"><a href="{{ route('subscriptions.index') }}" class="nav-link {{ request()->routeIs('subscriptions.*') ? 'text-white fw-semibold bg-white bg-opacity-10' : 'text-white-50' }} px-4 py-3"><i class="bi bi-collection me-2"></i>Subscriptions</a></li>
                <li class="nav-item"><a href="{{ route('expenditure.index') }}"   class="nav-link {{ request()->routeIs('expenditure.*') ? 'text-white fw-semibold bg-white bg-opacity-10' : 'text-white-50' }} px-4 py-3"><i class="bi bi-bar-chart-line me-2"></i>Expenditure</a></li>
                <li class="nav-item"><a href="{{ route('categories.index') }}"    class="nav-link {{ request()->routeIs('categories.*') ? 'text-white fw-semibold bg-white bg-opacity-10' : 'text-white-50' }} px-4 py-3"><i class="bi bi-tags me-2"></i>Categories</a></li>
                <li class="nav-item"><a href="{{ route('settings.index') }}"      class="nav-link {{ request()->routeIs('settings.*') ? 'text-white fw-semibold bg-white bg-opacity-10' : 'text-white-50' }} px-4 py-3"><i class="bi bi-gear me-2"></i>Settings</a></li>
                <li class="nav-item p-3">
                    <a href="{{ route('subscriptions.create') }}" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-plus-lg me-1"></i>Add Subscription
                    </a>
                </li>
            </ul>
            <div class="p-3 border-top border-secondary border-opacity-25">
                <div class="text-white-50 small mb-2"><i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100 py-2">
                        <i class="bi bi-box-arrow-right me-1"></i>{{ auth()->user()->isSandbox() ? 'Exit Demo' : 'Logout' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Main content ──────────────────────────────────────────────── --}}
    <main class="main-content flex-grow-1">
        <div class="d-md-none mobile-topbar-spacer"></div>

        <output id="pwaOfflineBanner" class="pwa-offline-banner d-none" aria-live="polite">
            <i class="bi bi-wifi-off"></i>
            <span>You're offline — changes require an internet connection.</span>
        </output>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

{{-- ── PWA Install Guide Modal (iOS Safari / Manual Fallback) ─────── --}}
<div class="modal fade" id="appInstallGuideModal" tabindex="-1" aria-labelledby="appInstallGuideLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="appInstallGuideLabel">
                    <i class="bi bi-phone text-primary me-2"></i>Install SubShield App
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" id="appInstallGuideBody"></div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-primary btn-sm w-100" data-bs-dismiss="modal">Got it</button>
            </div>
        </div>
    </div>
</div>

{{-- ── Native Mobile Bottom Tab Bar (Thumb-Zone PWA Navigation) ────── --}}
<nav class="mobile-bottom-nav d-md-none" aria-label="Bottom app navigation">
    <a href="{{ route('dashboard') }}" class="mobile-tab-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>
        <span>Home</span>
    </a>
    <a href="{{ route('subscriptions.index') }}" class="mobile-tab-item {{ request()->routeIs('subscriptions.index', 'subscriptions.show', 'subscriptions.edit') ? 'active' : '' }}">
        <i class="bi bi-collection"></i>
        <span>Subs</span>
    </a>
    <a href="{{ route('subscriptions.create') }}" class="mobile-tab-item" aria-label="Add Subscription">
        <span class="mobile-tab-fab"><i class="bi bi-plus-lg"></i></span>
    </a>
    <a href="{{ route('expenditure.index') }}" class="mobile-tab-item {{ request()->routeIs('expenditure.*') ? 'active' : '' }}">
        <i class="bi bi-bar-chart-line"></i>
        <span>Spend</span>
    </a>
    <a href="{{ route('settings.index') }}" class="mobile-tab-item {{ request()->routeIs('settings.*') ? 'active' : '' }}">
        <i class="bi bi-gear"></i>
        <span>Settings</span>
    </a>
</nav>

<script nonce="{{ Vite::cspNonce() }}" src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script nonce="{{ Vite::cspNonce() }}">
/* ── Dark-mode controller ────────────────────────────────────────────────── */
(function () {
    var CSRF = '{{ csrf_token() }}';
    var ENDPOINT = '{{ route("settings.dark_mode") }}';

    function isDark() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark';
    }

    function applyTheme(dark) {
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        localStorage.setItem('subshield_dark', dark ? '1' : '0');

        // Update all toggle UI elements
        ['darkIcon', 'mobileDarkIcon'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.className = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
        });
        var lbl = document.getElementById('darkLabel');
        if (lbl) lbl.textContent = dark ? 'Light mode' : 'Dark mode';

        // Also sync the Settings page toggle if it exists on same page
        var settingsToggle = document.getElementById('darkModeToggle');
        if (settingsToggle) settingsToggle.checked = dark;
        var settingsLabel = document.getElementById('darkModeLabel');
        if (settingsLabel) settingsLabel.textContent = (dark ? 'Dark' : 'Light') + ' mode';
    }

    function persistToServer(dark) {
        fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ dark_mode: dark })
        }).catch(function () {}); // silent fail — localStorage already updated
    }

    // Initialise UI to match current theme on load
    applyTheme(isDark());

    // Wire up toggles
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

    // Settings page inline toggle (also calls applyTheme so sidebar updates)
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
                img.nextElementSibling.classList.remove('d-none');
                img.nextElementSibling.classList.add('d-flex');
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

    // ── PWA Service Worker, Install Prompt & Offline Indicator ──────────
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
        mobileInstallBtn.classList.remove('d-none');
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredInstallPrompt = event;
        if (!isStandaloneApp) {
            installButtons.forEach(function (btn) { btn.classList.remove('d-none'); });
        }
    });

    installButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (deferredInstallPrompt) {
                deferredInstallPrompt.prompt();
                deferredInstallPrompt.userChoice.finally(function () {
                    deferredInstallPrompt = null;
                    installButtons.forEach(function (b) { b.classList.add('d-none'); });
                });
                return;
            }
            var modalEl = document.getElementById('appInstallGuideModal');
            var bodyEl = document.getElementById('appInstallGuideBody');
            if (modalEl && bodyEl && window.bootstrap) {
                bodyEl.innerHTML = isIosDevice
                    ? '<p class="mb-2">To install SubShield on your iPhone/iPad:</p><ol class="ps-3 mb-0"><li>Tap the <strong>Share</strong> button <i class="bi bi-box-arrow-up"></i> in Safari\'s toolbar.</li><li class="mt-1">Scroll down and tap <strong>Add to Home Screen</strong>.</li></ol>'
                    : '<p class="mb-2">To install SubShield as a standalone app:</p><ol class="ps-3 mb-0"><li>Tap your browser menu (<strong>⋮</strong>).</li><li class="mt-1">Tap <strong>Install app</strong> or <strong>Add to Home screen</strong>.</li></ol>';
                new bootstrap.Modal(modalEl).show();
            }
        });
    });

    window.addEventListener('appinstalled', function () {
        installButtons.forEach(function (b) { b.classList.add('d-none'); });
    });

    var offlineBanner = document.getElementById('pwaOfflineBanner');
    function syncOfflineBanner() {
        if (!offlineBanner) return;
        offlineBanner.classList.toggle('d-none', navigator.onLine);
    }
    window.addEventListener('online', syncOfflineBanner);
    window.addEventListener('offline', syncOfflineBanner);
    syncOfflineBanner();
})();
</script>
@stack('scripts')
<x-ai-chat-bubble mode="copilot" />
</body>
</html>
