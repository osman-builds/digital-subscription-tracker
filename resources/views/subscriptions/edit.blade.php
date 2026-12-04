@extends('layouts.app')

@section('title', 'Edit Subscription – SubShield')

@section('content')
<div class="mb-5 flex items-center gap-2.5 min-w-0">
    <a href="{{ route('subscriptions.index') }}" class="ss-btn-sm ss-btn-secondary shrink-0 px-2.5 py-2" aria-label="Back">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h1 class="truncate text-xl font-bold tracking-tight text-slate-900 dark:text-white">Edit — {{ $subscription->name }}</h1>
</div>

<div class="mx-auto max-w-4xl">
    <div class="ss-card p-5 sm:p-6">
        <form action="{{ route('subscriptions.update', $subscription) }}" method="POST">
            @csrf @method('PUT')
            @include('subscriptions._form')
            <div class="mt-6 flex flex-wrap gap-2.5 border-t border-slate-100 pt-5 dark:border-slate-800">
                <button type="submit" class="ss-btn ss-btn-primary px-5">
                    <i class="bi bi-check-lg"></i><span>Update Subscription</span>
                </button>
                <a href="{{ route('subscriptions.show', $subscription) }}" class="ss-btn ss-btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
