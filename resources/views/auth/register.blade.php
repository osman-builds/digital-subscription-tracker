@extends('layouts.auth')

@section('title', 'Create Account — SubShield')
@section('description', 'Create a free SubShield account to track and optimize your recurring subscriptions.')
@section('heading', 'SubShield')
@section('subheading', 'Create your free account')

@section('content')
<div class="mb-4 flex flex-col items-center gap-2.5">
    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-700">
        <i class="bi bi-shield-check"></i> Zero Bank Logins &bull; 100% Free
    </span>
    <div class="w-full rounded-xl border border-indigo-500/20 bg-indigo-500/8 px-3 py-2 text-center text-xs text-slate-600">
        Just exploring?
        <a href="{{ route('demo.show') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
            <i class="bi bi-play-circle mr-0.5"></i>Try 1-Hour Sandbox
        </a>
    </div>
</div>

<form method="POST" action="{{ route('register') }}" class="space-y-3.5">
    @csrf

    <div>
        <label for="name" class="ss-label">Full Name</label>
        <div class="relative">
            <i class="bi bi-person pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required autocomplete="name"
                   placeholder="Alex Rivera"
                   class="ss-input pl-10 @error('name') ss-input-invalid @enderror">
        </div>
        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="email" class="ss-label">Email Address</label>
        <div class="relative">
            <i class="bi bi-envelope pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="username"
                   placeholder="you@example.com"
                   class="ss-input pl-10 @error('email') ss-input-invalid @enderror">
        </div>
        @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="password" class="ss-label">Password</label>
        <div class="relative">
            <i class="bi bi-lock pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input type="password" name="password" id="password" required autocomplete="new-password"
                   placeholder="Min. 8 characters"
                   class="ss-input pl-10 @error('password') ss-input-invalid @enderror">
        </div>
        @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="password_confirmation" class="ss-label">Confirm Password</label>
        <div class="relative">
            <i class="bi bi-lock-fill pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"
                   placeholder="Repeat password"
                   class="ss-input pl-10">
        </div>
    </div>

    <x-bot-protection action="register" />

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-person-plus"></i><span>Create Account</span>
    </button>
</form>

<p class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
    Already have an account?
    <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Sign in</a>
</p>
@endsection
