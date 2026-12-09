<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Report – {{ now()->format('Y-m-d') }} – SubShield</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    @vite(['resources/css/app.css'])
    <style>
        .pdf-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .pdf-table th,
        .pdf-table td {
            overflow-wrap: break-word;
            word-wrap: break-word;
            vertical-align: middle;
        }
        @media print {
            @page {
                size: A4 landscape;
                margin: 8mm 10mm;
            }
            html, body {
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                overflow: visible !important;
            }
            .no-print {
                display: none !important;
            }
            .report-page {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .pdf-scroll-wrap {
                overflow: visible !important;
            }
            .print-grid-4 {
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            }
            .print-grid-12 {
                display: grid !important;
                grid-template-columns: repeat(12, minmax(0, 1fr)) !important;
            }
            .print-col-8 {
                grid-column: span 8 / span 8 !important;
            }
            .print-col-4 {
                grid-column: span 4 / span 4 !important;
            }
            .print-avoid-break {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            thead {
                display: table-header-group;
            }
            tfoot {
                display: table-row-group;
            }
            tr {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">

    {{-- Screen-only toolbar --}}
    <div class="no-print sticky top-0 z-30 bg-slate-900 px-4 py-2.5 text-white shadow-sm">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-semibold">
                <img src="/favicon.svg?v=2" width="20" height="20" alt="SubShield" class="shrink-0">
                <span>Subscription Portfolio Report</span>
                <span class="rounded-full bg-slate-700 px-2 py-0.5 text-[10px]">A4 Landscape</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="hidden text-xs text-slate-400 md:inline">Tip: Choose <strong class="text-white">"Save as PDF"</strong> with background graphics enabled.</span>
                <button type="button" id="printReportBtn" class="ss-btn-sm ss-btn-primary px-3">
                    <span>Print / Save as PDF</span>
                </button>
                <a href="{{ route('subscriptions.index') }}" class="ss-btn-sm border border-white/20 text-white hover:bg-white/10">
                    <span>&larr; Back</span>
                </a>
            </div>
        </div>
    </div>

    <div class="report-page mx-auto my-5 max-w-6xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        {{-- Branded Executive Header --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-3">
            <div class="flex items-center gap-3">
                <img src="/favicon.svg?v=2" width="38" height="38" alt="SubShield Brand Icon" class="h-9.5 w-9.5 shrink-0">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold tracking-tight text-indigo-700">SubShield</span>
                        <span class="text-slate-300">|</span>
                        <h1 class="text-base font-bold tracking-tight text-slate-900">Subscription Portfolio Report</h1>
                    </div>
                    <p class="text-[11px] text-slate-500">Concise recurring commitment summary &amp; renewal schedule</p>
                </div>
            </div>
            <div class="shrink-0 space-y-0.5 text-right text-[11px] leading-tight text-slate-600">
                <div><span class="text-slate-400">Generated:</span> <strong class="text-slate-800">{{ now()->format('M d, Y · H:i') }}</strong></div>
                <div><span class="text-slate-400">Account:</span> <strong class="text-slate-800">{{ $user->name }}</strong> ({{ $user->email }})</div>
                <div><span class="text-slate-400">Base Currency:</span> <span class="inline-block rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-indigo-500/25">{{ $baseCurrency }}</span></div>
            </div>
        </div>

        {{-- Concise 4-Column KPI Strip --}}
        <div class="print-grid-4 mb-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Active Services</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-slate-900">{{ $activeCount }} <span class="text-[11px] font-medium text-slate-500">of {{ $subscriptions->count() }}</span></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Monthly Commitment</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-indigo-700">{{ $currencySymbol }} {{ number_format($totalMonthly, 2) }}<span class="text-[10px] font-medium text-slate-500">/mo</span></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Annual Commitment</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-emerald-700">{{ $currencySymbol }} {{ number_format($totalYearly, 2) }}<span class="text-[10px] font-medium text-slate-500">/yr</span></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Average / Active Sub</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-slate-900">{{ $currencySymbol }} {{ number_format($avgMonthly, 2) }}<span class="text-[10px] font-medium text-slate-500">/mo</span></div>
            </div>
        </div>

        {{-- Aligned Subscription Schedule Table --}}
        <div class="mb-4">
            <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                Subscription Schedule &amp; {{ $baseCurrency }} Equivalents
            </h2>
            <div class="pdf-scroll-wrap overflow-x-auto">
                <table class="pdf-table min-w-[780px] border border-slate-200 text-[11px] print:min-w-0">
                    <colgroup>
                        <col style="width: 3.5%;">
                        <col style="width: 24.5%;">
                        <col style="width: 15%;">
                        <col style="width: 8.5%;">
                        <col style="width: 11.5%;">
                        <col style="width: 10.5%;">
                        <col style="width: 10.5%;">
                        <col style="width: 9.5%;">
                        <col style="width: 6.5%;">
                    </colgroup>
                    <thead class="bg-slate-100 text-[9.5px] font-bold tracking-wider text-slate-600 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-1.5 py-1.5 text-center">#</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Service</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Category</th>
                            <th class="border border-slate-200 px-1.5 py-1.5 text-center">Cycle</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-right">Original</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-right">{{ $baseCurrency }}/Mo</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-right">{{ $baseCurrency }}/Yr</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Renewal</th>
                            <th class="border border-slate-200 px-1.5 py-1.5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $i => $sub)
                            @php
                                $isInactive = $sub->status !== 'active';
                                $isTrial = (bool) $sub->is_trial;
                                $days = $sub->daysUntilRenewal();
                            @endphp
                            <tr class="{{ $isInactive ? 'bg-slate-100/80 text-slate-400' : 'odd:bg-white even:bg-slate-50/60' }}">
                                <td class="border border-slate-200 px-1.5 py-1 text-center tabular-nums text-slate-400">{{ $i + 1 }}</td>
                                <td class="border border-slate-200 px-2 py-1">
                                    <div class="truncate font-semibold text-slate-900">{{ $sub->name }}</div>
                                </td>
                                <td class="border border-slate-200 px-2 py-1">
                                    @if($sub->category)
                                        <div class="flex items-center gap-1.5">
                                            <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $sub->category->color }};"></span>
                                            <span class="truncate">{{ $sub->category->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400">Uncategorised</span>
                                    @endif
                                </td>
                                <td class="border border-slate-200 px-1.5 py-1 text-center whitespace-nowrap">{{ $sub->billingCycleLabel() }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $sub->currency }} {{ number_format((float) $sub->amount, 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono font-semibold tabular-nums whitespace-nowrap text-slate-900">{{ $currencySymbol }} {{ number_format($sub->monthlyAmountIn($baseCurrency), 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap text-slate-600">{{ $currencySymbol }} {{ number_format($sub->yearlyAmountIn($baseCurrency), 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1 whitespace-nowrap">
                                    @if($sub->next_billing_date)
                                        <span>{{ $sub->next_billing_date->format('M d, Y') }}</span>
                                        @if(!$isInactive && $days !== null && $days <= 7 && $days >= 0)
                                            <span class="ml-0.5 rounded bg-amber-300 px-1 py-0.5 text-[9px] font-bold text-slate-900">{{ $days }}d</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="border border-slate-200 px-1.5 py-1 text-center whitespace-nowrap">
                                    @if($isTrial)
                                        <span class="inline-block rounded bg-sky-100 px-1.5 py-0.5 text-[9px] font-bold text-sky-900">TRIAL</span>
                                    @elseif($sub->status === 'active')
                                        <span class="inline-block rounded bg-emerald-600 px-1.5 py-0.5 text-[9px] font-bold text-white">ACTIVE</span>
                                    @else
                                        <span class="inline-block rounded bg-slate-500 px-1.5 py-0.5 text-[9px] font-bold text-white">{{ strtoupper($sub->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="border border-slate-200 px-3 py-4 text-center text-slate-400">No subscriptions found in this portfolio.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold">
                        <tr>
                            <td colspan="5" class="border border-slate-200 px-2 py-1.5 text-[10px] text-slate-800 uppercase">Active Portfolio Total ({{ $activeCount }} services)</td>
                            <td class="border border-slate-200 px-2 py-1.5 text-right font-mono tabular-nums whitespace-nowrap text-indigo-700">{{ $currencySymbol }} {{ number_format($totalMonthly, 2) }}</td>
                            <td class="border border-slate-200 px-2 py-1.5 text-right font-mono tabular-nums whitespace-nowrap text-emerald-700">{{ $currencySymbol }} {{ number_format($totalYearly, 2) }}</td>
                            <td colspan="2" class="border border-slate-200"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Concise Category Allocation + Verification Summary --}}
        <div class="print-grid-12 print-avoid-break grid gap-4 md:grid-cols-12">
            <div class="print-col-8 md:col-span-8">
                <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                    Category Spend Allocation
                </h2>
                <div class="pdf-scroll-wrap overflow-x-auto">
                    <table class="pdf-table min-w-[520px] border border-slate-200 text-[10.5px] print:min-w-0">
                    <colgroup>
                        <col style="width: 30%;">
                        <col style="width: 10%;">
                        <col style="width: 18%;">
                        <col style="width: 18%;">
                        <col style="width: 24%;">
                    </colgroup>
                    <thead class="bg-slate-100 text-[9px] font-bold tracking-wider text-slate-600 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1 text-left">Category</th>
                            <th class="border border-slate-200 px-1.5 py-1 text-center">Plans</th>
                            <th class="border border-slate-200 px-2 py-1 text-right">Monthly</th>
                            <th class="border border-slate-200 px-2 py-1 text-right">Annual</th>
                            <th class="border border-slate-200 px-2 py-1 text-left">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categoryBreakdown as $cat)
                            <tr class="odd:bg-white even:bg-slate-50/60">
                                <td class="border border-slate-200 px-2 py-1 font-semibold">
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $cat['color'] }};"></span>
                                        <span class="truncate">{{ $cat['name'] }}</span>
                                    </div>
                                </td>
                                <td class="border border-slate-200 px-1.5 py-1 text-center tabular-nums">{{ $cat['count'] }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $currencySymbol }} {{ number_format($cat['monthly'], 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $currencySymbol }} {{ number_format($cat['yearly'], 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1">
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full" style="width: {{ $cat['share'] }}%; background-color: {{ $cat['color'] }};"></div>
                                        </div>
                                        <span class="w-9 shrink-0 text-right font-mono tabular-nums">{{ $cat['share'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>

            <div class="print-col-4 flex flex-col justify-between rounded-lg border border-slate-200 bg-slate-50/90 p-3 md:col-span-4">
                <div>
                    <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                        Report Verification
                    </h2>
                    <dl class="space-y-1 text-[10.5px] leading-snug text-slate-600">
                        <div class="flex justify-between gap-2"><dt class="text-slate-400">Platform</dt><dd class="font-semibold text-slate-800">SubShield Intelligence</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-400">FX Reference</dt><dd class="font-semibold text-slate-800">Live Daily ECB Feed</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-400">Base Currency</dt><dd class="font-semibold text-slate-800">{{ $baseCurrency }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-400">Report Hash</dt><dd class="font-mono text-[10px] font-medium text-slate-700">{{ substr(hash('sha256', $user->id . now()->toDateString()), 0, 16) }}</dd></div>
                    </dl>
                </div>
                <p class="mt-2 border-t border-slate-200 pt-2 text-[9.5px] text-slate-500">
                    Privacy-first statement · Generated directly from verified account records with zero bank credential access.
                </p>
            </div>
        </div>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        document.getElementById('printReportBtn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
