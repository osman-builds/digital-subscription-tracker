<footer class="border-t border-surface-700/80 bg-[#07080a] py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
            <div>
                <div class="mb-2 flex items-center gap-2.5">
                    <img src="/favicon.svg?v=3" width="26" height="26" alt="SubShield">
                    <span class="text-lg font-bold tracking-tight text-white">SubShield</span>
                </div>
                <p class="max-w-md text-sm leading-relaxed text-zinc-400">
                    A privacy-first digital subscription tracker built for individuals managing recurring apps and services across currencies — without linking a bank account.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                <a href="{{ route('demo.show') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-surface-700 bg-surface-850 px-3.5 py-2 text-zinc-100 transition hover:border-brand-400/60 hover:bg-surface-800">
                    <i class="bi bi-play-circle text-brand-400"></i><span>Try 10-Min Demo</span>
                </a>
                <a href="{{ route('register') }}" class="inline-flex items-center rounded-xl bg-brand-600 px-4 py-2 text-white transition hover:bg-brand-500">
                    Get Started Free
                </a>
            </div>
        </div>
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-surface-700/70 pt-6 text-sm text-zinc-400">
            <div>&copy; {{ date('Y') }} SubShield. All rights reserved.</div>
            <div class="flex flex-wrap items-center gap-5 font-medium">
                <a href="{{ route('privacy') }}" class="hover:text-white">Privacy Policy</a>
                <a href="{{ route('demo.show') }}" class="hover:text-white">Interactive Demo</a>
                <a href="{{ route('login') }}" class="hover:text-white">Sign In</a>
                <a href="{{ route('register') }}" class="hover:text-white">Create Account</a>
            </div>
        </div>
    </div>
</footer>
