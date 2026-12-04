@extends('layouts.auth')

@section('title', 'Sign In — SubShield')
@section('description', 'Sign in to your SubShield account to monitor and optimize your recurring subscriptions.')
@section('heading', 'SubShield')
@section('subheading', 'Sign in to your account')

@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf

    <div>
        <label for="email" class="ss-label">Email Address</label>
        <div class="relative">
            <i class="bi bi-envelope pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="username"
                   placeholder="you@example.com"
                   class="ss-input pl-10 @error('email') ss-input-invalid @enderror">
        </div>
    </div>

    <div>
        <div class="mb-1.5 flex items-center justify-between">
            <label for="password" class="text-xs font-semibold text-slate-700">Password</label>
            @if(Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500">Forgot password?</a>
            @endif
        </div>
        <div class="relative">
            <i class="bi bi-lock pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input type="password" name="password" id="password" required autocomplete="current-password"
                   placeholder="••••••••"
                   class="ss-input pl-10 @error('password') ss-input-invalid @enderror">
        </div>
    </div>

    <label for="remember_me" class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
        <input type="checkbox" name="remember" id="remember_me" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
        <span>Remember me</span>
    </label>

    <x-bot-protection action="login" />

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-box-arrow-in-right"></i><span>Sign In</span>
    </button>
</form>

<div class="mt-6 space-y-2 border-t border-slate-100 pt-5 text-center text-xs text-slate-500">
    <p>Don't have an account? <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Create one</a></p>
    <p>Just want to test the app? <a href="{{ route('demo.show') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Launch 1-Hour Sandbox</a></p>
</div>
@endsection
