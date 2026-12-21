<footer class="border-t border-slate-700/70 bg-[#080c14] py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
            <div>
                <div class="mb-2 flex items-center gap-2">
                    <img src="/favicon.svg?v=2" width="24" height="24" alt="SubShield">
                    <span class="text-lg font-bold text-white">SubShield</span>
                </div>
                <p class="max-w-md text-sm leading-relaxed text-slate-300">
                    A privacy-first digital subscription tracker built for individuals managing recurring apps and services across currencies — without linking a bank account.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                <a href="{{ route('demo.show') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-600/80 bg-white/8 px-3.5 py-2 text-white transition hover:border-indigo-400/70 hover:bg-white/15">
                    <i class="bi bi-play-circle text-indigo-300"></i><span>Try 10-Min Demo</span>
                </a>
                <a href="{{ route('register') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-white transition hover:bg-indigo-500">
                    Get Started Free
                </a>
            </div>
        </div>
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-6 text-sm text-slate-300">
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
