<section class="scroll-mt-20 border-y border-slate-700/70 bg-[#090d16] py-16 sm:py-20" id="how-it-works">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 text-center">
            <span class="mb-2.5 inline-block rounded-full border border-indigo-400/50 bg-indigo-500/20 px-3.5 py-1 text-xs font-bold text-indigo-100">
                Fast Onboarding
            </span>
            <h2 class="text-2xl font-extrabold tracking-tight text-white sm:text-4xl">Up and Running in 60 Seconds</h2>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['1', 'Start Free', 'Create your free account in seconds or preview the 10-minute demo.'],
                ['2', 'Upload or Add', 'Upload a billing screenshot or PDF invoice, or add any service in its currency.'],
                ['3', 'Auto-Audit', 'Currency conversion, duplicate checks, and your savings score update automatically.'],
                ['4', 'Stay Ahead', 'Get 7-day, 3-day, trial-end, and price-hike alerts before billing.'],
            ] as [$num, $title, $desc])
                <div class="rounded-2xl border border-slate-700/80 bg-[#121a2d] p-5 transition-all duration-200 hover:-translate-y-1 hover:border-indigo-400/60">
                    <div class="mb-3 flex items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-xs font-extrabold text-white">{{ $num }}</span>
                        <h3 class="text-sm font-bold text-white">{{ $title }}</h3>
                    </div>
                    <p class="text-sm leading-relaxed text-slate-300">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="py-16 sm:py-20" id="security">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-3xl border border-indigo-400/45 bg-gradient-to-br from-indigo-600/20 via-[#121a2d] to-[#0f172a] p-8 text-center shadow-2xl sm:p-12">
            <img src="/favicon.svg?v=2" width="52" height="52" class="mx-auto mb-3.5" alt="SubShield">
            <h2 class="mb-2.5 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Ready to stop paying for forgotten renewals?
            </h2>
            <p class="mx-auto mb-6 max-w-lg text-sm text-slate-200 sm:text-base">
                Create your free account to save subscriptions, or take a quick 10-minute temporary demo.
            </p>
            <div class="mb-5 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold whitespace-nowrap text-white shadow-[0_0_20px_rgba(99,102,241,0.45)] transition hover:-translate-y-0.5 hover:bg-indigo-500 sm:px-5 sm:py-2.5 sm:text-sm">
                    <i class="bi bi-rocket-takeoff"></i><span>Create Free Account</span>
                </a>
                <a href="{{ route('demo.show') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-500/80 bg-slate-800/80 px-4 py-2.5 text-xs font-bold whitespace-nowrap text-white transition hover:-translate-y-0.5 hover:border-indigo-300 hover:bg-slate-800 sm:px-5 sm:py-2.5 sm:text-sm">
                    <i class="bi bi-play-circle"></i><span>Try 10-Min Demo</span>
                </a>
            </div>
            <div class="flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs font-medium text-slate-300">
                <span><i class="bi bi-check-circle-fill mr-1 text-emerald-300"></i>Live FX conversion</span>
                <span><i class="bi bi-check-circle-fill mr-1 text-emerald-300"></i>AI screenshot &amp; PDF import</span>
                <span><i class="bi bi-check-circle-fill mr-1 text-emerald-300"></i>Renewal &amp; hike alerts</span>
            </div>
        </div>
    </div>
</section>
