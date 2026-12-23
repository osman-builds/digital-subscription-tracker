<section class="scroll-mt-20 border-y border-surface-700/80 bg-surface-900 py-16 sm:py-20" id="how-it-works">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 text-center">
            <span class="mb-2.5 inline-block rounded-md border border-gold-400/30 bg-gold-400/8 px-3 py-1 text-xs font-bold tracking-wider text-gold-300 uppercase">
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
                <div class="rounded-2xl border border-surface-700 bg-surface-850 p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-400/50">
                    <div class="mb-3 flex items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-xs font-extrabold text-white">{{ $num }}</span>
                        <h3 class="text-sm font-bold text-white">{{ $title }}</h3>
                    </div>
                    <p class="text-sm leading-relaxed text-zinc-400">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="bg-surface-950 py-16 sm:py-20" id="security">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl border border-surface-700 bg-surface-850 shadow-2xl">
            <div class="h-[2px] w-full bg-gradient-to-r from-brand-600 via-brand-400 to-gold-400"></div>
            <div class="p-8 text-center sm:p-12">
                <img src="/favicon.svg?v=3" width="52" height="52" class="mx-auto mb-3.5" alt="SubShield">
                <h2 class="mb-2.5 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    Ready to stop paying for forgotten renewals?
                </h2>
                <p class="mx-auto mb-6 max-w-lg text-sm text-zinc-300 sm:text-base">
                    Create your free account to save subscriptions, or take a quick 10-minute temporary demo.
                </p>
                <div class="mb-5 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-5 py-2.5 text-xs font-bold whitespace-nowrap text-white shadow-sm shadow-black/40 transition hover:-translate-y-0.5 hover:bg-brand-500 sm:px-5.5 sm:py-3 sm:text-sm">
                        <i class="bi bi-rocket-takeoff"></i><span>Create Free Account</span>
                    </a>
                    <a href="{{ route('demo.show') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-surface-700 bg-surface-800 px-5 py-2.5 text-xs font-bold whitespace-nowrap text-zinc-100 transition hover:-translate-y-0.5 hover:border-brand-400/60 hover:bg-[#222730] sm:px-5.5 sm:py-3 sm:text-sm">
                        <i class="bi bi-play-circle"></i><span>Try 10-Min Demo</span>
                    </a>
                </div>
                <div class="flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs font-medium text-zinc-400">
                    <span><i class="bi bi-check-circle-fill mr-1 text-brand-400"></i>Live FX conversion</span>
                    <span><i class="bi bi-check-circle-fill mr-1 text-brand-400"></i>AI screenshot &amp; PDF import</span>
                    <span><i class="bi bi-check-circle-fill mr-1 text-brand-400"></i>Renewal &amp; hike alerts</span>
                </div>
            </div>
        </div>
    </div>
</section>
