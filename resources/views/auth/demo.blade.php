@extends('layouts.auth')

@section('title', 'Try Demo — SubShield')
@section('heading', 'Try SubShield Demo')
@section('subheading', 'Explore the full dashboard with sample subscriptions — no account needed.')

@section('content')
<p class="mb-5 text-center text-xs leading-relaxed text-slate-500">
    Add, edit, or scan receipts freely to see how SubShield tracks renewals, spending trends, and currency conversion.
</p>

<form method="POST" action="{{ route('demo.start') }}">
    @csrf

    <x-bot-protection action="sandbox" />

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-play-circle"></i><span>Launch Demo</span>
    </button>
</form>

<div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
    <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Create Free Account</a>
    <a href="{{ route('login') }}" class="text-slate-500 hover:text-slate-700">Sign In</a>
</div>

<x-ai-chat-bubble mode="concierge" />
@endsection
