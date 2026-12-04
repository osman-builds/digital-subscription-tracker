@extends('layouts.auth')

@section('title', 'Forgot Password — SubShield')
@section('heading', 'Forgot Password')
@section('subheading', 'Enter your email and we will send you a password reset link.')

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf

    <div>
        <label for="email" class="ss-label">Email</label>
        <div class="relative">
            <i class="bi bi-envelope pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                   placeholder="you@example.com"
                   class="ss-input pl-10 @error('email') ss-input-invalid @enderror">
        </div>
    </div>

    <x-bot-protection action="forgot-password" />

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-send"></i><span>Email Password Reset Link</span>
    </button>

    <div class="pt-1 text-center">
        <a href="{{ route('login') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800">
            <i class="bi bi-arrow-left mr-1"></i>Back to Sign In
        </a>
    </div>
</form>
@endsection
