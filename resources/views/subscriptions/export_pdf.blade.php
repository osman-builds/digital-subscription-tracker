<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Report – {{ now()->format('Y-m-d') }} – SubShield</title>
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
                <span>Subscription Portfolio PDF Report</span>
                <span class="rounded-full bg-slate-700 px-2 py-0.5 text-[10px]">A4 Landscape Layout</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="hidden text-xs text-slate-400 md:inline">Tip: In the print dialog, select <strong class="text-white">"Save as PDF"</strong> as Destination.</span>
                <button type="button" id="printReportBtn" class="ss-btn-sm ss-btn-primary px-3">
                    <i class="bi bi-printer-fill"></i><span>Print / Save as PDF</span>
                </button>
                <a href="{{ route('subscriptions.index') }}" class="ss-btn-sm border border-white/20 text-white hover:bg-white/10">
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
                    <h1 class="text-lg font-bold text-slate-900">Subscription Portfolio Report</h1>
                </div>
                <p class="text-xs text-slate-500">Financial commitment audit and recurring renewal schedule</p>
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
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Active Services</div>
                <div class="mt-1 text-lg font-extrabold text-slate-900">{{ $activeCount }} <span class="text-xs font-normal text-slate-500">of {{ $subscriptions->count() }}</span></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Monthly Commitment</div>
                <div class="mt-1 text-lg font-extrabold text-indigo-600">{{ $currencySymbol }} {{ number_format($totalMonthly, 2) }} <span class="text-xs font-normal text-slate-500">/mo</span></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Annual Commitment</div>
                <div class="mt-1 text-lg font-extrabold text-emerald-600">{{ $currencySymbol }} {{ number_format($totalYearly, 2) }} <span class="text-xs font-normal text-slate-500">/yr</span></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-[10px] font-bold tracking-wider text-slate-500 uppercase">Average Monthly / Sub</div>
                <div class="mt-1 text-lg font-extrabold text-slate-900">{{ $currencySymbol }} {{ number_format($avgMonthly, 2) }}</div>
            </div>
        </div>

        {{-- Main Table --}}
        <div class="mb-6">
            <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-table mr-1 text-indigo-600"></i>Subscription Schedule &amp; Financial Equivalents</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="w-8 border border-slate-200 px-2 py-2 text-center">#</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Service Name</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Category</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Cycle</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Original Price</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">{{ $baseCurrency }}/Mo</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">{{ $baseCurrency }}/Yr</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Next Renewal</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $i => $sub)
                            @php
                                $isInactive = $sub->status !== 'active';
                                $isTrial = (bool) $sub->is_trial;
                            @endphp
                            <tr class="{{ $isInactive ? 'bg-slate-100 text-slate-400' : 'odd:bg-slate-50/50' }}">
                                <td class="border border-slate-200 px-2 py-1.5 text-center text-slate-400">{{ $i + 1 }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">
                                    <div class="font-semibold text-slate-900">{{ $sub->name }}</div>
                                    @if($sub->website_url)
                                        <div class="text-[10px] text-slate-400">{{ parse_url($sub->website_url, PHP_URL_HOST) ?? $sub->website_url }}</div>
                                    @endif
                                </td>
                                <td class="border border-slate-200 px-2.5 py-1.5">
                                    @if($sub->category)
                                        <span class="mr-1.5 inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $sub->category->color }};"></span>
                                        <span>{{ $sub->category->name }}</span>
                                    @else
                                        <span class="text-slate-400">Uncategorised</span>
                                    @endif
                                </td>
                                <td class="border border-slate-200 px-2.5 py-1.5">{{ $sub->billingCycleLabel() }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $sub->currency }} {{ number_format((float) $sub->amount, 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-semibold text-slate-900">{{ $currencySymbol }} {{ number_format($sub->monthlyAmountIn($baseCurrency), 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-slate-500">{{ $currencySymbol }} {{ number_format($sub->yearlyAmountIn($baseCurrency), 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">
                                    @if($sub->next_billing_date)
                                        <div>{{ $sub->next_billing_date->format('M d, Y') }}</div>
                                        @if(!$isInactive && $sub->daysUntilRenewal() !== null && $sub->daysUntilRenewal() <= 7 && $sub->daysUntilRenewal() >= 0)
                                            <span class="rounded bg-amber-300 px-1.5 py-0.5 text-[10px] font-bold text-slate-900">in {{ $sub->daysUntilRenewal() }}d</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-center">
                                    @if($isTrial)
                                        <span class="rounded bg-sky-200 px-1.5 py-0.5 text-[10px] font-bold text-sky-900">TRIAL</span>
                                    @elseif($sub->status === 'active')
                                        <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">ACTIVE</span>
                                    @else
                                        <span class="rounded bg-slate-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ strtoupper($sub->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="border border-slate-200 px-3 py-6 text-center text-slate-400">No subscriptions found in this portfolio.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold">
                        <tr>
                            <td colspan="4" class="border border-slate-200 px-2.5 py-2 text-slate-900 uppercase">Portfolio Active Total ({{ $activeCount }} services)</td>
                            <td class="border border-slate-200"></td>
                            <td class="border border-slate-200 px-2.5 py-2 text-right font-mono text-indigo-600">{{ $currencySymbol }} {{ number_format($totalMonthly, 2) }}</td>
                            <td class="border border-slate-200 px-2.5 py-2 text-right font-mono text-emerald-600">{{ $currencySymbol }} {{ number_format($totalYearly, 2) }}</td>
                            <td colspan="2" class="border border-slate-200"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Category Breakdown + Audit Metadata --}}
        <div class="grid gap-5 md:grid-cols-12">
            <div class="md:col-span-8">
                <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-pie-chart mr-1 text-emerald-600"></i>Category Spend Allocation</h2>
                <table class="w-full border-collapse border border-slate-200 text-[11px]">
                    <thead class="bg-slate-50 text-[10px] tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="border border-slate-200 px-2.5 py-2 text-left">Category</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-center">Subscriptions</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Monthly ({{ $baseCurrency }})</th>
                            <th class="border border-slate-200 px-2.5 py-2 text-right">Annual ({{ $baseCurrency }})</th>
                            <th class="w-36 border border-slate-200 px-2.5 py-2 text-left">Share of Spend</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categoryBreakdown as $cat)
                            <tr>
                                <td class="border border-slate-200 px-2.5 py-1.5 font-semibold">
                                    <span class="mr-1.5 inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $cat['color'] }};"></span>{{ $cat['name'] }}
                                </td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-center">{{ $cat['count'] }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $currencySymbol }} {{ number_format($cat['monthly'], 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono">{{ $currencySymbol }} {{ number_format($cat['yearly'], 2) }}</td>
                                <td class="border border-slate-200 px-2.5 py-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full" style="width: {{ $cat['share'] }}%; background-color: {{ $cat['color'] }};"></div>
                                        </div>
                                        <span class="w-9 text-right font-mono">{{ $cat['share'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 md:col-span-4">
                <h2 class="mb-2 text-xs font-bold text-slate-900"><i class="bi bi-shield-check mr-1 text-indigo-600"></i>Audit Metadata</h2>
                <ul class="space-y-1 text-[11px] leading-relaxed text-slate-600">
                    <li><strong>Engine:</strong> SubShield Financial Intelligence</li>
                    <li><strong>Normalization:</strong> Live Daily ECB FX Feed</li>
                    <li><strong>Currency Base:</strong> {{ $baseCurrency }}</li>
                    <li><strong>Confidentiality:</strong> Internal Personal / Corporate Accounting Use Only</li>
                    <li><strong>Verification:</strong> Generated with server-side validation</li>
                </ul>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-3 text-[10px] text-slate-500">
            <span>SubShield &bull; Proactive Subscription Defense &amp; Intelligence Platform</span>
            <span>Report Hash: {{ substr(hash('sha256', $user->id . now()->toDateString()), 0, 16) }}</span>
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
