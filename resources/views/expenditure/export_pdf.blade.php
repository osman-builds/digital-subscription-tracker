<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenditure Report {{ $year }} – {{ now()->format('Y-m-d') }} – SubShield</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3Jxw4gZQcNoSCxCIFNJVCx7/D55/wXsrNIRANwdD" crossorigin="anonymous">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .report-page { box-shadow: none !important; border: none !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
            @page { size: A4 landscape; margin: 10mm 12mm; }
            tr { page-break-inside: avoid !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    {{-- Screen-only toolbar --}}
    <div class="no-print sticky top-0 z-30 bg-slate-900 px-4 py-2.5 text-white shadow-sm">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-semibold">
                <i class="bi bi-file-earmark-pdf text-base text-rose-400"></i>
                <span>Annual Expenditure PDF Report ({{ $year }})</span>
                <span class="rounded-full bg-slate-700 px-2 py-0.5 text-[10px]">A4 Landscape Layout</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="hidden text-xs text-slate-400 md:inline">Tip: In the print dialog, select <strong class="text-white">"Save as PDF"</strong> as Destination.</span>
                <button type="button" id="printReportBtn" class="ss-btn-sm ss-btn-primary px-3">
                    <i class="bi bi-printer-fill"></i><span>Print / Save as PDF</span>
                </button>
                <a href="{{ route('expenditure.index', ['year' => $year]) }}" class="ss-btn-sm border border-white/20 text-white hover:bg-white/10">
                    <i class="bi bi-arrow-left"></i><span>Back</span>
                </a>
            </div>
        </div>
    </div>

    <div class="report-page mx-auto my-5 max-w-6xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        {{-- Header --}}
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
                <div class="mb-1 flex items-center gap-2">
                    <span class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-bold text-white">
                        <i class="bi bi-shield-lock-fill mr-1"></i>SubShield
                    </span>
                    <h1 class="text-lg font-bold text-slate-900">Annual Expenditure &amp; Billing Audit ({{ $year }})</h1>
                </div>
                <p class="text-xs text-slate-500">Historical spend analysis, category distribution, and immutable FX ledger</p>
            </div>
            <div class="space-y-0.5 text-right text-xs">
                <div><span class="text-slate-500">Generated:</span> <strong>{{ now()->format('M d, Y') }} &bull; {{ now()->format('H:i') }}</strong></div>
                <div><span class="text-slate-500">Account:</span> <strong>{{ $user->name }}</strong> ({{ $user->email }})</div>
                <div><span class="text-slate-500">Base Currency:</span> <span class="ss-badge border border-indigo-500/30 bg-indigo-50 text-indigo-700">{{ $baseCurrency }}</span></div>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Yearly Spend Total</div>
                <div class="mt-1 text-lg font-extrabold text-indigo-600">{{ $currencySymbol }} {{ number_format($yearlyTotal, 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Average Monthly</div>
                <div class="mt-1 text-lg font-extrabold text-slate-900">{{ $currencySymbol }} {{ number_format($yearlyTotal / 12, 2) }} <span class="text-xs font-normal text-slate-500">/mo</span></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Average Weekly</div>
                <div class="mt-1 text-lg font-extrabold text-slate-900">{{ $currencySymbol }} {{ number_format($yearlyTotal / 52, 2) }} <span class="text-xs font-normal text-slate-500">/wk</span></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Average Daily</div>
                <div class="mt-1 text-lg font-extrabold text-slate-900">{{ $currencySymbol }} {{ number_format($yearlyTotal / 365, 2) }} <span class="text-xs font-normal text-slate-500">/day</span></div>
            </div>
        </div>

        {{-- Side-by-side Tables --}}
        <div class="mb-6 grid gap-5 md:grid-cols-2">
            <div>
                <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-calendar3 mr-1 text-indigo-600"></i>Monthly Spend Breakdown ({{ $year }})</h2>
                <table class="w-full border-collapse border border-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Month</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Spend ({{ $baseCurrency }})</th>
                            <th class="w-36 border border-slate-200 px-2.5 py-2 text-left">Share of Year</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($monthly as $m)
                            @php $share = $yearlyTotal > 0 ? round(($m['total'] / $yearlyTotal) * 100, 1) : 0; @endphp
                            <tr class="odd:bg-slate-50/50">
                                <td class="border border-slate-200 px-2.5 py-1.5 font-semibold">{{ $m['month'] }} {{ $year }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $currencySymbol }} {{ number_format($m['total'], 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, $share * 3) }}%;"></div>
                                        </div>
                                        <span class="w-10 text-right font-mono text-[11px]">{{ $share }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold">
                        <tr>
                            <td class="border border-slate-200 px-2.5 py-2">Total (12 Months)</td>
                            <td class="border border-slate-200 px-2.5 py-2 text-right font-mono text-indigo-600">{{ $currencySymbol }} {{ number_format($yearlyTotal, 2) }}</td>
                            <td class="border border-slate-200 px-2.5 py-2">100.0%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div>
                <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-pie-chart mr-1 text-emerald-600"></i>Yearly Category Distribution</h2>
                <table class="w-full border-collapse border border-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Category</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Annual Spend ({{ $baseCurrency }})</th>
                            <th class="w-36 border border-slate-200 px-2.5 py-2 text-left">Share of Spend</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categoryBreakdown as $catName => $catTotal)
                            @php $catShare = $yearlyTotal > 0 ? round(($catTotal / $yearlyTotal) * 100, 1) : 0; @endphp
                            <tr class="odd:bg-slate-50/50">
                                <td class="border border-slate-200 px-2.5 py-1.5 font-semibold">{{ $catName }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $currencySymbol }} {{ number_format($catTotal, 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $catShare }}%;"></div>
                                        </div>
                                        <span class="w-10 text-right font-mono text-[11px]">{{ $catShare }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="border border-slate-200 px-3 py-4 text-center text-slate-400">No category data available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Annual Cost per Subscription --}}
        <div class="mb-6">
            <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-table mr-1 text-indigo-600"></i>Annual Commitment per Subscription</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="w-8 border border-slate-200 px-2 py-2 text-center">#</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Subscription</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Category</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Cycle</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Original Price</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">{{ $baseCurrency }}/Mo</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">{{ $baseCurrency }}/Yr</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptionYearly as $i => $sub)
                            <tr class="odd:bg-slate-50/50">
                                <td class="border border-slate-200 px-2 py-1.5 text-center text-slate-400">{{ $i + 1 }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900">{{ $sub->name }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">{{ $sub->category->name ?? 'Uncategorised' }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">{{ $sub->billingCycleLabel() }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $sub->currency }} {{ number_format((float) $sub->amount, 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $currencySymbol }} {{ number_format($sub->monthlyAmountIn($baseCurrency), 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-semibold text-slate-900">{{ $currencySymbol }} {{ number_format($sub->yearlyAmountIn($baseCurrency), 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="border border-slate-200 px-3 py-4 text-center text-slate-400">No active subscriptions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Billing Ledger --}}
        @if($billingEvents->isNotEmpty())
            <div class="mb-4">
                <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-receipt mr-1 text-indigo-600"></i>Recent Billing Ledger Events (FX Snapshots)</h2>
                <table class="w-full border-collapse border border-slate-200 text-[11px]">
                    <thead class="bg-slate-50 text-[10px] tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Billed Date</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Subscription</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Original Amount</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">FX Rate Snapshot</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Recorded Base ({{ $baseCurrency }})</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Source</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($billingEvents as $ev)
                            <tr>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-slate-500">{{ $ev->billed_at?->format('M d, Y') }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 font-semibold">{{ $ev->subscription?->name ?? 'Subscription' }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $ev->currency }} {{ number_format((float) $ev->amount, 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ number_format((float) $ev->fx_rate_snapshot, 4) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-semibold text-emerald-700">{{ $ev->base_currency }} {{ number_format((float) $ev->amount_base, 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5"><span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5">{{ str_replace('_', ' ', $ev->source) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-3 text-[10px] text-slate-500">
            <span>SubShield &bull; Proactive Subscription Defense &amp; Financial Intelligence</span>
            <span>Report Hash: {{ substr(hash('sha256', $user->id . $year . now()->toDateString()), 0, 16) }}</span>
            <span>Page 1 of 1</span>
        </div>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        document.getElementById('printReportBtn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
