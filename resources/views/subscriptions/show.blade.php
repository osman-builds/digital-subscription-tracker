@extends('layouts.app')

@section('title', $subscription->name.' – SubShield')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-2.5">
        <a href="{{ route('subscriptions.index') }}" class="ss-btn-sm ss-btn-secondary shrink-0 px-2.5 py-2" aria-label="Back">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="break-words text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $subscription->name }}</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if($subscription->status === 'active')
            <form action="{{ route('subscriptions.renew', $subscription) }}" method="POST">
                @csrf
                <button type="submit" class="ss-btn-sm ss-btn-success py-1.5" title="Advance to next billing cycle">
                    <i class="bi bi-arrow-repeat"></i><span>Advance Cycle</span>
                </button>
            </form>
        @endif
        <a href="{{ route('subscriptions.edit', $subscription) }}" class="ss-btn-sm ss-btn-outline-primary py-1.5">
            <i class="bi bi-pencil"></i><span>Edit</span>
        </a>
        <form action="{{ route('subscriptions.destroy', $subscription) }}" method="POST" data-confirm="Delete this subscription?">
            @csrf @method('DELETE')
            <button type="submit" class="ss-btn-sm ss-btn-outline-danger py-1.5">
                <i class="bi bi-trash"></i><span>Delete</span>
            </button>
        </form>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-12">
    {{-- Main details --}}
    <div class="ss-card p-5 md:col-span-7">
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <x-brand-logo :subscription="$subscription" :size="52" rounded="rounded-2xl" />
            <div class="min-w-0 flex-1">
                <h2 class="break-words text-lg font-bold text-slate-900 dark:text-white">{{ $subscription->name }}</h2>
                @if($subscription->category)
                    <span class="ss-badge mt-1" style="background: {{ $subscription->category->color }}20; color: {{ $subscription->category->color }}; border: 1px solid {{ $subscription->category->color }}50;">
                        {{ $subscription->category->name }}
                    </span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($subscription->input_source && $subscription->input_source !== 'manual')
                    <span class="ss-badge border border-sky-500/30 bg-sky-500/12 text-sky-700 dark:text-sky-300">
                        <i class="bi bi-file-earmark-richtext"></i>{{ strtoupper(str_replace('_', ' ', $subscription->input_source)) }}
                    </span>
                @endif
                @if($subscription->is_trial)
                    <span class="ss-badge bg-amber-400 text-slate-950"><i class="bi bi-gift"></i>Free Trial</span>
                @endif
                @if($subscription->status === 'active')
                    <span class="ss-badge bg-emerald-600 text-white">Active</span>
                @elseif($subscription->status === 'inactive')
                    <span class="ss-badge bg-slate-500 text-white">Inactive</span>
                @else
                    <span class="ss-badge bg-rose-600 text-white">Cancelled</span>
                @endif
            </div>
        </div>

        @if($subscription->description)
            <p class="mb-4 text-sm text-slate-600 dark:text-slate-400">{{ $subscription->description }}</p>
        @endif

        @php
            $subCurrency = strtoupper((string) ($subscription->currency ?? 'MYR'));
            $prefCurrency = strtoupper((string) ($baseCurrency ?? 'MYR'));
            $prefSymbol = $currencySymbol ?? app(\App\Services\FxRateService::class)->symbol($prefCurrency);
            $isForeignCurrency = $subCurrency !== $prefCurrency;
            $weeklyOriginal = (float) $subscription->amount * (match($subscription->billing_cycle) {
                'weekly' => 1, 'monthly' => 12/52, 'quarterly' => 4/52, 'semi_annual' => 2/52, 'annual' => 1/52, default => 12/52
            });
            $weeklyPreferred = $subscription->effectiveAmountIn($prefCurrency) * (match($subscription->billing_cycle) {
                'weekly' => 1, 'monthly' => 12/52, 'quarterly' => 4/52, 'semi_annual' => 2/52, 'annual' => 1/52, default => 12/52
            });
        @endphp

        <div class="grid grid-cols-2 gap-4 border-t border-slate-100 pt-4 dark:border-slate-800">
            <div>
                <div class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Amount</div>
                <div class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">{{ $subCurrency }} {{ number_format($subscription->amount, 2) }}</div>
                @if($isForeignCurrency)
                    <div class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                        ≈ {{ $prefSymbol }} {{ number_format($subscription->effectiveAmountIn($prefCurrency), 2) }} ({{ $prefCurrency }})
                    </div>
                @endif
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $subscription->billingCycleLabel() }}</div>
            </div>
            <div>
                <div class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Next Billing</div>
                <div class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white">{{ $subscription->next_billing_date->format('M d, Y') }}</div>
                @php $days = $subscription->daysUntilRenewal(); @endphp
                <div class="text-xs {{ $days <= 3 ? 'font-semibold text-rose-500' : 'text-slate-500 dark:text-slate-400' }}">
                    @if($days < 0)
                        Overdue by {{ abs($days) }} {{ abs($days) === 1 ? 'day' : 'days' }}
                    @elseif($days === 0)
                        Due today!
                    @elseif($days === 1)
                        Due tomorrow
                    @else
                        In {{ $days }} days
                    @endif
                </div>
            </div>
            <div>
                <div class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Start Date</div>
                <div class="mt-0.5 text-sm font-medium text-slate-800 dark:text-slate-200">{{ $subscription->start_date->format('M d, Y') }}</div>
            </div>
            <div>
                <div class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Website</div>
                @php
                    $safeWebsiteUrl = $subscription->website_url && in_array(strtolower((string) parse_url($subscription->website_url, PHP_URL_SCHEME)), ['http', 'https'], true)
                        ? $subscription->website_url
                        : null;
                @endphp
                @if($safeWebsiteUrl)
                    <a href="{{ $safeWebsiteUrl }}" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-600 dark:text-brand-400">
                        <i class="bi bi-box-arrow-up-right text-xs"></i><span>Visit site</span>
                    </a>
                @else
                    <span class="text-sm text-slate-400">—</span>
                @endif
            </div>
            @if($subscription->notes)
                <div class="col-span-2">
                    <div class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Notes</div>
                    <div class="mt-0.5 text-sm text-slate-700 dark:text-slate-300">{{ $subscription->notes }}</div>
                </div>
            @endif
            @php
                $safeCancelUrl = $subscription->cancellation_url && in_array(strtolower((string) parse_url($subscription->cancellation_url, PHP_URL_SCHEME)), ['http', 'https'], true)
                    ? $subscription->cancellation_url
                    : null;
            @endphp
            @if($safeCancelUrl)
                <div class="col-span-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                    <div class="mb-1.5 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Cancellation Page</div>
                    <a href="{{ $safeCancelUrl }}" target="_blank" rel="noopener noreferrer" class="ss-btn-sm ss-btn-outline-warning py-1.5">
                        <i class="bi bi-box-arrow-up-right"></i><span>Direct Cancellation Page</span>
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- Cost breakdown --}}
    <div class="ss-card flex flex-col md:col-span-5">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-bar-chart-fill text-brand-600 dark:text-brand-400"></i><span>Cost Breakdown</span>
            </h2>
            @if($isForeignCurrency)
                <span class="ss-badge border border-brand-500/30 bg-brand-600/12 text-brand-700 dark:text-brand-300">
                    {{ $subCurrency }} &rarr; {{ $prefCurrency }}
                </span>
            @endif
        </div>
        <div class="divide-y divide-slate-100 px-5 py-2 dark:divide-slate-800/80">
            <div class="flex items-center justify-between gap-2 py-3 text-sm">
                <span class="text-slate-500 dark:text-slate-400">Weekly</span>
                <div class="text-right">
                    <strong class="block text-slate-900 dark:text-white">{{ $prefSymbol }} {{ number_format($weeklyPreferred, 2) }}</strong>
                    @if($isForeignCurrency)
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $subCurrency }} {{ number_format($weeklyOriginal, 2) }}</span>
                    @endif
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 py-3 text-sm">
                <span class="text-slate-500 dark:text-slate-400">Monthly</span>
                <div class="text-right">
                    <strong class="block text-slate-900 dark:text-white">{{ $prefSymbol }} {{ number_format($subscription->monthlyAmountIn($prefCurrency), 2) }}</strong>
                    @if($isForeignCurrency)
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $subCurrency }} {{ number_format($subscription->monthlyAmount(), 2) }}</span>
                    @endif
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 py-3 text-sm">
                <span class="text-slate-500 dark:text-slate-400">Quarterly</span>
                <div class="text-right">
                    <strong class="block text-slate-900 dark:text-white">{{ $prefSymbol }} {{ number_format($subscription->monthlyAmountIn($prefCurrency) * 3, 2) }}</strong>
                    @if($isForeignCurrency)
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $subCurrency }} {{ number_format($subscription->monthlyAmount() * 3, 2) }}</span>
                    @endif
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 py-3 text-sm">
                <span class="font-semibold text-slate-900 dark:text-white">Yearly</span>
                <div class="text-right">
                    <strong class="block text-brand-700 dark:text-brand-400">{{ $prefSymbol }} {{ number_format($subscription->yearlyAmountIn($prefCurrency), 2) }}</strong>
                    @if($isForeignCurrency)
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $subCurrency }} {{ number_format($subscription->yearlyAmount(), 2) }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@if($subscription->priceHistories->isNotEmpty() || $subscription->billingEvents->isNotEmpty())
<div class="mt-4 grid gap-4 md:grid-cols-2">
    <div class="ss-card">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-clock-history text-amber-500"></i><span>Price Change History</span>
            </h2>
        </div>
        <div class="divide-y divide-slate-100 p-5 pt-2 dark:divide-slate-800/80">
            @forelse($subscription->priceHistories as $history)
                <div class="flex flex-wrap items-center justify-between gap-2 py-3 text-xs">
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 dark:text-white">{{ $history->currency }} {{ number_format((float) $history->old_amount, 2) }} &rarr; {{ number_format((float) $history->new_amount, 2) }}</div>
                        <div class="text-slate-500 dark:text-slate-400">{{ $history->recorded_at?->format('M d, Y') }} ({{ str_replace('_', ' ', $history->detected_via) }})</div>
                    </div>
                    <span class="ss-badge {{ $history->change_amount > 0 ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' }}">
                        {{ $history->change_amount > 0 ? '+' : '' }}{{ number_format((float) $history->change_percent, 1) }}%
                    </span>
                </div>
            @empty
                <p class="pt-3 text-xs text-slate-500 dark:text-slate-400">No price changes recorded for this subscription yet.</p>
            @endforelse
        </div>
    </div>

    <div class="ss-card">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-receipt text-brand-600 dark:text-brand-400"></i><span>Billing Ledger History</span>
            </h2>
        </div>
        <div class="divide-y divide-slate-100 p-5 pt-2 dark:divide-slate-800/80">
            @forelse($subscription->billingEvents as $event)
                <div class="flex flex-wrap items-center justify-between gap-2 py-3 text-xs">
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-900 dark:text-white">{{ $event->currency }} {{ number_format((float) $event->amount, 2) }}</span>
                        <span class="text-slate-500 dark:text-slate-400">({{ $event->base_currency }} {{ number_format((float) $event->amount_base, 2) }})</span>
                        <div class="text-slate-500 dark:text-slate-400">{{ $event->billed_at?->format('M d, Y') }} &bull; {{ str_replace('_', ' ', $event->source) }}</div>
                    </div>
                    <span class="font-mono text-slate-500 dark:text-slate-400">FX {{ number_format((float) $event->fx_rate_snapshot, 4) }}</span>
                </div>
            @empty
                <p class="pt-3 text-xs text-slate-500 dark:text-slate-400">No billing events recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endif
@endsection
