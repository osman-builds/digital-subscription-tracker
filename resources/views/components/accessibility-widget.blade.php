{{-- Floating Bottom-Left Accessibility Popover (Native Semantic <details>) --}}
<details id="a11yWidgetDetails" data-ss-dropdown class="fixed bottom-6 left-5 z-40">
    <summary id="a11yWidgetBtn" aria-label="Accessibility options" title="Accessibility options"
             class="flex h-11 w-11 list-none cursor-pointer items-center justify-center rounded-full border border-slate-600/80 bg-[#131c2e]/95 text-indigo-300 shadow-lg shadow-black/50 backdrop-blur-md transition duration-200 hover:scale-105 hover:border-indigo-400 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300">
        <i class="bi bi-universal-access text-lg" aria-hidden="true"></i>
    </summary>

    <section aria-label="Accessibility options"
             class="absolute bottom-14 left-0 w-72 rounded-2xl border border-slate-600/80 bg-[#0f172a]/98 p-4 text-slate-100 shadow-2xl shadow-black/70 backdrop-blur-xl">
        <div class="mb-3 flex items-center justify-between border-b border-slate-700/80 pb-2">
            <div class="flex items-center gap-2 text-xs font-bold tracking-wide text-white uppercase">
                <i class="bi bi-universal-access text-base text-indigo-400" aria-hidden="true"></i>
                <span>Accessibility</span>
            </div>
            <button type="button" id="a11yWidgetClose" aria-label="Close accessibility menu"
                    class="cursor-pointer rounded-lg p-1 text-slate-400 transition hover:bg-white/10 hover:text-white">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>

        <div class="space-y-2.5">
            <label for="a11yWidgetContrast" class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-700/80 bg-slate-800/70 p-2.5 transition hover:border-indigo-400/50">
                <input type="checkbox" id="a11yWidgetContrast"
                       class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-500 text-indigo-500 focus:ring-indigo-400">
                <span class="text-xs leading-snug">
                    <strong class="block text-white">High Contrast &amp; Larger Text</strong>
                    <span class="text-slate-300">Boosts contrast, borders &amp; font size.</span>
                </span>
            </label>

            <label for="a11yWidgetMotion" class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-700/80 bg-slate-800/70 p-2.5 transition hover:border-indigo-400/50">
                <input type="checkbox" id="a11yWidgetMotion"
                       class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-500 text-indigo-500 focus:ring-indigo-400">
                <span class="text-xs leading-snug">
                    <strong class="block text-white">Reduce Motion</strong>
                    <span class="text-slate-300">Pauses animations &amp; auto-cycling FX.</span>
                </span>
            </label>
        </div>

        <button type="button" id="a11yWidgetReset"
                class="mt-3 w-full cursor-pointer rounded-xl border border-slate-600/80 bg-white/5 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-white/10 hover:text-white">
            <i class="bi bi-arrow-counterclockwise mr-1"></i>Reset to Default
        </button>
    </section>
</details>

<script nonce="{{ Vite::cspNonce() }}">
(function () {
    var detailsEl = document.getElementById('a11yWidgetDetails');
    var closeBtn = document.getElementById('a11yWidgetClose');
    var contrastEl = document.getElementById('a11yWidgetContrast');
    var motionEl = document.getElementById('a11yWidgetMotion');
    var resetBtn = document.getElementById('a11yWidgetReset');

    function syncWidget() {
        var hc = localStorage.getItem('subshield_a11y_hc') === '1';
        var rm = localStorage.getItem('subshield_a11y_rm') === '1';
        document.documentElement.classList.toggle('ss-high-contrast', hc);
        document.documentElement.classList.toggle('ss-reduce-motion', rm);
        if (contrastEl) contrastEl.checked = hc;
        if (motionEl) motionEl.checked = rm;
        window.dispatchEvent(new CustomEvent('subshield:a11y-changed', {
            detail: { highContrast: hc, reduceMotion: rm }
        }));
    }

    if (closeBtn && detailsEl) {
        closeBtn.addEventListener('click', function () {
            detailsEl.removeAttribute('open');
        });
    }

    if (contrastEl) {
        contrastEl.addEventListener('change', function () {
            localStorage.setItem('subshield_a11y_hc', this.checked ? '1' : '0');
            syncWidget();
        });
    }

    if (motionEl) {
        motionEl.addEventListener('change', function () {
            localStorage.setItem('subshield_a11y_rm', this.checked ? '1' : '0');
            syncWidget();
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            localStorage.setItem('subshield_a11y_hc', '0');
            localStorage.setItem('subshield_a11y_rm', '0');
            syncWidget();
        });
    }

    syncWidget();
})();
</script>
