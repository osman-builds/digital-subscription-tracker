@extends('layouts.auth')

@section('title', 'Verify Email — SubShield')
@section('heading', 'Verify Your Email')
@section('subheading', 'We sent a 6-digit verification code to ' . auth()->user()->email)

@section('content')
@if(session('status') == 'verification-link-sent')
    <div role="status" class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-center text-xs font-medium text-emerald-700">
        <i class="bi bi-check-circle mr-1"></i>A fresh 6-digit code has been sent to your email address.
    </div>
@endif

<form method="POST" action="{{ route('verification.otp') }}" class="mb-5 space-y-4">
    @csrf

    <div>
        <label for="otp" class="mb-2 block text-center text-xs font-bold tracking-wider text-slate-500 uppercase">
            Enter 6-Digit Code
        </label>
        <input type="text" name="otp" id="otp" maxlength="6" pattern="[0-9]{6}" inputmode="numeric"
               placeholder="······" autocomplete="one-time-code" required
               class="ss-input py-3 text-center text-3xl font-bold tracking-[0.55rem] @error('otp') ss-input-invalid @enderror">
        <p class="mt-2 text-center text-xs text-slate-500">
            <i class="bi bi-clock-history mr-1"></i>Code expires in 10 minutes
        </p>
    </div>

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-shield-check"></i><span>Verify Account</span>
    </button>
</form>

<div class="flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="font-semibold text-indigo-600 hover:text-indigo-500 cursor-pointer">
            <i class="bi bi-arrow-clockwise mr-1"></i>Resend Code
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="font-semibold text-rose-600 hover:text-rose-500 cursor-pointer">
            <i class="bi bi-box-arrow-right mr-1"></i>Log Out
        </button>
    </form>
</div>
@endsection
