@php
    $canonicalBase = rtrim((string) config('app.url', 'https://mysubshield.me'), '/');
    $ogBannerUrl = $canonicalBase.'/icons/og-banner.png';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="@yield('robots', 'noindex, follow')">
    <meta name="description" content="@yield('description', 'SubShield — Privacy-first digital subscription tracker across 160+ currencies.')">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SubShield">
    <meta property="og:title" content="@yield('title', 'SubShield')">
    <meta property="og:description" content="@yield('description', 'SubShield — Privacy-first digital subscription tracker across 160+ currencies.')">
    <meta property="og:image" content="{{ $ogBannerUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <x-pwa-head />
    <title>@yield('title', 'SubShield')</title>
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
</head>
<body class="flex min-h-dvh items-center justify-center bg-gradient-to-br from-slate-900 via-[#0f172a] to-[#0b0f19] px-4 py-8 text-slate-900 antialiased">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
    Skip to main content
</a>
<main id="main-content" class="w-full max-w-md">
    <div class="ss-auth-card rounded-2xl border border-white/10 bg-white p-6 shadow-2xl shadow-black/40 sm:p-8">
        <div class="mb-6 text-center">
            <img src="/favicon.svg?v=2" width="54" height="54" alt="SubShield" class="mx-auto mb-3">
            <h1 class="text-xl font-bold tracking-tight text-slate-900">@yield('heading', 'SubShield')</h1>
            <p class="mt-1 text-xs text-slate-500">@yield('subheading')</p>
        </div>

        @if(session('status') && session('status') !== 'verification-link-sent')
            <output class="mb-4 block rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs font-medium text-emerald-700">
                {{ session('status') }}
            </output>
        @endif

        @if($errors->any())
            <div role="alert" class="mb-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </div>
</main>
<x-accessibility-widget />
</body>
</html>
