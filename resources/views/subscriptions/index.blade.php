@extends('layouts.app')

@section('title', 'Subscriptions – SubShield')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Subscriptions</h1>
    <div class="mx-auto flex w-full max-w-sm items-center justify-center gap-2 sm:mx-0 sm:w-auto sm:max-w-none sm:justify-end">
        {{-- Native Accessible Export Dropdown --}}
        <details data-ss-dropdown class="relative flex-1 sm:flex-none">
            <summary title="Export subscriptions data" class="ss-btn ss-btn-secondary w-full list-none py-2 text-xs sm:w-auto">
                <i class="bi bi-download"></i><span>Export</span><i class="bi bi-chevron-down text-[10px]"></i>
            </summary>
            <div class="absolute left-0 z-30 mt-1.5 w-56 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-[#e2dfd5] bg-white py-1 shadow-xl sm:left-auto sm:right-0 sm:w-60 dark:border-surface-700 dark:bg-surface-850">
                <a href="{{ route('subscriptions.export') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/70">
                    <i class="bi bi-filetype-csv text-lg text-emerald-500"></i>
                    <div>
                        <div class="text-xs font-semibold text-slate-900 dark:text-white">Export CSV</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Arranged spreadsheet table</div>
                    </div>
                </a>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                <a href="{{ route('subscriptions.export_pdf') }}" target="_blank"
                   class="flex items-center gap-3 px-3.5 py-2.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/70">
                    <i class="bi bi-file-earmark-pdf text-lg text-rose-500"></i>
                    <div>
                        <div class="text-xs font-semibold text-slate-900 dark:text-white">Export PDF / Print</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Printable A4 landscape audit</div>
                    </div>
                </a>
            </div>
        </details>

        <a href="{{ route('subscriptions.create') }}" class="ss-btn ss-btn-primary flex-1 py-2 text-xs whitespace-nowrap sm:flex-none">
            <i class="bi bi-plus-lg"></i><span>Add Subscription</span>
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="ss-card mb-4 p-3 sm:mb-5 sm:p-4">
    <form method="GET" action="{{ route('subscriptions.index') }}" class="grid grid-cols-2 gap-2 sm:gap-2.5 md:grid-cols-12">
        <div class="col-span-2 md:col-span-4">
            <label for="filter_search" class="sr-only">Search Subscriptions</label>
            <input type="text" id="filter_search" name="search" placeholder="Search by name…"
                   value="{{ request('search') }}" class="ss-input py-2">
        </div>
        <div class="col-span-1 md:col-span-3">
            <label for="filter_status" class="sr-only">Filter by Status</label>
            <select id="filter_status" name="status" class="ss-select py-2">
                <option value="">All Statuses</option>
                <option value="active"    {{ request('status') === 'active'    ? 'selected' : '' }}>Active</option>
                <option value="inactive"  {{ request('status') === 'inactive'  ? 'selected' : '' }}>Inactive</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <div class="col-span-1 md:col-span-3">
            <label for="filter_category_id" class="sr-only">Filter by Category</label>
            <select id="filter_category_id" name="category_id" class="ss-select py-2">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2 flex gap-2 md:col-span-2">
            <button type="submit" class="ss-btn ss-btn-primary flex-1 py-2 text-xs">
                <i class="bi bi-search"></i><span>Filter</span>
            </button>
            <a href="{{ route('subscriptions.index') }}" class="ss-btn ss-btn-secondary px-3 py-2 text-xs" aria-label="Reset filters" title="Reset filters">
                <i class="bi bi-x-lg"></i>
            </a>
        </div>
    </form>
</div>

{{-- Mobile Native Cards --}}
<div class="mb-4 flex flex-col gap-3 md:hidden">
    @forelse($subscriptions as $sub)
        @php $days = $sub->daysUntilRenewal(); @endphp
        <div class="mobile-sub-card p-3.5">
            <div class="mb-2.5 flex items-start gap-2.5">
                <div class="shrink-0 pt-0.5">
                    <x-brand-logo :subscription="$sub" :size="38" rounded="rounded-xl" />
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex min-w-0 items-center gap-1.5">
                        <a href="{{ route('subscriptions.show', $sub) }}" class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ $sub->name }}</a>
                        @if($sub->is_trial)
                            <span class="ss-badge shrink-0 bg-amber-400 text-slate-950"><i class="bi bi-gift"></i>Trial</span>
                        @endif
                    </div>
                    @if($sub->description)
                        <div class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ $sub->description }}</div>
                    @endif
                </div>
                <div class="ml-1 shrink-0 text-right">
                    <div class="text-sm font-bold whitespace-nowrap text-slate-900 dark:text-white">{{ strtoupper((string) $sub->currency) }} {{ number_format($sub->amount, 2) }}</div>
                    @if(strtoupper((string) $sub->currency) !== strtoupper((string) ($baseCurrency ?? 'MYR')))
                        <div class="text-[11px] font-medium whitespace-nowrap text-emerald-600 dark:text-emerald-400">
                            ≈ {{ $currencySymbol ?? 'RM' }} {{ number_format($sub->effectiveAmountIn($baseCurrency ?? 'MYR'), 2) }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="mb-2.5 flex flex-wrap items-center gap-1.5 border-b border-slate-100 pb-2.5 dark:border-slate-800/80">
                @if($sub->category)
                    <span class="ss-badge" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}45;">
                        {{ $sub->category->name }}
                    </span>
                @endif
                <span class="ss-badge border border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $sub->billingCycleLabel() }}</span>
                @if($sub->status === 'active')
                    <span class="ss-badge bg-emerald-600 text-white">Active</span>
                @elseif($sub->status === 'inactive')
                    <span class="ss-badge bg-slate-500 text-white">Inactive</span>
                @else
                    <span class="ss-badge bg-rose-600 text-white">Cancelled</span>
                @endif
                <span class="ml-auto flex items-center gap-1 text-xs whitespace-nowrap text-slate-500 dark:text-slate-400">
                    <i class="bi bi-calendar-event"></i>{{ $sub->next_billing_date->format('M d') }}
                    @if($days >= 0 && $days <= 7 && $sub->status === 'active')
                        <span class="ss-badge ml-0.5 bg-amber-400 text-slate-950">{{ $days === 0 ? 'Today' : ($days === 1 ? '1d' : "{$days}d") }}</span>
                    @endif
                </span>
            </div>

            <div class="mx-auto flex w-full max-w-sm items-center justify-center gap-1.5">
                @if($sub->status === 'active')
                    <form action="{{ route('subscriptions.renew', $sub) }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="ss-btn-sm ss-btn-success w-full py-1.5">
                            <i class="bi bi-arrow-repeat"></i><span>Paid</span>
                        </button>
                    </form>
                @endif
                <a href="{{ route('subscriptions.show', $sub) }}" class="ss-btn-sm ss-btn-secondary flex-1 py-1.5">
                    <i class="bi bi-eye"></i><span>View</span>
                </a>
                <a href="{{ route('subscriptions.edit', $sub) }}" class="ss-btn-sm ss-btn-outline-primary flex-1 py-1.5">
                    <i class="bi bi-pencil"></i><span>Edit</span>
                </a>
                @if($sub->cancellation_url)
                    <a href="{{ $sub->cancellation_url }}" target="_blank" rel="noopener noreferrer"
                       class="ss-btn-sm ss-btn-outline-warning px-2.5 py-1.5" title="Direct Cancellation Page" aria-label="Cancel subscription">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                @endif
                <form action="{{ route('subscriptions.destroy', $sub) }}" method="POST" data-confirm="Delete {{ $sub->name }}?">
                    @csrf @method('DELETE')
                    <button type="submit" class="ss-btn-sm ss-btn-outline-danger px-2.5 py-1.5" title="Delete" aria-label="Delete {{ $sub->name }}">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="ss-card py-12 text-center text-xs text-slate-500 dark:text-slate-400">
            <i class="bi bi-inbox mb-2 block text-3xl text-slate-400"></i>
            No subscriptions found.
            <a href="{{ route('subscriptions.create') }}" class="mt-2 block font-semibold text-brand-700 hover:text-brand-600 dark:text-brand-400">Add your first subscription</a>
        </div>
    @endforelse

    @if($subscriptions->hasPages())
        <div class="mt-2">{{ $subscriptions->links() }}</div>
    @endif
</div>

{{-- Desktop Table --}}
<div class="ss-card hidden overflow-hidden md:block">
    <div class="overflow-x-auto">
        <table class="ss-table">
            <thead>
                <tr>
                    <th>Subscription</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Cycle</th>
                    <th>Next Billing</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscriptions as $sub)
                    @php $days = $sub->daysUntilRenewal(); @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <x-brand-logo :subscription="$sub" :size="34" rounded="rounded-lg" />
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 font-semibold text-slate-900 dark:text-white">
                                        <span>{{ $sub->name }}</span>
                                        @if($sub->is_trial)
                                            <span class="ss-badge bg-amber-400 text-slate-950"><i class="bi bi-gift"></i>Trial</span>
                                        @endif
                                    </div>
                                    @if($sub->description)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ Str::limit($sub->description, 42) }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($sub->category)
                                <span class="ss-badge" style="background: {{ $sub->category->color }}20; color: {{ $sub->category->color }}; border: 1px solid {{ $sub->category->color }}50;">
                                    {{ $sub->category->name }}
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="font-semibold text-slate-900 dark:text-white">{{ strtoupper((string) $sub->currency) }} {{ number_format($sub->amount, 2) }}</div>
                            @if(strtoupper((string) $sub->currency) !== strtoupper((string) ($baseCurrency ?? 'MYR')))
                                <div class="text-xs text-emerald-600 dark:text-emerald-400">≈ {{ $currencySymbol ?? 'RM' }} {{ number_format($sub->effectiveAmountIn($baseCurrency ?? 'MYR'), 2) }}</div>
                            @endif
                        </td>
                        <td><span class="ss-badge border border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $sub->billingCycleLabel() }}</span></td>
                        <td class="text-slate-600 dark:text-slate-300">
                            {{ $sub->next_billing_date->format('M d, Y') }}
                            @if($days >= 0 && $days <= 7 && $sub->status === 'active')
                                <span class="ss-badge ml-1 bg-amber-400 text-slate-950">
                                    {{ $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : "{$days}d") }}
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($sub->status === 'active')
                                <span class="ss-badge bg-emerald-600 text-white">Active</span>
                            @elseif($sub->status === 'inactive')
                                <span class="ss-badge bg-slate-500 text-white">Inactive</span>
                            @else
                                <span class="ss-badge bg-rose-600 text-white">Cancelled</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="inline-flex items-center gap-1">
                                @if($sub->status === 'active')
                                    <form action="{{ route('subscriptions.renew', $sub) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="ss-btn-sm ss-btn-success px-2" title="Mark as Paid & Advance Cycle" aria-label="Mark {{ $sub->name }} as paid and advance cycle"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                @endif
                                @if($sub->cancellation_url)
                                    <a href="{{ $sub->cancellation_url }}" target="_blank" rel="noopener noreferrer" class="ss-btn-sm ss-btn-outline-warning px-2" title="Direct Cancellation Page" aria-label="Open cancellation page for {{ $sub->name }}"><i class="bi bi-box-arrow-up-right"></i></a>
                                @endif
                                <a href="{{ route('subscriptions.show', $sub) }}" class="ss-btn-sm ss-btn-secondary px-2" title="View" aria-label="View {{ $sub->name }}"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('subscriptions.edit', $sub) }}" class="ss-btn-sm ss-btn-outline-primary px-2" title="Edit" aria-label="Edit {{ $sub->name }}"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('subscriptions.destroy', $sub) }}" method="POST" class="inline" data-confirm="Delete {{ $sub->name }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ss-btn-sm ss-btn-outline-danger px-2" title="Delete" aria-label="Delete {{ $sub->name }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                            <i class="bi bi-inbox mb-2 block text-3xl text-slate-400"></i>
                            No subscriptions found.
                            <a href="{{ route('subscriptions.create') }}" class="mt-2 block font-semibold text-brand-700 hover:text-brand-600 dark:text-brand-400">Add your first subscription</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($subscriptions->hasPages())
        <div class="border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">{{ $subscriptions->links() }}</div>
    @endif
</div>
@endsection
