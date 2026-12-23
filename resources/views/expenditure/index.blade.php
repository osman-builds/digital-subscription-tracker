@extends('layouts.app')

@section('title', 'Expenditure – SubShield')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Expenditure Tracker</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400">All amounts normalised to {{ $baseCurrency ?? 'MYR' }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        {{-- Native Accessible Export Dropdown --}}
        <details data-ss-dropdown class="relative">
            <summary title="Export expenditure data" class="ss-btn ss-btn-secondary h-9 list-none py-0 text-xs">
                <i class="bi bi-download"></i><span>Export</span><i class="bi bi-chevron-down text-[10px]"></i>
            </summary>
            <div class="absolute left-0 z-30 mt-1.5 w-56 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-[#e2dfd5] bg-white py-1 shadow-xl sm:left-auto sm:right-0 sm:w-60 dark:border-surface-700 dark:bg-surface-850">
                <a href="{{ route('expenditure.export_csv', ['year' => $year]) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/70">
                    <i class="bi bi-filetype-csv text-lg text-emerald-500"></i>
                    <div>
                        <div class="text-xs font-semibold text-slate-900 dark:text-white">Export CSV</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Arranged expenditure ledger</div>
                    </div>
                </a>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                <a href="{{ route('expenditure.export_pdf', ['year' => $year]) }}" target="_blank"
                   class="flex items-center gap-3 px-3.5 py-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/70">
                    <i class="bi bi-file-earmark-pdf text-lg text-rose-500"></i>
                    <div>
                        <div class="text-xs font-semibold text-slate-900 dark:text-white">Export PDF / Print</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Printable A4 landscape audit</div>
                    </div>
                </a>
            </div>
        </details>

        @if($fxUpdatedAt)
            <span class="ss-badge hidden border border-slate-200 bg-white py-1 text-slate-600 sm:inline-flex dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
                <i class="bi bi-currency-exchange"></i>FX {{ \Carbon\Carbon::parse($fxUpdatedAt)->diffForHumans() }}
            </span>
        @endif

        <form method="GET" action="{{ route('expenditure.index') }}">
            <label for="expenditure_year" class="sr-only">Select Year</label>
            <select id="expenditure_year" name="year" data-auto-submit="true" class="ss-select h-9 w-24 py-0 text-xs">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

{{-- Yearly Summary KPIs --}}
<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    <div class="ss-card p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Yearly</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-600/12 text-brand-700 dark:text-brand-400"><i class="bi bi-calendar2-range text-sm"></i></span>
        </div>
        <div class="truncate text-lg font-extrabold text-slate-900 sm:text-2xl dark:text-white">{{ $currencySymbol ?? 'RM' }} {{ number_format($yearlyTotal, 2) }}</div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ $year }} ({{ $baseCurrency ?? 'MYR' }})</div>
    </div>

    <div class="ss-card p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Avg / Mo</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"><i class="bi bi-calculator text-sm"></i></span>
        </div>
        <div class="truncate text-lg font-extrabold text-slate-900 sm:text-2xl dark:text-white">{{ $currencySymbol ?? 'RM' }} {{ number_format($yearlyTotal / 12, 2) }}</div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">per month</div>
    </div>

    <div class="ss-card p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Avg / Wk</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-500/12 text-sky-600 dark:text-sky-400"><i class="bi bi-calendar-week text-sm"></i></span>
        </div>
        <div class="truncate text-lg font-extrabold text-slate-900 sm:text-2xl dark:text-white">{{ $currencySymbol ?? 'RM' }} {{ number_format($yearlyTotal / 52, 2) }}</div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">per week</div>
    </div>

    <div class="ss-card p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Avg / Day</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-500/12 text-amber-600 dark:text-amber-400"><i class="bi bi-calendar-day text-sm"></i></span>
        </div>
        <div class="truncate text-lg font-extrabold text-slate-900 sm:text-2xl dark:text-white">{{ $currencySymbol ?? 'RM' }} {{ number_format($yearlyTotal / 365, 2) }}</div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">per day</div>
    </div>
</div>

{{-- Charts Row --}}
<div class="mb-5 grid gap-4 lg:grid-cols-12">
    <div class="ss-card flex flex-col lg:col-span-8">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
                <i class="bi bi-bar-chart-fill text-brand-600 dark:text-brand-400"></i><span>Monthly Spend — {{ $year }}</span>
            </h2>
        </div>
        <div class="p-5">
            <div class="relative h-[260px] w-full">
                <canvas id="monthlyChart" aria-label="Monthly subscription spending bar chart for {{ $year }}"></canvas>
            </div>
        </div>
    </div>

    <div class="ss-card flex flex-col lg:col-span-4">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-pie-chart text-emerald-500"></i><span>Yearly by Category</span>
            </h2>
        </div>
        <div class="flex flex-1 items-center justify-center p-5">
            @if($categoryBreakdown->isNotEmpty())
                <div class="relative mx-auto h-[260px] w-full max-w-[280px]">
                    <canvas id="categoryChart" aria-label="Yearly subscription spending by category doughnut chart"></canvas>
                </div>
            @else
                <p class="text-xs text-slate-400">No data</p>
            @endif
        </div>
    </div>
</div>

{{-- Per-Subscription Yearly Breakdown --}}
<div class="ss-card mb-5 overflow-hidden">
    <div class="ss-card-header">
        <h2 class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
            <i class="bi bi-table text-brand-600 dark:text-brand-400"></i><span>Yearly Cost per Subscription</span>
        </h2>
    </div>

    {{-- Mobile Rows --}}
    <div class="divide-y divide-slate-100 md:hidden dark:divide-slate-800/80">
        @foreach($subscriptionYearly as $sub)
            <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $sub->name }}</div>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        @if($sub->category)
                            <span class="ss-badge" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}45;">{{ $sub->category->name }}</span>
                        @endif
                        <span class="ss-badge border border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $sub->billingCycleLabel() }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $sub->currency }} {{ number_format($sub->amount, 2) }}</span>
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <div class="text-sm font-bold whitespace-nowrap text-brand-700 dark:text-brand-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($sub->yearlyAmountIn($baseCurrency ?? 'MYR'), 2) }}/yr</div>
                    <div class="text-xs whitespace-nowrap text-emerald-600 dark:text-emerald-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($sub->monthlyAmountIn($baseCurrency ?? 'MYR'), 2) }}/mo</div>
                </div>
            </div>
        @endforeach
        @if($subscriptionYearly->isNotEmpty())
            <div class="flex items-center justify-between bg-slate-50 px-4 py-3.5 font-bold dark:bg-slate-900/60">
                <span class="text-xs tracking-wider text-slate-600 uppercase dark:text-slate-300">Total</span>
                <div class="text-right">
                    <div class="text-sm text-brand-700 dark:text-brand-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($yearlyTotal, 2) }}/yr</div>
                    <div class="text-xs text-emerald-600 dark:text-emerald-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($subscriptionYearly->sum(fn($s) => $s->monthlyAmountIn($baseCurrency ?? 'MYR')), 2) }}/mo</div>
                </div>
            </div>
        @endif
    </div>

    {{-- Desktop Table --}}
    <div class="hidden overflow-x-auto md:block">
        <table class="ss-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Subscription</th>
                    <th>Category</th>
                    <th>Cycle</th>
                    <th>Original Price</th>
                    <th>{{ $baseCurrency ?? 'MYR' }} / Month</th>
                    <th>{{ $baseCurrency ?? 'MYR' }} / Year</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subscriptionYearly as $i => $sub)
                    <tr>
                        <td class="text-slate-400">{{ $i + 1 }}</td>
                        <td class="font-semibold text-slate-900 dark:text-white">{{ $sub->name }}</td>
                        <td>
                            @if($sub->category)
                                <span class="ss-badge" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}50;">{{ $sub->category->name }}</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td><span class="ss-badge border border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $sub->billingCycleLabel() }}</span></td>
                        <td class="text-slate-600 dark:text-slate-300">{{ $sub->currency }} {{ number_format($sub->amount, 2) }}</td>
                        <td class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($sub->monthlyAmountIn($baseCurrency ?? 'MYR'), 2) }}</td>
                        <td class="font-bold text-brand-700 dark:text-brand-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($sub->yearlyAmountIn($baseCurrency ?? 'MYR'), 2) }}</td>
                    </tr>
                @endforeach
                @if($subscriptionYearly->isNotEmpty())
                    <tr class="bg-slate-50/90 font-bold dark:bg-slate-900/60">
                        <td colspan="5" class="text-right text-xs tracking-wider text-slate-600 uppercase dark:text-slate-300">Total</td>
                        <td class="text-emerald-600 dark:text-emerald-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($subscriptionYearly->sum(fn($s) => $s->monthlyAmountIn($baseCurrency ?? 'MYR')), 2) }}</td>
                        <td class="text-brand-700 dark:text-brand-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($yearlyTotal, 2) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if($subscriptionYearly->isEmpty())
        <div class="py-10 text-center text-xs text-slate-500 dark:text-slate-400">
            <i class="bi bi-inbox mb-2 block text-3xl text-slate-400"></i>
            No active subscriptions found.
            <a href="{{ route('subscriptions.create') }}" class="mt-2 block font-semibold text-brand-700 hover:text-brand-600 dark:text-brand-400">Add one!</a>
        </div>
    @endif
</div>

{{-- Cashflow Spikes & Price Creep --}}
@php
    $spikes = $intelligence['renewal_spikes'] ?? collect();
    $priceCreep = $intelligence['price_creep'] ?? ['items' => collect(), 'extra_yearly_cost' => 0];
@endphp
<div class="mb-5 grid gap-4 lg:grid-cols-2">
    <div class="ss-card">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-graph-up-arrow text-amber-500"></i><span>12-Month Cashflow Spike Forecast</span>
            </h2>
        </div>
        <div class="space-y-2.5 p-5">
            @forelse($spikes as $spike)
                <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900/50">
                    <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $spike['month_label'] }}</span>
                        <span class="ss-badge bg-amber-400 text-slate-950">{{ $spike['ratio_to_average'] }}x monthly avg — {{ $currencySymbol ?? 'RM' }} {{ number_format($spike['projected_amount'], 2) }}</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Driven by: {{ collect($spike['events'])->map(fn($e) => "{$e['name']} ({$e['cycle']})")->implode(', ') }}
                    </p>
                </div>
            @empty
                <p class="text-xs text-slate-500 dark:text-slate-400">No abnormal multi-month renewal spikes forecasted over the next 12 months.</p>
            @endforelse
        </div>
    </div>

    <div class="ss-card">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-arrow-up-right-circle text-rose-500"></i><span>Price Creep Tracker</span>
            </h2>
            @if(($priceCreep['extra_yearly_cost'] ?? 0) > 0)
                <span class="ss-badge border border-rose-500/30 bg-rose-500/12 text-rose-600 dark:text-rose-400">
                    +{{ $currencySymbol ?? 'RM' }} {{ number_format($priceCreep['extra_yearly_cost'], 2) }}/yr
                </span>
            @endif
        </div>
        <div class="divide-y divide-slate-100 p-5 pt-2 dark:divide-slate-800/80">
            @forelse($priceCreep['items'] as $hike)
                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $hike['name'] }}</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ $hike['currency'] }} {{ number_format($hike['old_amount'], 2) }} &rarr; {{ number_format($hike['new_amount'], 2) }}</span>
                            <span class="ss-badge border border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ str_replace('_', ' ', $hike['detected_via']) }}</span>
                        </div>
                    </div>
                    <span class="ss-badge bg-rose-600 text-white">+{{ number_format($hike['change_percent'], 1) }}%</span>
                </div>
            @empty
                <p class="pt-3 text-xs text-slate-500 dark:text-slate-400">No silent subscription price hikes detected yet. Price edits and AI receipt scans automatically track inflation here.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Immutable Billing Ledger --}}
<div class="ss-card overflow-hidden">
    <div class="ss-card-header">
        <div>
            <h2 class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-white">
                <i class="bi bi-journal-check text-brand-600 dark:text-brand-400"></i><span>Billing History</span>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Past charges recorded at each billing date</p>
        </div>
    </div>

    <div class="divide-y divide-slate-100 md:hidden dark:divide-slate-800/80">
        @php
            $fxHelper = app(\App\Services\FxRateService::class);
            $activeBaseCode = strtoupper((string) ($baseCurrency ?? 'MYR'));
        @endphp
        @forelse(($billingEvents ?? collect()) as $event)
            @php
                $eventCurrency = strtoupper((string) $event->currency);
                $eventBase = strtoupper((string) $event->base_currency);
                $displayBaseAmount = $eventBase === $activeBaseCode
                    ? (float) $event->amount_base
                    : $fxHelper->convert((float) $event->amount, $eventCurrency, $activeBaseCode);
            @endphp
            <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $event->subscription?->name ?? 'Removed Subscription' }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $event->billed_at?->format('M d, Y') }} &bull; {{ str_replace('_', ' ', $event->source) }}</div>
                </div>
                <div class="shrink-0 text-right">
                    <div class="text-sm font-semibold whitespace-nowrap text-emerald-600 dark:text-emerald-400">{{ $currencySymbol ?? 'RM' }} {{ number_format($displayBaseAmount, 2) }}</div>
                    <div class="text-[11px] whitespace-nowrap text-slate-500 dark:text-slate-400">{{ $eventCurrency }} {{ number_format((float) $event->amount, 2) }}</div>
                </div>
            </div>
        @empty
            <div class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">No billing ledger entries recorded yet.</div>
        @endforelse
    </div>

    <div class="hidden overflow-x-auto md:block">
        <table class="ss-table">
            <thead>
                <tr>
                    <th>Billed Date</th>
                    <th>Subscription</th>
                    <th>Original Amount</th>
                    <th>FX Rate Snapshot</th>
                    <th>Recorded Base</th>
                    <th>Source</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($billingEvents ?? collect()) as $event)
                    @php
                        $eventCurrency = strtoupper((string) $event->currency);
                        $eventBase = strtoupper((string) $event->base_currency);
                        $sameAsPreferred = $eventBase === $activeBaseCode;
                        $displayBaseAmount = $sameAsPreferred
                            ? (float) $event->amount_base
                            : $fxHelper->convert((float) $event->amount, $eventCurrency, $activeBaseCode);
                        $displayRate = $sameAsPreferred
                            ? (float) $event->fx_rate_snapshot
                            : $fxHelper->rate($eventCurrency, $activeBaseCode);
                    @endphp
                    <tr>
                        <td class="text-slate-500 dark:text-slate-400">{{ $event->billed_at?->format('M d, Y') }}</td>
                        <td class="font-semibold text-slate-900 dark:text-white">{{ $event->subscription?->name ?? 'Removed Subscription' }}</td>
                        <td class="text-slate-600 dark:text-slate-300">{{ $eventCurrency }} {{ number_format((float) $event->amount, 2) }}</td>
                        <td class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ number_format($displayRate, 4) }}</td>
                        <td class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $activeBaseCode }} {{ number_format($displayBaseAmount, 2) }}</td>
                        <td><span class="ss-badge border border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ str_replace('_', ' ', $event->source) }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                            No billing ledger entries recorded yet. Creating, renewing, or scanning a subscription receipt records an FX-snapshotted ledger entry automatically.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script defer nonce="{{ Vite::cspNonce() }}" src="/vendor/chartjs/chart.umd.min.js?v=4.4.3"></script>
<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const palette = ['#14967d','#d1a94e','#4d8bb8','#d97254','#2b8a6e','#7f8a99','#c88a2e','#e06377','#389890','#64748b'];

    function isDark() {
        return document.documentElement.getAttribute('data-bs-theme') === 'dark';
    }
    function isHighContrast() {
        return document.documentElement.classList.contains('ss-high-contrast');
    }
    function cc() {
        const dark = isDark();
        const hc = isHighContrast();
        return {
            text: hc ? (dark ? '#ffffff' : '#000000') : (dark ? '#9ba1ae' : '#555b66'),
            grid: dark ? 'rgba(255,255,255,.07)' : 'rgba(17,19,21,.07)',
            border: hc ? (dark ? '#000000' : '#ffffff') : (dark ? '#14171c' : '#ffffff'),
        };
    }

    let barChart = null, donutChart = null;

    function buildBar() {
        const c = cc();
        const ctx = document.getElementById('monthlyChart');
        if (!ctx) return;
        if (barChart) barChart.destroy();

        barChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($monthly->pluck('month')),
                datasets: [{
                    label: 'Monthly Spend ({{ $currencySymbol ?? 'RM' }})',
                    data: @json($monthly->pluck('total')),
                    backgroundColor: 'rgba(20,150,125,0.84)',
                    borderColor: '#14967d',
                    borderWidth: 1,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: ctx => ' {{ $currencySymbol ?? 'RM' }} ' + ctx.parsed.y.toFixed(2) } }
                },
                scales: {
                    x: { ticks: { color: c.text }, grid: { color: c.grid } },
                    y: {
                        beginAtZero: true,
                        ticks: { color: c.text, callback: v => '{{ $currencySymbol ?? 'RM' }} ' + v.toFixed(0) },
                        grid: { color: c.grid }
                    }
                }
            }
        });
    }

    @if($categoryBreakdown->isNotEmpty())
    const categoryCount = {{ $categoryBreakdown->count() }};
    function buildDonut() {
        const c = cc();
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
                    tooltip: { callbacks: { label: ctx => ' {{ $currencySymbol ?? 'RM' }} ' + ctx.parsed.toFixed(2) + '/yr' } }
                }
            }
        });
    }
    @endif

    buildBar();
    @if($categoryBreakdown->isNotEmpty()) buildDonut(); @endif

    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(m) {
            if (m.attributeName === 'data-bs-theme' || m.attributeName === 'class') {
                buildBar();
                @if($categoryBreakdown->isNotEmpty()) buildDonut(); @endif
            }
        });
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme', 'class'] });

    window.addEventListener('pagehide', function () {
        observer.disconnect();
        if (barChart) {
            barChart.destroy();
            barChart = null;
        }
        if (donutChart) {
            donutChart.destroy();
            donutChart = null;
        }
    });
});
</script>
@endpush
