@extends('layouts.app')
@section('title', 'Settings – SubShield')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Settings</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">Manage your preferences, security credentials, and account data</p>
    </div>
    <span class="ss-badge border border-emerald-500/30 bg-emerald-500/12 px-3 py-1.5 text-emerald-700 dark:text-emerald-300">
        <i class="bi bi-shield-check"></i>Protected by Cloudflare Edge
    </span>
</div>

@if(session('status'))
    <div x-data="dismissible" x-show="open" role="alert"
         class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-sky-500/30 bg-sky-500/10 px-4 py-3 text-sm font-medium text-sky-800 dark:text-sky-300">
        <div class="flex items-center gap-2"><i class="bi bi-info-circle-fill"></i><span>{{ session('status') }}</span></div>
        <button type="button" @click="close" aria-label="Dismiss" class="text-sky-600 hover:opacity-75 dark:text-sky-300 cursor-pointer"><i class="bi bi-x-lg text-xs"></i></button>
    </div>
@endif

<div class="grid gap-5 lg:grid-cols-12">
    {{-- Left Sub-Navigation --}}
    <div class="space-y-4 lg:col-span-3">
        <nav class="ss-card grid grid-cols-2 gap-1.5 p-2 lg:grid-cols-1" aria-label="Settings sections">
            @php
                $navItems = [
                    ['route' => 'settings.index', 'icon' => 'bi-sliders2', 'tint' => 'bg-indigo-500/12 text-indigo-600 dark:text-indigo-400', 'short' => 'Preferences', 'full' => 'Preferences', 'sub' => 'Currency, theme, alerts'],
                    ['route' => 'settings.profile', 'icon' => 'bi-person-circle', 'tint' => 'bg-sky-500/12 text-sky-600 dark:text-sky-400', 'short' => 'Profile', 'full' => 'Profile & Account', 'sub' => 'Identity & danger zone'],
                    ['route' => 'settings.security', 'icon' => 'bi-shield-lock-fill', 'tint' => 'bg-amber-500/12 text-amber-600 dark:text-amber-400', 'short' => 'Security', 'full' => 'Security', 'sub' => 'Password & sessions'],
                    ['route' => 'settings.about', 'icon' => 'bi-info-circle-fill', 'tint' => 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-400', 'short' => 'About', 'full' => 'About & Privacy', 'sub' => 'Guarantees & telemetry'],
                ];
            @endphp
            @foreach($navItems as $item)
                @php $isActive = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif
                   class="flex items-center gap-2.5 rounded-xl border px-3 py-2.5 transition {{ $isActive ? 'border-indigo-500/30 bg-indigo-500/12 text-indigo-700 dark:border-indigo-400/35 dark:bg-indigo-500/18 dark:text-indigo-200' : 'border-transparent text-slate-700 hover:border-indigo-500/20 hover:bg-indigo-500/5 dark:text-slate-300 dark:hover:bg-white/5' }}">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $item['tint'] }} lg:h-9 lg:w-9">
                        <i class="bi {{ $item['icon'] }} text-sm lg:text-base"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-xs font-semibold sm:text-sm">
                            <span class="sm:hidden">{{ $item['short'] }}</span>
                            <span class="hidden sm:inline">{{ $item['full'] }}</span>
                        </div>
                        <div class="hidden truncate text-[11px] text-slate-500 sm:block dark:text-slate-400">{{ $item['sub'] }}</div>
                    </div>
                </a>
            @endforeach
        </nav>

        {{-- User Identity Summary --}}
        <div class="ss-card bg-gradient-to-br from-indigo-500/5 to-sky-500/5 p-4">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-base font-bold text-white shadow-xs">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ auth()->user()->name }}</div>
                    <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</div>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-3 dark:border-slate-800">
                <span class="text-xs text-slate-500 dark:text-slate-400">Account Status</span>
                @if(auth()->user()->hasVerifiedEmail())
                    <span class="ss-badge border border-emerald-500/30 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300">
                        <i class="bi bi-patch-check-fill"></i>Verified
                    </span>
                @else
                    <span class="ss-badge border border-amber-500/30 bg-amber-500/12 text-amber-700 dark:text-amber-300">
                        <i class="bi bi-clock-history"></i>Pending
                    </span>
                @endif
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200/70 pt-3 md:hidden dark:border-slate-800">
                <a href="{{ route('categories.index') }}" class="ss-btn-sm ss-btn-secondary justify-center py-1.5">
                    <i class="bi bi-tags"></i><span>Categories</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="ss-btn-sm ss-btn-outline-danger w-full justify-center py-1.5">
                        <i class="bi bi-box-arrow-right"></i><span>{{ auth()->user()->isSandbox() ? 'Exit Demo' : 'Logout' }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Right Content Canvas --}}
    <div class="min-w-0 lg:col-span-9">
        @yield('settings_content')
    </div>
</div>
@endsection
