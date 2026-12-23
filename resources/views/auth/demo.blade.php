@extends('layouts.auth')

@section('title', 'Try Free Subscription Tracker Demo (No Signup) — SubShield')
@section('robots', 'noindex, nofollow, noarchive, nosnippet')
@section('canonical', rtrim((string) config('app.url', 'https://mysubshield.me'), '/').'/demo')
@section('description', 'Launch an instant 10-minute SubShield demo sandbox with sample multi-currency subscriptions, AI receipt scanning, spending forecasts, and renewal alerts — no signup or bank login required.')
@section('heading', '10-Minute Temporary Demo')
@section('subheading', 'Quick preview with sample data — nothing is saved here.')

@section('content')
<div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-3.5 py-2.5 text-center text-xs leading-relaxed text-amber-900">
    <i class="bi bi-clock-history mr-1 text-amber-600"></i>
    <strong>Temporary 10-min session:</strong> Everything you add or edit is deleted automatically when the timer ends or you leave. Create a free account to save your subscriptions.
</div>

<form method="POST" action="{{ route('demo.start') }}">
    @csrf

    <x-bot-protection action="sandbox" />

    <button type="submit" class="ss-btn ss-btn-primary w-full py-2.5">
        <i class="bi bi-play-circle"></i><span>Start 10-Min Demo</span>
    </button>
</form>

<div class="mt-5 flex items-center justify-between border-t border-zinc-100 pt-4 text-xs">
    <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-600">Create Free Account</a>
    <a href="{{ route('login') }}" class="text-zinc-500 hover:text-zinc-700">Sign In</a>
</div>

<x-ai-chat-bubble mode="concierge" />
@endsection
