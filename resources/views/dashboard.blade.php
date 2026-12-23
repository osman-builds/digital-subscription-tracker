@extends('layouts.app')

@section('title', 'Dashboard – SubShield')

@section('content')
<div class="mb-5 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
    <div class="flex items-center justify-between gap-2">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Dashboard</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ now()->format('l, M j, Y') }}</p>
        </div>
        <div class="shrink-0 md:hidden">
            @if($fxUpdatedAt)
                <span class="ss-badge border border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <i class="bi bi-currency-exchange"></i>FX {{ \Carbon\Carbon::parse($fxUpdatedAt)->diffForHumans(null, true) }}
                </span>
            @else
                <span class="ss-badge border border-amber-500/30 bg-amber-500/15 text-amber-700 dark:text-amber-300">
                    <i class="bi bi-exclamation-triangle"></i>Fallback FX
                </span>
            @endif
        </div>
    </div>

    <div class="mx-auto flex w-full max-w-sm items-center justify-center gap-2.5 md:mx-0 md:w-auto md:max-w-none md:justify-end">
        @if($fxUpdatedAt)
            <span class="ss-badge hidden border border-slate-200 bg-white py-1 text-slate-600 md:inline-flex dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
                <i class="bi bi-currency-exchange"></i>FX updated {{ \Carbon\Carbon::parse($fxUpdatedAt)->diffForHumans() }}
            </span>
        @else
            <span class="ss-badge hidden border border-amber-500/30 bg-amber-500/15 py-1 text-amber-700 md:inline-flex dark:text-amber-300">
                <i class="bi bi-exclamation-triangle"></i>Using fallback FX rates
            </span>
        @endif
        <a href="{{ route('subscriptions.create') }}#receiptScanner" class="ss-btn ss-btn-outline-primary flex-1 py-2 text-xs whitespace-nowrap md:flex-none">
            <i class="bi bi-file-earmark-medical"></i><span>Scan Receipt</span>
        </a>
        <a href="{{ route('subscriptions.create') }}" class="ss-btn ss-btn-primary flex-1 py-2 text-xs whitespace-nowrap md:flex-none">
            <i class="bi bi-plus-lg"></i><span>Add Subscription</span>
        </a>
    </div>
</div>

@if($totalActive === 0)
    <div class="mb-5 overflow-hidden rounded-2xl border border-surface-700 bg-surface-900 text-white shadow-sm">
        <div class="h-[2px] w-full bg-gradient-to-r from-brand-600 via-brand-400 to-gold-400"></div>
        <div class="flex flex-col justify-between gap-4 p-5 lg:flex-row lg:items-center">
            <div class="min-w-0">
                <h2 class="text-base font-bold text-white">Welcome to SubShield, {{ auth()->user()->name }}!</h2>
                <p class="mt-1 text-xs text-zinc-400">Scan a receipt, add your first subscription, or set a monthly budget to get started.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('subscriptions.create') }}#receiptScanner" class="ss-btn ss-btn-primary py-2 text-xs">
                    <i class="bi bi-file-earmark-medical"></i><span>Scan Receipt</span>
                </a>
                <a href="{{ route('subscriptions.create') }}" class="ss-btn border border-surface-700 bg-surface-850 py-2 text-xs text-white hover:bg-surface-800">
                    <i class="bi bi-plus-circle"></i><span>Add Manually</span>
                </a>
                <a href="{{ route('settings.index') }}" class="ss-btn border border-surface-700 bg-surface-850 py-2 text-xs text-white hover:bg-surface-800">
                    <i class="bi bi-sliders"></i><span>Set Budget</span>
                </a>
            </div>
        </div>
    </div>
@endif

{{-- KPI Stats --}}
<x-dashboard.stat-cards
    :currency-symbol="$currencySymbol ?? 'RM'"
    :base-currency="$baseCurrency ?? 'MYR'"
    :total-monthly="$totalMonthly ?? $totalMonthlyMyr"
    :total-yearly="$totalYearly ?? $totalYearlyMyr"
    :total-active="$totalActive"
    :due-soon-count="$dueSoon->count()"
    :budget-info="$intelligence['budget'] ?? null"
/>

{{-- Financial Intelligence & Health Score --}}
<x-dashboard.health-panel :intelligence="$intelligence ?? []" />

<div class="mb-5 grid gap-4 lg:grid-cols-12">
    {{-- Category Doughnut --}}
    <div class="ss-card flex flex-col lg:col-span-4">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
                <i class="bi bi-pie-chart text-brand-600 dark:text-brand-400"></i><span>Monthly by Category</span>
            </h2>
        </div>
        <div class="flex flex-1 items-center justify-center p-5">
            @if($categoryBreakdown->isNotEmpty())
                <div class="relative mx-auto h-[250px] w-full max-w-[280px]">
                    <canvas id="categoryChart" aria-label="Monthly subscription spending by category doughnut chart"></canvas>
                </div>
            @else
                <p class="py-6 text-center text-xs text-slate-400">No data yet</p>
            @endif
        </div>
    </div>

    {{-- Upcoming Renewals --}}
    <div class="lg:col-span-8">
        <x-dashboard.upcoming-renewals
            :due-soon="$dueSoon"
            :currency-symbol="$currencySymbol ?? 'RM'"
            :base-currency="$baseCurrency ?? 'MYR'"
        />
    </div>
</div>

{{-- Active Subscriptions --}}
<div class="ss-card overflow-hidden">
    <div class="ss-card-header">
        <div>
            <h2 class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
                <i class="bi bi-list-check text-brand-600 dark:text-brand-400"></i><span>Active Subscriptions</span>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">All amounts normalised to {{ $baseCurrency ?? 'MYR' }}</p>
        </div>
        <a href="{{ route('subscriptions.index') }}" class="ss-btn-sm ss-btn-outline-primary">View All</a>
    </div>

    {{-- Mobile Rows --}}
    <div class="divide-y divide-slate-100 md:hidden dark:divide-slate-800/80">
        @forelse($subscriptions->take(8) as $sub)
            <a href="{{ route('subscriptions.show', $sub) }}"
               class="flex items-center gap-3 px-4 py-3.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/40">
                <x-brand-logo :subscription="$sub" :size="36" rounded="rounded-xl" />
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $sub->name }}</div>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        @if($sub->category)
                            <span class="ss-badge" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}45;">
                                {{ $sub->category->name }}
                            </span>
                        @endif
                        <span class="text-xs text-slate-500 dark:text-slate-400">Due {{ $sub->next_billing_date->format('M d') }}</span>
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <div class="text-sm font-bold whitespace-nowrap text-emerald-600 dark:text-emerald-400">
                        {{ $currencySymbol ?? 'RM' }} {{ number_format($sub->effectiveAmountIn($baseCurrency ?? 'MYR'), 2) }}
                    </div>
                    @if(strtoupper((string) $sub->currency) !== strtoupper((string) ($baseCurrency ?? 'MYR')))
                        <div class="text-[11px] whitespace-nowrap text-slate-500 dark:text-slate-400">
                            Billed: {{ strtoupper((string) $sub->currency) }} {{ number_format($sub->amount, 2) }}
                        </div>
                    @endif
                </div>
            </a>
        @empty
            <div class="px-4 py-10 text-center">
                <i class="bi bi-inbox mb-2 block text-3xl text-slate-400"></i>
                <div class="text-sm font-semibold text-slate-700 dark:text-slate-200">No active subscriptions registered yet</div>
                <p class="mt-1 mb-4 text-xs text-slate-500 dark:text-slate-400">Add recurring services manually or drop an invoice for automated AI extraction.</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('subscriptions.create') }}#receiptScanner" class="ss-btn-sm ss-btn-outline-primary">
                        <i class="bi bi-file-earmark-medical"></i>Scan Receipt with AI
                    </a>
                    <a href="{{ route('subscriptions.create') }}" class="ss-btn-sm ss-btn-primary">
                        <i class="bi bi-plus-lg"></i>Add Manually
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Desktop Table --}}
    <div class="hidden overflow-x-auto md:block">
        <table class="ss-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Original</th>
                    <th>{{ $baseCurrency ?? 'MYR' }}</th>
                    <th>Next Bill</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscriptions->take(8) as $sub)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <x-brand-logo :subscription="$sub" :size="30" rounded="rounded-lg" />
                                <a href="{{ route('subscriptions.show', $sub) }}" class="font-semibold text-zinc-900 hover:text-brand-700 dark:text-white dark:hover:text-brand-400">{{ $sub->name }}</a>
                            </div>
                        </td>
                        <td>
                            @if($sub->category)
                                <span class="ss-badge" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}50;">{{ $sub->category->name }}</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="text-slate-600 dark:text-slate-300">{{ $sub->currency }} {{ number_format($sub->amount, 2) }}</td>
                        <td class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($sub->effectiveAmountIn($baseCurrency ?? 'MYR'), 2) }}</td>
                        <td class="text-slate-600 dark:text-slate-300">{{ $sub->next_billing_date->format('M d') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center">
                            <i class="bi bi-inbox mb-2 block text-3xl text-slate-400"></i>
                            <div class="text-sm font-semibold text-slate-700 dark:text-slate-200">No active subscriptions registered yet</div>
                            <p class="mt-1 mb-4 text-xs text-slate-500 dark:text-slate-400">Add recurring services manually or drop an invoice for automated AI extraction.</p>
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('subscriptions.create') }}#receiptScanner" class="ss-btn-sm ss-btn-outline-primary">
                                    <i class="bi bi-file-earmark-medical"></i>Scan Receipt with AI
                                </a>
                                <a href="{{ route('subscriptions.create') }}" class="ss-btn-sm ss-btn-primary">
                                    <i class="bi bi-plus-lg"></i>Add Manually
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
@if($categoryBreakdown->isNotEmpty())
<script defer nonce="{{ Vite::cspNonce() }}" src="/vendor/chartjs/chart.umd.min.js?v=4.4.3"></script>
<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart === 'undefined') return;
    const palette = ['#14967d','#d1a94e','#4d8bb8','#d97254','#2b8a6e','#7f8a99','#c88a2e','#e06377','#389890','#64748b'];

    function isDark() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark';
    }

    function isHighContrast() {
        return document.documentElement.classList.contains('ss-high-contrast');
    }

    function chartColors() {
        const dark = isDark();
        const hc = isHighContrast();
        return {
            text: hc ? (dark ? '#ffffff' : '#000000') : (dark ? '#9ba1ae' : '#555b66'),
            border: hc ? (dark ? '#000000' : '#ffffff') : (dark ? '#14171c' : '#ffffff'),
        };
    }

    let donutChart = null;
    const categoryCount = {{ $categoryBreakdown->count() }};

    function buildDonut() {
        const c = chartColors();
        const ctx = document.getElementById('categoryChart');
        if (!ctx) return;
        if (donutChart) donutChart.destroy();

        donutChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: @json($categoryBreakdown->keys()->values()),
                datasets: [{
                    data: @json($categoryBreakdown->values()),
                    backgroundColor: Array.from({ length: categoryCount }, (_, i) => palette[i % palette.length]),
                    borderColor: c.border,
                    borderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 11 },
                            color: c.text,
                            boxWidth: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                        }
                    },
                    tooltip: {
                        callbacks: { label: ctx => ' {{ $currencySymbol ?? 'RM' }} ' + ctx.parsed.toFixed(2) + '/mo' }
                    }
                }
            }
        });
    }

    buildDonut();

    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(m) {
            if (m.attributeName === 'data-bs-theme' || m.attributeName === 'class') buildDonut();
        });
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme', 'class'] });

    window.addEventListener('pagehide', function() {
        observer.disconnect();
        if (donutChart) {
            donutChart.destroy();
            donutChart = null;
        }
    });
});
</script>
@endif
@endpush
