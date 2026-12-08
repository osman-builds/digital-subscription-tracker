@extends('layouts.app')

@section('title', 'Admin Security & Operations — '.config('branding.name', 'SubShield'))

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    {{-- Header + Quick Operations --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                <i class="bi bi-shield-lock text-indigo-500"></i>
                <span>Admin Security &amp; Operations</span>
            </h1>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Platform telemetry, persistent IP/device/account ban management, FX sync, and encrypted backups.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.fx_refresh') }}" class="m-0">
                @csrf
                <button type="submit" class="ss-btn-sm ss-btn-outline-primary px-3 py-2 text-xs">
                    <i class="bi bi-currency-exchange"></i><span>Sync FX Rates</span>
                </button>
            </form>
            <form method="POST" action="{{ route('admin.backup') }}" class="m-0">
                @csrf
                <button type="submit" class="ss-btn-sm ss-btn-primary px-3 py-2 text-xs">
                    <i class="bi bi-database-lock"></i><span>Run Encrypted Backup</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Platform Metrics Grid --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="ss-card p-4">
            <div class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">Total Users</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ number_format($metrics['total_users']) }}</div>
            <div class="mt-0.5 text-[11px] text-emerald-600 dark:text-emerald-400">{{ number_format($metrics['verified_users']) }} verified</div>
        </div>
        <div class="ss-card p-4">
            <div class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">Active Subs</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-indigo-600 dark:text-indigo-400">{{ number_format($metrics['active_subscriptions']) }}</div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Tracked records</div>
        </div>
        <div class="ss-card p-4">
            <div class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">AI Scans (30d)</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-sky-600 dark:text-sky-400">{{ number_format($metrics['ai_scans_30d']) }}</div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Zero files stored</div>
        </div>
        <div class="ss-card p-4">
            <div class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">Active Bans</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($metrics['active_bans']) }}</div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">IP, device &amp; user</div>
        </div>
        <div class="ss-card col-span-2 p-4 lg:col-span-1">
            <div class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">FX Sync</div>
            <div class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{ $metrics['fx_updated_at'] ?? 'Cached / Fallback' }}</div>
            <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Brand: {{ config('branding.name') }}</div>
        </div>
    </div>

    {{-- Manual Security Ban Form --}}
    <div class="ss-card p-5">
        <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
            <i class="bi bi-slash-circle text-rose-500"></i><span>Issue Manual Security Ban</span>
        </h2>
        <form method="POST" action="{{ route('admin.bans.store') }}" class="grid gap-3 sm:grid-cols-12">
            @csrf
            <div class="sm:col-span-2">
                <label for="ban_type" class="ss-label">Target Type</label>
                <select id="ban_type" name="type" class="ss-input">
                    <option value="ip">IP Address</option>
                    <option value="user">User Email / ID</option>
                    <option value="device">Device ID</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label for="ban_value" class="ss-label">Identifier</label>
                <input id="ban_value" name="value" type="text" required placeholder="203.0.113.55 or user@mail.com" class="ss-input">
            </div>
            <div class="sm:col-span-4">
                <label for="ban_reason" class="ss-label">Reason</label>
                <input id="ban_reason" name="reason" type="text" required value="Manual administrator security ban" class="ss-input">
            </div>
            <div class="sm:col-span-1">
                <label for="ban_hours" class="ss-label">Hours</label>
                <input id="ban_hours" name="hours" type="number" min="1" max="8760" placeholder="Perm" title="Leave blank for permanent ban" class="ss-input">
            </div>
            <div class="flex items-end sm:col-span-2">
                <button type="submit" class="ss-btn ss-btn-outline-danger w-full py-2.5 text-xs">
                    <i class="bi bi-shield-x"></i><span>Ban Target</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Security Bans Table --}}
    <div class="ss-card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Recorded Security Bans (Latest 100)</h2>
            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $bans->count() }} record(s)</span>
        </div>

        @if($bans->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                <i class="bi bi-shield-check mb-2 block text-2xl text-emerald-500"></i>
                No active IP, device, or user bans recorded.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Identifier</th>
                            <th class="px-4 py-3">Scope</th>
                            <th class="px-4 py-3">Offenses</th>
                            <th class="px-4 py-3">Reason</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                        @foreach($bans as $ban)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                                <td class="px-4 py-3 font-semibold uppercase">{{ $ban->type }}</td>
                                <td class="px-4 py-3 font-mono text-[11px]">{{ $ban->identifier_label ?? substr($ban->identifier_hash, 0, 12) }}</td>
                                <td class="px-4 py-3">
                                    @if($ban->is_permanent)
                                        <span class="ss-badge bg-rose-500/15 text-rose-700 dark:text-rose-300">Permanent</span>
                                    @elseif($ban->isActive())
                                        <span class="ss-badge bg-amber-500/15 text-amber-800 dark:text-amber-300">Until {{ $ban->banned_until?->format('M d, H:i') }}</span>
                                    @else
                                        <span class="ss-badge bg-slate-500/15 text-slate-600 dark:text-slate-400">Expired</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ $ban->offense_count }}</td>
                                <td class="max-w-xs truncate px-4 py-3 text-slate-600 dark:text-slate-300" title="{{ $ban->reason }}">{{ $ban->reason }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.bans.destroy', $ban) }}" data-confirm="Remove this security ban and restore access?" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ss-btn-sm ss-btn-secondary px-2.5 py-1 text-[11px]">
                                            <i class="bi bi-unlock"></i><span>Unban</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
