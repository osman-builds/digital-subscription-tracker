@php
    $canonicalBase = rtrim((string) config('app.url', 'https://mysubshield.me'), '/');
    $ogBannerUrl = $canonicalBase.'/icons/og-banner.png';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="@yield('robots', 'noindex, nofollow, noarchive, nosnippet')">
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
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
    <link rel="preload" href="/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" as="font" type="font/woff2" crossorigin>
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
<body class="flex min-h-dvh items-center justify-center bg-surface-950 px-4 py-8 text-zinc-900 antialiased">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
    Skip to main content
</a>
<main id="main-content" class="w-full max-w-md">
    <div class="ss-auth-card overflow-hidden rounded-2xl border border-surface-700 bg-white shadow-2xl shadow-black/60">
        <div class="h-[3px] w-full bg-gradient-to-r from-brand-600 via-brand-500 to-gold-400"></div>
        <div class="p-6 sm:p-8">
        <div class="mb-6 text-center">
            <img src="/favicon.svg?v=3" width="54" height="54" alt="SubShield" class="mx-auto mb-3">
            <h1 class="text-xl font-bold tracking-tight text-zinc-950">@yield('heading', 'SubShield')</h1>
            <p class="mt-1 text-xs text-zinc-500">@yield('subheading')</p>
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
    </div>
</main>
<x-accessibility-widget />
</body>
</html>
