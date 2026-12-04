@extends('layouts.auth')

@section('title', 'Confirm Password — SubShield')
@section('heading', 'Confirm Password')
@section('subheading', 'This is a secure area of SubShield. Please confirm your password before continuing.')

@section('content')
<form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
    @csrf

    <div>
        <label for="password" class="ss-label">Password</label>
        <div class="relative">
            <i class="bi bi-shield-lock pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400"></i>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="ss-input pl-10 @error('password') ss-input-invalid @enderror">
        </div>
    </div>

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-check2-circle"></i><span>Confirm</span>
    </button>
</form>
@endsection
