@extends('layouts.auth')

@section('title', 'Reset Password — SubShield')
@section('heading', 'Reset Password')
@section('subheading', 'Choose a strong new password for your SubShield account.')

@section('content')
<form method="POST" action="{{ route('password.store') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div>
        <label for="email" class="ss-label">Email</label>
        <div class="relative">
            <i class="bi bi-envelope pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username"
                   class="ss-input pl-10 @error('email') ss-input-invalid @enderror">
        </div>
    </div>

    <div>
        <label for="password" class="ss-label">New Password</label>
        <div class="relative">
            <i class="bi bi-lock pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   placeholder="Min. 8 chars (mixed case + number)"
                   class="ss-input pl-10 @error('password') ss-input-invalid @enderror">
        </div>
        <p class="mt-1 text-[11px] text-slate-500">Use at least 8 characters with uppercase, lowercase, and a number.</p>
    </div>

    <div>
        <label for="password_confirmation" class="ss-label">Confirm Password</label>
        <div class="relative">
            <i class="bi bi-lock-fill pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   placeholder="Repeat new password"
                   class="ss-input pl-10 @error('password_confirmation') ss-input-invalid @enderror">
        </div>
    </div>

    <x-bot-protection action="reset-password" />

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-check-circle"></i><span>Reset Password</span>
    </button>
</form>
@endsection
