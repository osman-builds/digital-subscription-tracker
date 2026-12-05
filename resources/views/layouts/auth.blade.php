<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="@yield('description', 'SubShield — Privacy-first digital subscription tracker.')">
    <x-pwa-head />
    <title>@yield('title', 'SubShield')</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="preload" href="/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/vendor/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-gradient-to-br from-slate-900 via-[#0f172a] to-[#0b0f19] px-4 py-8 text-slate-900 antialiased">
<main class="w-full max-w-md">
    <div class="rounded-2xl border border-white/10 bg-white p-6 shadow-2xl shadow-black/40 sm:p-8">
        <div class="mb-6 text-center">
            <img src="/favicon.svg?v=2" width="54" height="54" alt="SubShield" class="mx-auto mb-3">
            <h1 class="text-xl font-bold tracking-tight text-slate-900">@yield('heading', 'SubShield')</h1>
            <p class="mt-1 text-xs text-slate-500">@yield('subheading')</p>
        </div>

        @if(session('status'))
            <div class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs font-medium text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </div>
</main>
</body>
</html>
