<section class="scroll-mt-20 border-y border-slate-700/70 bg-[#090d16] py-20 sm:py-24" id="how-it-works">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-12 text-center">
            <span class="mb-3 inline-block rounded-full border border-indigo-400/50 bg-indigo-500/25 px-4 py-1 text-xs font-bold text-indigo-100 sm:text-sm">
                Fast Onboarding
            </span>
            <h2 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Up and Running in 60 Seconds</h2>
            <p class="mx-auto mt-3 max-w-xl text-base leading-relaxed text-slate-200 sm:text-lg">
                Get started in seconds with zero bank logins, zero card details, and zero setup friction.
            </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['1', 'Start Instantly', 'Explore the Interactive Demo in one click with sample subscriptions, or create your own free account in seconds.'],
                ['2', 'Scan or Add', 'Upload a receipt image or PDF invoice for instant auto-fill, or enter your subscriptions in their original currencies.'],
                ['3', 'Automated Intelligence', 'SubShield instantly normalises exchange rates, detects redundant category overlaps, and generates your 0–100 Health Score.'],
                ['4', 'Zero-Surprise Defense', 'Receive proactive 7-day and 3-day notifications, impending trial shock warnings, and stealth price inflation alerts before any card is debited.'],
            ] as [$num, $title, $desc])
                <div class="rounded-2xl border border-slate-700/80 bg-[#131c2e] p-6 transition-all duration-300 hover:-translate-y-1.5 hover:border-indigo-400/60 hover:shadow-[0_20px_40px_-12px_rgba(99,102,241,0.28)]">
                    <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-base font-extrabold text-white shadow-md shadow-indigo-500/40">
                        {{ $num }}
                    </div>
                    <h3 class="mb-2 text-base font-bold text-white">{{ $title }}</h3>
                    <p class="text-sm leading-relaxed text-slate-200">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="py-20 sm:py-24" id="security">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-3xl border border-indigo-400/50 bg-gradient-to-br from-indigo-600/25 via-[#131c2e] to-[#0f172a] p-8 text-center shadow-2xl sm:p-14">
            <img src="/favicon.svg?v=2" width="58" height="58" class="mx-auto mb-4" alt="SubShield">
            <h2 class="mb-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                Ready to take total control of your recurring spend?
            </h2>
            <p class="mx-auto mb-7 max-w-xl text-base leading-relaxed text-slate-200 sm:text-lg">
                Experience SubShield today. Explore the live sandbox without signing up, or create your private encrypted account in under a minute.
            </p>
            <div class="mb-6 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-7 py-3.5 text-sm font-bold text-white shadow-[0_0_26px_rgba(99,102,241,0.45)] transition hover:-translate-y-0.5 hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 sm:text-base">
                    <i class="bi bi-rocket-takeoff"></i><span>Create Free Account</span>
                </a>
                <a href="{{ route('demo.show') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-500/80 bg-slate-800/80 px-7 py-3.5 text-sm font-bold text-white transition hover:-translate-y-0.5 hover:border-indigo-300 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 sm:text-base">
                    <i class="bi bi-play-circle"></i><span>Launch 1-Hour Sandbox</span>
                </a>
            </div>
            <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm font-medium text-slate-200">
                <span><i class="bi bi-check-circle-fill mr-1.5 text-emerald-300"></i>No credit card required</span>
                <span><i class="bi bi-check-circle-fill mr-1.5 text-emerald-300"></i>Zero bank scraping</span>
                <span><i class="bi bi-check-circle-fill mr-1.5 text-emerald-300"></i>100% data sovereignty</span>
            </div>
        </div>
    </div>
</section>
