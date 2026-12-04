@extends('layouts.app')

@section('title', 'Subscriptions – SubShield')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h1 class="h4 mb-0 fw-bold">Subscriptions</h1>
    <div class="d-flex align-items-center flex-wrap gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1 shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Export subscriptions data">
                <i class="bi bi-download"></i>Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('subscriptions.export') }}">
                        <i class="bi bi-filetype-csv text-success fs-6"></i>
                        <div>
                            <div class="fw-semibold small">Export CSV</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Arranged spreadsheet table</div>
                        </div>
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('subscriptions.export_pdf') }}" target="_blank">
                        <i class="bi bi-file-earmark-pdf text-danger fs-6"></i>
                        <div>
                            <div class="fw-semibold small">Export PDF / Print</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Printable A4 landscape audit</div>
                        </div>
                    </a>
                </li>
            </ul>
        </div>
        <a href="{{ route('subscriptions.create') }}" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm">
            <i class="bi bi-plus-lg"></i>Add Subscription
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('subscriptions.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="filter_search" class="visually-hidden">Search Subscriptions</label>
                <input type="text" id="filter_search" name="search" class="form-control" placeholder="Search by name…"
                       value="{{ request('search') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="filter_status" class="visually-hidden">Filter by Status</label>
                <select id="filter_status" name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active"    {{ request('status') === 'active'    ? 'selected' : '' }}>Active</option>
                    <option value="inactive"  {{ request('status') === 'inactive'  ? 'selected' : '' }}>Inactive</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label for="filter_category_id" class="visually-hidden">Filter by Category</label>
                <select id="filter_category_id" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary" aria-label="Reset filters" title="Reset filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

{{-- Subscriptions list: Native Mobile Cards + Desktop Table --}}
<div class="d-md-none d-flex flex-column gap-2 mb-3">
    @forelse($subscriptions as $sub)
        @php $days = $sub->daysUntilRenewal(); @endphp
        <div class="mobile-sub-card p-3 shadow-sm">
            <div class="d-flex align-items-start gap-2 mb-2">
                <div class="flex-shrink-0 pt-1">
                    <x-brand-logo :subscription="$sub" :size="38" rounded="rounded-2" />
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex align-items-center gap-1 min-w-0">
                        <a href="{{ route('subscriptions.show', $sub) }}" class="fw-bold text-body text-decoration-none text-truncate">{{ $sub->name }}</a>
                        @if($sub->is_trial)
                            <span class="badge bg-warning text-dark flex-shrink-0" style="font-size: 0.66rem;"><i class="bi bi-gift me-1"></i>Trial</span>
                        @endif
                    </div>
                    @if($sub->description)
                        <div class="text-muted small text-truncate">{{ $sub->description }}</div>
                    @endif
                </div>
                <div class="text-end flex-shrink-0 ms-1">
                    <div class="fw-bold text-nowrap" style="font-size: 0.92rem;">{{ $sub->currency }} {{ number_format($sub->amount, 2) }}</div>
                    @if($sub->currency !== ($baseCurrency ?? 'MYR'))
                        <small class="text-success d-block text-nowrap" style="font-size: 0.72rem;">≈ {{ $currencySymbol ?? 'RM' }} {{ number_format($sub->effectiveAmountIn($baseCurrency ?? 'MYR'), 2) }}</small>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center flex-wrap gap-1 mb-2 pb-2 border-bottom">
                @if($sub->category)
                    <span class="badge rounded-pill" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}45; font-size: 0.7rem;">
                        {{ $sub->category->name }}
                    </span>
                @endif
                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">{{ $sub->billingCycleLabel() }}</span>
                @if($sub->status === 'active')
                    <span class="badge bg-success" style="font-size: 0.7rem;">Active</span>
                @elseif($sub->status === 'inactive')
                    <span class="badge bg-secondary" style="font-size: 0.7rem;">Inactive</span>
                @else
                    <span class="badge bg-danger" style="font-size: 0.7rem;">Cancelled</span>
                @endif
                <span class="ms-auto small text-muted text-nowrap" style="font-size: 0.74rem;">
                    <i class="bi bi-calendar-event me-1"></i>{{ $sub->next_billing_date->format('M d') }}
                    @if($days >= 0 && $days <= 7 && $sub->status === 'active')
                        <span class="badge bg-warning text-dark ms-1">{{ $days === 0 ? 'Today' : ($days === 1 ? '1d' : "{$days}d") }}</span>
                    @endif
                </span>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($sub->status === 'active')
                    <form action="{{ route('subscriptions.renew', $sub) }}" method="POST" class="flex-grow-1 m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success w-100 py-1">
                            <i class="bi bi-arrow-repeat me-1"></i>Paid
                        </button>
                    </form>
                @endif
                <a href="{{ route('subscriptions.show', $sub) }}" class="btn btn-sm btn-outline-secondary flex-grow-1 py-1">
                    <i class="bi bi-eye me-1"></i>View
                </a>
                <a href="{{ route('subscriptions.edit', $sub) }}" class="btn btn-sm btn-outline-primary flex-grow-1 py-1">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
                @if($sub->cancellation_url)
                    <a href="{{ $sub->cancellation_url }}" target="_blank" rel="noopener noreferrer"
                       class="btn btn-sm btn-outline-warning py-1 px-2" title="Direct Cancellation Page" aria-label="Cancel subscription">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                @endif
                <form action="{{ route('subscriptions.destroy', $sub) }}" method="POST" class="m-0"
                      data-confirm="Delete {{ $sub->name }}?">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete" aria-label="Delete {{ $sub->name }}">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                No subscriptions found.
                <a href="{{ route('subscriptions.create') }}" class="d-block mt-2">Add your first subscription</a>
            </div>
        </div>
    @endforelse

    @if($subscriptions->hasPages())
        <div class="mt-2 d-flex justify-content-center">
            {{ $subscriptions->links() }}
        </div>
    @endif
</div>

<div class="card border-0 shadow-sm d-none d-md-block">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Subscription</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Cycle</th>
                        <th>Next Billing</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="flex-shrink-0">
                                        <x-brand-logo :subscription="$sub" :size="34" rounded="rounded-2" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold">
                                            {{ $sub->name }}
                                            @if($sub->is_trial)
                                                <span class="badge bg-warning text-dark ms-1" style="font-size: 0.72rem;">
                                                    <i class="bi bi-gift me-1"></i>Trial
                                                </span>
                                            @endif
                                        </div>
                                        @if($sub->description)
                                            <small class="text-muted">{{ Str::limit($sub->description, 40) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($sub->category)
                                    <span class="badge rounded-pill" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}50; font-weight: 600;">
                                        {{ $sub->category->name }}
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $sub->currency }} {{ number_format($sub->amount, 2) }}</div>
                                @if($sub->currency !== ($baseCurrency ?? 'MYR'))
                                    <small class="text-success">≈ {{ $currencySymbol ?? 'RM' }} {{ number_format($sub->effectiveAmountIn($baseCurrency ?? 'MYR'), 2) }}</small>
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $sub->billingCycleLabel() }}</span></td>
                            <td>
                                {{ $sub->next_billing_date->format('M d, Y') }}
                                @php $days = $sub->daysUntilRenewal(); @endphp
                                @if($days >= 0 && $days <= 7 && $sub->status === 'active')
                                    <span class="badge bg-warning text-dark ms-1">
                                        {{ $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : "{$days}d") }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($sub->status === 'active')
                                    <span class="badge bg-success">Active</span>
                                @elseif($sub->status === 'inactive')
                                    <span class="badge bg-secondary">Inactive</span>
                                @else
                                    <span class="badge bg-danger">Cancelled</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end">
                                @if($sub->status === 'active')
                                    <form action="{{ route('subscriptions.renew', $sub) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success me-1" title="Mark as Paid & Advance Cycle">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>
                                @endif
                                @if($sub->cancellation_url)
                                    <a href="{{ $sub->cancellation_url }}" target="_blank" rel="noopener noreferrer"
                                       class="btn btn-sm btn-outline-warning me-1" title="Direct Cancellation Page">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                @endif
                                <a href="{{ route('subscriptions.show', $sub) }}"
                                   class="btn btn-sm btn-outline-secondary me-1" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('subscriptions.edit', $sub) }}"
                                   class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('subscriptions.destroy', $sub) }}" method="POST"
                                      class="d-inline"
                                      data-confirm="Delete {{ $sub->name }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No subscriptions found.
                                <a href="{{ route('subscriptions.create') }}" class="d-block mt-2">Add your first subscription</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($subscriptions->hasPages())
        <div class="card-footer border-0 py-3">
            {{ $subscriptions->links() }}
        </div>
    @endif
</div>
@endsection
