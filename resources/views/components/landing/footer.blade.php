<footer class="border-t border-slate-700/70 bg-[#080c14] py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
            <div>
                <div class="mb-2 flex items-center gap-2">
                    <img src="/favicon.svg?v=2" width="24" height="24" alt="SubShield">
                    <span class="text-lg font-bold text-white">SubShield</span>
                </div>
                <p class="max-w-md text-sm leading-relaxed text-slate-300">
                    A privacy-first digital subscription tracker and intelligence engine built for individuals with global recurring services.
                </p>
            </div>
            <div class="text-sm text-slate-300 md:text-right">
                Support: <a href="mailto:{{ config('branding.support_email') }}" class="font-semibold text-white underline decoration-indigo-400/60 underline-offset-4 hover:text-indigo-300">{{ config('branding.support_email') }}</a>
            </div>
        </div>
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-6 text-sm text-slate-300">
            <div>&copy; {{ date('Y') }} SubShield. All rights reserved.</div>
            <div class="flex flex-wrap items-center gap-5 font-medium">
                <a href="{{ route('demo.show') }}" class="hover:text-white">Interactive Sandbox</a>
                <a href="{{ route('login') }}" class="hover:text-white">Sign In</a>
                <a href="{{ route('register') }}" class="hover:text-white">Create Account</a>
            </div>
        </div>
    </div>
</footer>
