<!DOCTYPE html>
<html lang="en" data-bs-theme="dark" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Console Sign In — {{ config('branding.name', 'SubShield') }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="preload" href="/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/vendor/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-[#090d16] px-4 py-10 text-slate-100 antialiased">

<main class="w-full max-w-sm">
    <div class="rounded-2xl border border-slate-800 bg-[#0e1424] p-7 shadow-2xl shadow-black/50 sm:p-8">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl border border-rose-500/30 bg-rose-500/10 text-rose-300">
                <i class="bi bi-shield-lock-fill text-xl" aria-hidden="true"></i>
            </div>
            <h1 class="text-lg font-bold tracking-tight text-white">Admin Console</h1>
            <p class="mt-1 text-xs text-slate-400">Authorized personnel only</p>
        </div>

        @if(session('status'))
            <output class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs font-medium text-emerald-300">
                <i class="bi bi-check-circle-fill shrink-0" aria-hidden="true"></i>
                <span>{{ session('status') }}</span>
            </output>
        @endif

        @if($errors->any())
            <div role="alert" class="mb-4 flex items-start gap-2 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-300">
                <i class="bi bi-exclamation-triangle-fill mt-0.5 shrink-0" aria-hidden="true"></i>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="admin_email" class="mb-1.5 block text-xs font-semibold text-slate-300">Email Address</label>
                <div class="relative">
                    <i class="bi bi-envelope pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                    <input type="email" name="email" id="admin_email" value="{{ old('email') }}" required autocomplete="username"
                           placeholder="admin@example.com"
                           class="w-full rounded-xl border border-slate-700 bg-[#090d16] py-2.5 pr-3.5 pl-10 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="admin_password" class="mb-1.5 block text-xs font-semibold text-slate-300">Password</label>
                <div class="relative">
                    <i class="bi bi-lock pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                    <input type="password" name="password" id="admin_password" required autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-slate-700 bg-[#090d16] py-2.5 pr-3.5 pl-10 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none">
                </div>
            </div>

            <x-bot-protection action="admin-login" theme="dark" />

            <button type="submit" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2 focus:ring-offset-[#0e1424] focus:outline-none">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                <span>Sign In</span>
            </button>
        </form>
    </div>
</main>

</body>
</html>
