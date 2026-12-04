@props([
    'currencySymbol' => 'RM',
    'baseCurrency' => 'MYR',
    'totalMonthly' => 0,
    'totalYearly' => 0,
    'totalActive' => 0,
    'dueSoonCount' => 0,
    'budgetInfo' => null,
])

<div class="row g-2 g-md-3 mb-3 mb-md-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                    <span class="text-muted fw-semibold text-truncate" style="font-size: 0.72rem; letter-spacing: 0.03em;">MONTHLY</span>
                    <span class="bg-primary bg-opacity-10 text-primary rounded-2 p-1 p-md-2 flex-shrink-0"><i class="bi bi-calendar-month fs-6 fs-md-5"></i></span>
                </div>
                <div class="fs-5 fs-md-3 fw-bold mb-0 text-truncate">{{ $currencySymbol }} {{ number_format((float) $totalMonthly, 2) }}</div>
                <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;">per month ({{ $baseCurrency }})</small>
                @if($budgetInfo && $budgetInfo['monthly_budget'] !== null)
                    @php
                        $pct = min(100, (float) $budgetInfo['utilization_percent']);
                        $barClass = $budgetInfo['status'] === 'exceeded' ? 'bg-danger' : ($budgetInfo['status'] === 'warning' ? 'bg-warning' : 'bg-success');
                    @endphp
                    <div class="mt-2">
                        <div class="d-flex justify-content-between small text-muted mb-1" style="font-size: 0.7rem;">
                            <span class="text-truncate">Cap: {{ $currencySymbol }} {{ number_format((float) $budgetInfo['monthly_budget'], 0) }}</span>
                            <span class="fw-semibold ms-1">{{ $budgetInfo['utilization_percent'] }}%</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar {{ $barClass }}" style="width: {{ $pct }}%"
                                 aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Budget Utilization"></div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                    <span class="text-muted fw-semibold text-truncate" style="font-size: 0.72rem; letter-spacing: 0.03em;">YEARLY</span>
                    <span class="bg-success bg-opacity-10 text-success rounded-2 p-1 p-md-2 flex-shrink-0"><i class="bi bi-calendar-check fs-6 fs-md-5"></i></span>
                </div>
                <div class="fs-5 fs-md-3 fw-bold mb-0 text-truncate">{{ $currencySymbol }} {{ number_format((float) $totalYearly, 2) }}</div>
                <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;">per year ({{ $baseCurrency }})</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                    <span class="text-muted fw-semibold text-truncate" style="font-size: 0.72rem; letter-spacing: 0.03em;">ACTIVE SUBS</span>
                    <span class="bg-info bg-opacity-10 text-info rounded-2 p-1 p-md-2 flex-shrink-0"><i class="bi bi-check2-circle fs-6 fs-md-5"></i></span>
                </div>
                <div class="fs-5 fs-md-3 fw-bold mb-0">{{ $totalActive }}</div>
                <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;">active plans</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                    <span class="text-muted fw-semibold text-truncate" style="font-size: 0.72rem; letter-spacing: 0.03em;">DUE 7 DAYS</span>
                    <span class="bg-warning bg-opacity-10 text-warning rounded-2 p-1 p-md-2 flex-shrink-0"><i class="bi bi-bell fs-6 fs-md-5"></i></span>
                </div>
                <div class="fs-5 fs-md-3 fw-bold mb-0">{{ $dueSoonCount }}</div>
                <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;">upcoming bills</small>
            </div>
        </div>
    </div>
</div>
