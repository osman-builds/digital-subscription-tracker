@php
    $canonicalBase = rtrim((string) config('app.url', 'https://mysubshield.me'), '/');
    $canonicalUrl = $canonicalBase.'/privacy';
    $ogBannerUrl = $canonicalBase.'/icons/og-banner.png';
@endphp
<!DOCTYPE html>
<html lang="en" class="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <x-pwa-head />
    <title>Privacy Policy — SubShield</title>
    <meta name="robots" content="index, follow">
    <meta name="description" content="Learn how SubShield protects your privacy: zero bank logins required, receipts are discarded after extraction, and you can export or permanently delete your account anytime.">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SubShield">
    <meta property="og:title" content="Privacy Policy — SubShield">
    <meta property="og:description" content="SubShield is a privacy-first subscription tracker with zero bank logins, non-stored receipt scans, and full account ownership.">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogBannerUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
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
<body class="bg-[#0b0f19] text-slate-100 antialiased selection:bg-indigo-500/40 selection:text-white">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-amber-300 focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-slate-950 focus:shadow-lg">
    Skip to main content
</a>

<header class="border-b border-slate-700/70 bg-[#0b0f19]/95 backdrop-blur-xl">
    <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
        <a href="{{ route('splash') }}" class="flex items-center gap-2.5 rounded-lg text-lg font-bold tracking-tight text-white">
            <img src="/favicon.svg?v=2" width="32" height="32" alt="SubShield">
            <span>SubShield</span>
        </a>
        <div class="flex items-center gap-2.5 text-xs font-semibold">
            <a href="{{ route('splash') }}" class="rounded-xl px-3 py-2 text-slate-200 transition hover:bg-white/10 hover:text-white">Home</a>
            <a href="{{ route('demo.show') }}" class="rounded-xl border border-slate-600/80 bg-white/8 px-3.5 py-2 text-white transition hover:border-indigo-400/70 hover:bg-white/15">Try Demo</a>
            <a href="{{ route('register') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-white transition hover:bg-indigo-500">Get Started Free</a>
        </div>
    </div>
</header>

<main id="main-content" class="mx-auto max-w-4xl px-4 py-14 sm:px-6 lg:px-8">
    <div class="mb-10">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/35 bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-200">
            <i class="bi bi-shield-check" aria-hidden="true"></i><span>Privacy-First by Design</span>
        </span>
        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">SubShield Privacy Policy</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-300">
            Last updated: {{ now()->format('F Y') }}. SubShield is designed so you can stay on top of recurring subscriptions without surrendering bank credentials or personal financial documents.
        </p>
    </div>

    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-700/70 bg-[#111827]/90 p-6">
            <h2 class="text-lg font-bold text-white">1. Zero Bank Logins &amp; Zero Card Numbers</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">
                SubShield never asks you to link a bank account, credit card, debit card, or third-party financial aggregator. You remain in complete control of which subscriptions you add, edit, or remove.
            </p>
        </section>

        <section class="rounded-2xl border border-slate-700/70 bg-[#111827]/90 p-6">
            <h2 class="text-lg font-bold text-white">2. Information You Choose to Store</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">
                When you create a personal account, we store only the information needed to provide the service: your name, email address, display preferences (such as currency, monthly budget cap, and theme), and the subscription entries you explicitly save (service name, price, currency, billing cycle, renewal date, and optional notes or cancellation link).
            </p>
        </section>

        <section class="rounded-2xl border border-slate-700/70 bg-[#111827]/90 p-6">
            <h2 class="text-lg font-bold text-white">3. Uploaded Receipts &amp; PDF Invoices Are Never Stored</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">
                When you use the optional AI Receipt &amp; PDF Scanner, your uploaded file is processed transiently to extract subscription fields (service name, price, billing cycle, and renewal date) and is immediately discarded. Original receipt images and PDF files are never saved to your account, and extracted details are only saved after you explicitly review and accept them.
            </p>
        </section>

        <section class="rounded-2xl border border-slate-700/70 bg-[#111827]/90 p-6">
            <h2 class="text-lg font-bold text-white">4. 10-Minute Temporary Demo Sandbox</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">
                Trying the interactive 10-minute demo requires no sign-up and no personal details. Any sample edits you make during a demo session stay isolated to your temporary browser session and are automatically cleared when the timer expires or you leave the demo.
            </p>
        </section>

        <section class="rounded-2xl border border-slate-700/70 bg-[#111827]/90 p-6">
            <h2 class="text-lg font-bold text-white">5. No Selling of Data, Export &amp; Permanent Deletion</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">
                We do not sell, rent, or trade your personal or subscription data to advertisers or third parties. At any time from your account settings, you can export your subscription records (CSV or PDF) or permanently delete your account and all associated records.
            </p>
        </section>
    </div>
</main>

<x-landing.footer />
<x-accessibility-widget />
</body>
</html>
