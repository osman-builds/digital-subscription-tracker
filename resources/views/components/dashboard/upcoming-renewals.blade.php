@props([
    'dueSoon',
    'currencySymbol' => 'RM',
    'baseCurrency' => 'MYR',
])

<div class="ss-card flex h-full flex-col overflow-hidden">
    <div class="ss-card-header">
        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
            <i class="bi bi-alarm text-amber-500"></i><span>Upcoming Renewals (next 7 days)</span>
        </h2>
    </div>
    <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
        @forelse($dueSoon as $sub)
            @php $days = $sub->daysUntilRenewal(); @endphp
            <div class="flex items-center gap-3 px-4 py-3.5">
                <x-brand-logo :subscription="$sub" :size="38" rounded="rounded-xl" />
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $sub->name }}</span>
                        @if($sub->is_trial)
                            <span class="ss-badge shrink-0 bg-amber-400 text-slate-950"><i class="bi bi-gift"></i>Trial</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $sub->next_billing_date->format('M d, Y') }}</div>
                </div>
                <div class="flex shrink-0 items-center gap-2.5">
                    <div class="text-right">
                        <div class="text-sm font-bold whitespace-nowrap text-emerald-600 dark:text-emerald-400">
                            {{ $currencySymbol }} {{ number_format($sub->effectiveAmountIn($baseCurrency), 2) }}
                        </div>
                        @if(strtoupper((string) $sub->currency) !== strtoupper((string) $baseCurrency))
                            <div class="text-[11px] whitespace-nowrap text-slate-500 dark:text-slate-400">
                                Billed: {{ strtoupper((string) $sub->currency) }} {{ number_format($sub->amount, 2) }}
                            </div>
                        @endif
                        <div class="text-[11px] whitespace-nowrap {{ $days <= 1 ? 'font-semibold text-rose-500' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $days === 0 ? 'Today!' : ($days === 1 ? 'Tomorrow' : "in {$days} days") }}
                        </div>
                    </div>
                    <form action="{{ route('subscriptions.renew', $sub) }}" method="POST">
                        @csrf
                        <button type="submit" title="Mark as Paid & Advance Cycle" aria-label="Mark {{ $sub->name }} as paid and advance cycle" class="ss-btn-sm ss-btn-success whitespace-nowrap">
                            <i class="bi bi-check2"></i><span class="hidden sm:inline">Paid</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="px-4 py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                <i class="bi bi-check-all mb-1.5 block text-3xl text-emerald-500"></i>
                No renewals in the next 7 days
            </div>
        @endforelse
    </div>
</div>
