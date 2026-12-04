@props([
    'currencySymbol' => 'RM',
    'baseCurrency' => 'MYR',
    'totalMonthly' => 0,
    'totalYearly' => 0,
    'totalActive' => 0,
    'dueSoonCount' => 0,
    'budgetInfo' => null,
])

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    {{-- Monthly --}}
    <div class="ss-card flex flex-col justify-between p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Monthly</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-500/12 text-indigo-600 dark:text-indigo-400">
                <i class="bi bi-calendar-month text-sm"></i>
            </span>
        </div>
        <div class="truncate text-lg font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
            {{ $currencySymbol }} {{ number_format((float) $totalMonthly, 2) }}
        </div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">per month ({{ $baseCurrency }})</div>
        @if($budgetInfo && $budgetInfo['monthly_budget'] !== null)
            @php
                $pct = min(100, (float) $budgetInfo['utilization_percent']);
                $barClass = $budgetInfo['status'] === 'exceeded' ? 'bg-rose-500' : ($budgetInfo['status'] === 'warning' ? 'bg-amber-500' : 'bg-emerald-500');
            @endphp
            <div class="mt-2.5">
                <div class="mb-1 flex items-center justify-between gap-1 text-[11px] text-slate-500 dark:text-slate-400">
                    <span class="truncate">Cap: {{ $currencySymbol }} {{ number_format((float) $budgetInfo['monthly_budget'], 0) }}</span>
                    <span class="shrink-0 font-semibold text-slate-700 dark:text-slate-200">{{ $budgetInfo['utilization_percent'] }}%</span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                    <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $pct }}%"
                         role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Budget Utilization"></div>
                </div>
            </div>
        @endif
    </div>

    {{-- Yearly --}}
    <div class="ss-card flex flex-col justify-between p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Yearly</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400">
                <i class="bi bi-calendar-check text-sm"></i>
            </span>
        </div>
        <div class="truncate text-lg font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
            {{ $currencySymbol }} {{ number_format((float) $totalYearly, 2) }}
        </div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">per year ({{ $baseCurrency }})</div>
    </div>

    {{-- Active Subs --}}
    <div class="ss-card flex flex-col justify-between p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Active Subs</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-500/12 text-sky-600 dark:text-sky-400">
                <i class="bi bi-check2-circle text-sm"></i>
            </span>
        </div>
        <div class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">{{ $totalActive }}</div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">active plans</div>
    </div>

    {{-- Due 7 Days --}}
    <div class="ss-card flex flex-col justify-between p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="truncate text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">Due 7 Days</span>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-500/12 text-amber-600 dark:text-amber-400">
                <i class="bi bi-bell text-sm"></i>
            </span>
        </div>
        <div class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">{{ $dueSoonCount }}</div>
        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">upcoming bills</div>
    </div>
</div>
