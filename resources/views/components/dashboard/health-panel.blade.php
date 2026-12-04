@props(['intelligence' => []])

@php
    $healthScore = (int) ($intelligence['health_score'] ?? 100);
    $healthGrade = $intelligence['health_grade'] ?? 'Excellent';
    $healthTone = $healthScore >= 85
        ? ['text' => 'text-emerald-600 dark:text-emerald-400', 'bar' => 'bg-emerald-500', 'badge' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30']
        : ($healthScore >= 70
            ? ['text' => 'text-indigo-600 dark:text-indigo-400', 'bar' => 'bg-indigo-500', 'badge' => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border-indigo-500/30']
            : ($healthScore >= 50
                ? ['text' => 'text-amber-600 dark:text-amber-400', 'bar' => 'bg-amber-500', 'badge' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30']
                : ['text' => 'text-rose-600 dark:text-rose-400', 'bar' => 'bg-rose-500', 'badge' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30']));
    $alerts = $intelligence['alerts'] ?? collect();
    $overlaps = $intelligence['category_overlaps'] ?? collect();
    $spikes = $intelligence['renewal_spikes'] ?? collect();
@endphp

<div class="mb-5 grid gap-4 lg:grid-cols-12">
    {{-- Health Score Card --}}
    <div class="ss-card flex flex-col lg:col-span-4">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-shield-check text-indigo-500"></i><span>Optimization Score</span>
            </h2>
            <span class="ss-badge border {{ $healthTone['badge'] }}">{{ $healthGrade }}</span>
        </div>
        <div class="flex flex-1 flex-col justify-between p-5">
            <div>
                <div class="mb-2 flex items-baseline gap-1.5">
                    <span class="text-4xl font-extrabold tracking-tight {{ $healthTone['text'] }}">{{ $healthScore }}</span>
                    <span class="text-xs font-medium text-slate-400">/ 100</span>
                </div>
                <div class="mb-4 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                    <div class="h-full rounded-full {{ $healthTone['bar'] }}" style="width: {{ $healthScore }}%"
                         role="progressbar" aria-valuenow="{{ $healthScore }}" aria-valuemin="0" aria-valuemax="100" aria-label="Health Score"></div>
                </div>
                @if(!empty($intelligence['score_factors']))
                    <ul class="mb-3 space-y-1.5 text-xs">
                        @foreach($intelligence['score_factors'] as $factor)
                            <li class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                                <span class="min-w-0 truncate"><i class="bi bi-dot"></i>{{ $factor['label'] }}</span>
                                <span class="shrink-0 font-semibold text-rose-500">{{ $factor['impact'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">
                        <i class="bi bi-check-circle mr-1 text-emerald-500"></i>Zero budget breaches, trial shocks, or redundant plans detected.
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs font-semibold dark:border-slate-800">
                <a href="{{ route('settings.index') }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Configure Budget Cap</a>
                <a href="{{ route('expenditure.index') }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Spike Forecast <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>

    {{-- Proactive Financial Insights --}}
    <div class="ss-card flex flex-col overflow-hidden lg:col-span-8">
        <div class="ss-card-header">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <i class="bi bi-lightbulb text-amber-500"></i><span>Proactive Financial Insights</span>
            </h2>
            <div class="flex flex-wrap gap-1.5">
                @if($overlaps->isNotEmpty())
                    <span class="ss-badge border border-sky-500/30 bg-sky-500/12 text-sky-700 dark:text-sky-300">{{ $overlaps->count() }} Overlap(s)</span>
                @endif
                @if($spikes->isNotEmpty())
                    <span class="ss-badge border border-amber-500/30 bg-amber-500/12 text-amber-700 dark:text-amber-300">{{ $spikes->count() }} Cashflow Spike(s)</span>
                @endif
            </div>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
            @forelse($alerts as $alert)
                @php
                    $sevBadge = match($alert->severity) {
                        'critical' => 'border-rose-500/30 bg-rose-500/12 text-rose-700 dark:text-rose-300',
                        'warning' => 'border-amber-500/30 bg-amber-500/12 text-amber-700 dark:text-amber-300',
                        default => 'border-sky-500/30 bg-sky-500/12 text-sky-700 dark:text-sky-300',
                    };
                @endphp
                <div class="flex items-start justify-between gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <div class="mb-1 flex flex-wrap items-center gap-2">
                            <span class="ss-badge border text-[10px] uppercase {{ $sevBadge }}">{{ $alert->severity }}</span>
                            <span class="text-xs font-semibold text-slate-900 dark:text-white">{{ $alert->title }}</span>
                        </div>
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ $alert->message }}</p>
                    </div>
                    @if($alert->id)
                        <form action="{{ route('insights.dismiss', $alert) }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit" title="Dismiss insight" aria-label="Dismiss insight"
                                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200 cursor-pointer">
                                <i class="bi bi-x-lg text-xs"></i>
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="px-4 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                    <i class="bi bi-stars mb-1.5 block text-2xl text-emerald-500"></i>
                    All clear — no active price hikes, budget breaches, or trial shocks right now.
                </div>
            @endforelse
        </div>
    </div>
</div>
