<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenditure Report {{ $year }} – {{ now()->format('Y-m-d') }} – SubShield</title>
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
            .print-col-7 {
                grid-column: span 7 / span 7 !important;
            }
            .print-col-5 {
                grid-column: span 5 / span 5 !important;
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
                <span>Annual Expenditure Report ({{ $year }})</span>
                <span class="rounded-full bg-slate-700 px-2 py-0.5 text-[10px]">A4 Landscape</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="hidden text-xs text-slate-400 md:inline">Tip: Choose <strong class="text-white">"Save as PDF"</strong> with background graphics enabled.</span>
                <button type="button" id="printReportBtn" class="ss-btn-sm ss-btn-primary px-3">
                    <span>Print / Save as PDF</span>
                </button>
                <a href="{{ route('expenditure.index', ['year' => $year]) }}" class="ss-btn-sm border border-white/20 text-white hover:bg-white/10">
                    <span>&larr; Back</span>
                </a>
            </div>
        </div>
    </div>

    @php
        $monthlyList = collect($monthly)->values();
        $firstHalf = $monthlyList->slice(0, 6)->values();
        $secondHalf = $monthlyList->slice(6, 6)->values();
    @endphp

    <div class="report-page mx-auto my-5 max-w-6xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        {{-- Branded Executive Header --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-3">
            <div class="flex items-center gap-3">
                <img src="/favicon.svg?v=2" width="38" height="38" alt="SubShield Brand Icon" class="h-9.5 w-9.5 shrink-0">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold tracking-tight text-indigo-700">SubShield</span>
                        <span class="text-slate-300">|</span>
                        <h1 class="text-base font-bold tracking-tight text-slate-900">Annual Expenditure &amp; Billing Audit ({{ $year }})</h1>
                    </div>
                    <p class="text-[11px] text-slate-500">Concise monthly spend summary, category distribution, and FX-snapshotted ledger</p>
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
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Yearly Total ({{ $year }})</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-indigo-700">{{ $currencySymbol }} {{ number_format($yearlyTotal, 2) }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Average Monthly</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-slate-900">{{ $currencySymbol }} {{ number_format($yearlyTotal / 12, 2) }}<span class="text-[10px] font-medium text-slate-500">/mo</span></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Average Weekly</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-slate-900">{{ $currencySymbol }} {{ number_format($yearlyTotal / 52, 2) }}<span class="text-[10px] font-medium text-slate-500">/wk</span></div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50/90 px-3 py-2">
                <div class="text-[9px] font-bold tracking-wider text-slate-500 uppercase">Average Daily</div>
                <div class="mt-0.5 text-base font-extrabold tabular-nums text-slate-900">{{ $currencySymbol }} {{ number_format($yearlyTotal / 365, 2) }}<span class="text-[10px] font-medium text-slate-500">/day</span></div>
            </div>
        </div>

        {{-- Compact Side-by-Side Analytics: 2x6 Monthly Breakdown + Category Distribution --}}
        <div class="print-grid-12 print-avoid-break mb-4 grid gap-4 md:grid-cols-12">
            <div class="print-col-7 md:col-span-7">
                <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                    Monthly Spend Breakdown ({{ $year }})
                </h2>
                <div class="pdf-scroll-wrap overflow-x-auto">
                    <table class="pdf-table min-w-[520px] border border-slate-200 text-[10.5px] print:min-w-0">
                    <colgroup>
                        <col style="width: 14%;">
                        <col style="width: 24%;">
                        <col style="width: 12%;">
                        <col style="width: 14%;">
                        <col style="width: 24%;">
                        <col style="width: 12%;">
                    </colgroup>
                    <thead class="bg-slate-100 text-[9px] font-bold tracking-wider text-slate-600 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1 text-left">H1</th>
                            <th class="border border-slate-200 px-2 py-1 text-right">Spend</th>
                            <th class="border border-slate-200 px-1.5 py-1 text-right">Share</th>
                            <th class="border border-slate-200 px-2 py-1 text-left">H2</th>
                            <th class="border border-slate-200 px-2 py-1 text-right">Spend</th>
                            <th class="border border-slate-200 px-1.5 py-1 text-right">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for($row = 0; $row < 6; $row++)
                            @php
                                $m1 = $firstHalf->get($row);
                                $m2 = $secondHalf->get($row);
                                $s1 = ($m1 && $yearlyTotal > 0) ? round(($m1['total'] / $yearlyTotal) * 100, 1) : 0.0;
                                $s2 = ($m2 && $yearlyTotal > 0) ? round(($m2['total'] / $yearlyTotal) * 100, 1) : 0.0;
                            @endphp
                            <tr class="odd:bg-white even:bg-slate-50/60">
                                <td class="border border-slate-200 px-2 py-1 font-semibold">{{ $m1['month'] ?? '—' }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $m1 ? $currencySymbol.' '.number_format($m1['total'], 2) : '—' }}</td>
                                <td class="border border-slate-200 px-1.5 py-1 text-right font-mono tabular-nums text-slate-500">{{ $m1 ? $s1.'%' : '—' }}</td>
                                <td class="border border-slate-200 px-2 py-1 font-semibold">{{ $m2['month'] ?? '—' }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $m2 ? $currencySymbol.' '.number_format($m2['total'], 2) : '—' }}</td>
                                <td class="border border-slate-200 px-1.5 py-1 text-right font-mono tabular-nums text-slate-500">{{ $m2 ? $s2.'%' : '—' }}</td>
                            </tr>
                        @endfor
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold">
                        <tr>
                            <td colspan="4" class="border border-slate-200 px-2 py-1 text-[10px] text-slate-800 uppercase">Full Year Total (12 Months)</td>
                            <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap text-indigo-700">{{ $currencySymbol }} {{ number_format($yearlyTotal, 2) }}</td>
                            <td class="border border-slate-200 px-1.5 py-1 text-right font-mono tabular-nums">100%</td>
                        </tr>
                    </tfoot>
                </table>
                </div>
            </div>

            <div class="print-col-5 md:col-span-5">
                <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                    Yearly Category Distribution
                </h2>
                <div class="pdf-scroll-wrap overflow-x-auto">
                    <table class="pdf-table min-w-[340px] border border-slate-200 text-[10.5px] print:min-w-0">
                    <colgroup>
                        <col style="width: 38%;">
                        <col style="width: 28%;">
                        <col style="width: 34%;">
                    </colgroup>
                    <thead class="bg-slate-100 text-[9px] font-bold tracking-wider text-slate-600 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2 py-1 text-left">Category</th>
                            <th class="border border-slate-200 px-2 py-1 text-right">Annual</th>
                            <th class="border border-slate-200 px-2 py-1 text-left">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $categoryTotalSum = (float) collect($categoryBreakdown)->sum(); @endphp
                        @forelse($categoryBreakdown as $catName => $catTotal)
                            @php $catShare = $categoryTotalSum > 0 ? round(($catTotal / $categoryTotalSum) * 100, 1) : 0; @endphp
                            <tr class="odd:bg-white even:bg-slate-50/60">
                                <td class="border border-slate-200 px-2 py-1 font-semibold"><div class="truncate">{{ $catName }}</div></td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $currencySymbol }} {{ number_format($catTotal, 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1">
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $catShare }}%;"></div>
                                        </div>
                                        <span class="w-9 shrink-0 text-right font-mono tabular-nums">{{ $catShare }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="border border-slate-200 px-3 py-3 text-center text-slate-400">No category data available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        {{-- Aligned Annual Cost per Subscription --}}
        <div class="mb-4">
            <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                Annual Commitment per Subscription
            </h2>
            <div class="pdf-scroll-wrap overflow-x-auto">
                <table class="pdf-table min-w-[780px] border border-slate-200 text-[11px] print:min-w-0">
                    <colgroup>
                        <col style="width: 4%;">
                        <col style="width: 28%;">
                        <col style="width: 18%;">
                        <col style="width: 11%;">
                        <col style="width: 13%;">
                        <col style="width: 13%;">
                        <col style="width: 13%;">
                    </colgroup>
                    <thead class="bg-slate-100 text-[9.5px] font-bold tracking-wider text-slate-600 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-1.5 py-1.5 text-center">#</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Subscription</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-left">Category</th>
                            <th class="border border-slate-200 px-1.5 py-1.5 text-center">Cycle</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-right">Original</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-right">{{ $baseCurrency }}/Mo</th>
                            <th class="border border-slate-200 px-2 py-1.5 text-right">{{ $baseCurrency }}/Yr</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptionYearly as $i => $sub)
                            <tr class="odd:bg-white even:bg-slate-50/60">
                                <td class="border border-slate-200 px-1.5 py-1 text-center tabular-nums text-slate-400">{{ $i + 1 }}</td>
                                <td class="border border-slate-200 px-2 py-1 font-semibold text-slate-900"><div class="truncate">{{ $sub->name }}</div></td>
                                <td class="border border-slate-200 px-2 py-1"><div class="truncate">{{ $sub->category->name ?? 'Uncategorised' }}</div></td>
                                <td class="border border-slate-200 px-1.5 py-1 text-center whitespace-nowrap">{{ $sub->billingCycleLabel() }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $sub->currency }} {{ number_format((float) $sub->amount, 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $currencySymbol }} {{ number_format($sub->monthlyAmountIn($baseCurrency), 2) }}</td>
                                <td class="border border-slate-200 px-2 py-1 text-right font-mono font-semibold tabular-nums whitespace-nowrap text-slate-900">{{ $currencySymbol }} {{ number_format($sub->yearlyAmountIn($baseCurrency), 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="border border-slate-200 px-3 py-4 text-center text-slate-400">No active subscriptions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Compact Recent Billing Ledger --}}
        @if($billingEvents->isNotEmpty())
            <div class="mb-3">
                <h2 class="mb-1.5 text-[11px] font-bold tracking-wide text-slate-800 uppercase">
                    Recent Billing Ledger Events (FX Snapshots)
                </h2>
                <div class="pdf-scroll-wrap overflow-x-auto">
                    <table class="pdf-table min-w-[780px] border border-slate-200 text-[10.5px] print:min-w-0">
                        <colgroup>
                            <col style="width: 13%;">
                            <col style="width: 27%;">
                            <col style="width: 15%;">
                            <col style="width: 13%;">
                            <col style="width: 17%;">
                            <col style="width: 15%;">
                        </colgroup>
                        <thead class="bg-slate-100 text-[9px] font-bold tracking-wider text-slate-600 uppercase">
                            <tr>
                                <th class="border border-slate-200 px-2 py-1 text-left">Billed Date</th>
                                <th class="border border-slate-200 px-2 py-1 text-left">Subscription</th>
                                <th class="border border-slate-200 px-2 py-1 text-right">Original</th>
                                <th class="border border-slate-200 px-2 py-1 text-right">FX Rate</th>
                                <th class="border border-slate-200 px-2 py-1 text-right">Base ({{ $baseCurrency }})</th>
                                <th class="border border-slate-200 px-2 py-1 text-left">Source</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($billingEvents->take(12) as $ev)
                                <tr class="odd:bg-white even:bg-slate-50/60">
                                    <td class="border border-slate-200 px-2 py-1 whitespace-nowrap text-slate-500">{{ $ev->billed_at?->format('M d, Y') }}</td>
                                    <td class="border border-slate-200 px-2 py-1 font-semibold"><div class="truncate">{{ $ev->subscription?->name ?? 'Subscription' }}</div></td>
                                    <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ $ev->currency }} {{ number_format((float) $ev->amount, 2) }}</td>
                                    <td class="border border-slate-200 px-2 py-1 text-right font-mono tabular-nums whitespace-nowrap">{{ number_format((float) $ev->fx_rate_snapshot, 4) }}</td>
                                    <td class="border border-slate-200 px-2 py-1 text-right font-mono font-semibold tabular-nums whitespace-nowrap text-emerald-700">{{ $ev->base_currency }} {{ number_format((float) $ev->amount_base, 2) }}</td>
                                    <td class="border border-slate-200 px-2 py-1 whitespace-nowrap"><span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[9.5px]">{{ str_replace('_', ' ', $ev->source) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-[9.5px] text-slate-500">
            <span>SubShield · Proactive Subscription Defense &amp; Financial Intelligence</span>
            <span class="font-mono">Report Hash: {{ substr(hash('sha256', $user->id . $year . now()->toDateString()), 0, 16) }}</span>
        </div>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        document.getElementById('printReportBtn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
