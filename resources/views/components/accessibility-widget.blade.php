@props(['workspace' => false, 'sidebar' => null])

@php
    $hasSidebar = $sidebar ?? $workspace;
    $mobilePosition = $workspace
        ? 'bottom-[calc(68px+env(safe-area-inset-bottom,0px))] left-3'
        : 'bottom-3.5 left-3.5 sm:bottom-6 sm:left-5';
    $desktopPosition = $hasSidebar
        ? 'md:bottom-4 md:left-[15.75rem]'
        : 'md:bottom-6 md:left-5';
    $positionClasses = "fixed {$mobilePosition} {$desktopPosition} z-40 open:z-[45]";
@endphp

{{-- Full-viewport uniform monochrome compositor veil (active only when html.ss-grayscale is set) --}}
<div id="ssGrayscaleVeil" aria-hidden="true" class="ss-grayscale-veil"></div>

{{-- Modern SaaS Floating Bottom-Left Accessibility Suite (Native Semantic <details>) --}}
<details id="a11yWidgetDetails" data-ss-dropdown class="{{ $positionClasses }}">
    <summary id="a11yWidgetBtn" aria-label="Accessibility menu" title="Accessibility options"
             class="relative flex h-10 w-10 list-none cursor-pointer items-center justify-center rounded-full border border-slate-600/80 bg-[#131c2e]/95 text-indigo-300 shadow-lg shadow-black/50 backdrop-blur-md transition duration-200 hover:scale-105 hover:border-indigo-400 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300 sm:h-12 sm:w-12">
        <i class="bi bi-universal-access text-lg sm:text-xl" aria-hidden="true"></i>
        <span id="a11yActiveDot" class="hidden absolute top-0.5 right-0.5 h-2.5 w-2.5 rounded-full border-2 border-[#131c2e] bg-amber-400 sm:h-3 sm:w-3" aria-hidden="true"></span>
    </summary>

    <section aria-label="Accessibility controls"
             class="absolute bottom-12 left-0 w-[min(20rem,calc(100vw-1.5rem))] rounded-2xl border border-slate-600/80 bg-[#0f172a]/98 p-3.5 text-slate-100 shadow-2xl shadow-black/75 backdrop-blur-xl sm:bottom-15 sm:w-80 sm:p-4">
        <div class="mb-3 flex items-center justify-between border-b border-slate-700/80 pb-2.5">
            <div class="flex items-center gap-2 text-xs font-bold tracking-wide text-white uppercase">
                <i class="bi bi-universal-access text-base text-indigo-400" aria-hidden="true"></i>
                <span>Accessibility</span>
            </div>
            <button type="button" id="a11yWidgetClose" aria-label="Close accessibility menu"
                    class="cursor-pointer rounded-lg p-1 text-slate-400 transition hover:bg-white/10 hover:text-white">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>

        {{-- Text Size Stepper --}}
        <div class="mb-3 flex items-center justify-between rounded-xl border border-slate-700/80 bg-slate-800/70 px-3 py-2">
            <div class="flex items-center gap-2 text-xs font-semibold text-white">
                <i class="bi bi-fonts text-base text-indigo-300" aria-hidden="true"></i>
                <span>Text Size</span>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" id="a11yFontDec" aria-label="Decrease text size"
                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-slate-600 bg-slate-900 text-xs font-bold text-white transition hover:border-indigo-400">
                    A-
                </button>
                <span id="a11yFontLabel" class="w-11 text-center text-xs font-bold tabular-nums text-indigo-200">100%</span>
                <button type="button" id="a11yFontInc" aria-label="Increase text size"
                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-slate-600 bg-slate-900 text-xs font-bold text-white transition hover:border-indigo-400">
                    A+
                </button>
            </div>
        </div>

        {{-- Standard WCAG Feature Grid --}}
        <div class="grid grid-cols-2 gap-2">
            <button type="button" data-a11y-toggle="highContrast" aria-pressed="false"
                    class="a11y-tile flex cursor-pointer flex-col items-start gap-1.5 rounded-xl border border-slate-700/80 bg-slate-800/70 p-2.5 text-left transition hover:border-indigo-400/70">
                <i class="bi bi-circle-half text-base text-indigo-300" aria-hidden="true"></i>
                <span class="text-xs font-semibold text-white">High Contrast</span>
            </button>

            <button type="button" data-a11y-toggle="dyslexia" aria-pressed="false"
                    class="a11y-tile flex cursor-pointer flex-col items-start gap-1.5 rounded-xl border border-slate-700/80 bg-slate-800/70 p-2.5 text-left transition hover:border-indigo-400/70">
                <i class="bi bi-book text-base text-indigo-300" aria-hidden="true"></i>
                <span class="text-xs font-semibold text-white">Dyslexia Text</span>
            </button>

            <button type="button" data-a11y-toggle="highlightLinks" aria-pressed="false"
                    class="a11y-tile flex cursor-pointer flex-col items-start gap-1.5 rounded-xl border border-slate-700/80 bg-slate-800/70 p-2.5 text-left transition hover:border-indigo-400/70">
                <i class="bi bi-link-45deg text-base text-indigo-300" aria-hidden="true"></i>
                <span class="text-xs font-semibold text-white">Highlight Links</span>
            </button>

            <button type="button" data-a11y-toggle="grayscale" aria-pressed="false"
                    class="a11y-tile flex cursor-pointer flex-col items-start gap-1.5 rounded-xl border border-slate-700/80 bg-slate-800/70 p-2.5 text-left transition hover:border-indigo-400/70">
                <i class="bi bi-eye text-base text-indigo-300" aria-hidden="true"></i>
                <span class="text-xs font-semibold text-white">Monochrome</span>
            </button>

            <button type="button" data-a11y-toggle="reduceMotion" aria-pressed="false"
                    class="a11y-tile col-span-2 flex cursor-pointer items-center justify-between rounded-xl border border-slate-700/80 bg-slate-800/70 px-3 py-2 text-left transition hover:border-indigo-400/70">
                <span class="flex items-center gap-2 text-xs font-semibold text-white">
                    <i class="bi bi-pause-circle text-base text-indigo-300" aria-hidden="true"></i>
                    <span>Pause Animations &amp; Motion</span>
                </span>
                <span class="a11y-state text-[11px] font-bold text-slate-400">Off</span>
            </button>
        </div>

        <button type="button" id="a11yWidgetReset"
                class="mt-3 w-full cursor-pointer rounded-xl border border-slate-600/80 bg-white/5 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-white/10 hover:text-white">
            <i class="bi bi-arrow-counterclockwise mr-1"></i>Reset All
        </button>
    </section>
</details>

<script nonce="{{ Vite::cspNonce() }}">
(function () {
    var STORAGE_KEY = 'subshield_a11y_prefs';
    var DEFAULTS = {
        fontScale: 0,
        highContrast: false,
        dyslexia: false,
        highlightLinks: false,
        grayscale: false,
        reduceMotion: false
    };

    var detailsEl = document.getElementById('a11yWidgetDetails');
    var closeBtn = document.getElementById('a11yWidgetClose');
    var activeDot = document.getElementById('a11yActiveDot');
    var fontDec = document.getElementById('a11yFontDec');
    var fontInc = document.getElementById('a11yFontInc');
    var fontLabel = document.getElementById('a11yFontLabel');
    var resetBtn = document.getElementById('a11yWidgetReset');
    var tiles = document.querySelectorAll('.a11y-tile[data-a11y-toggle]');

    function loadPrefs() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return Object.assign({}, DEFAULTS);
            return Object.assign({}, DEFAULTS, JSON.parse(raw));
        } catch (e) {
            return Object.assign({}, DEFAULTS);
        }
    }

    function savePrefs(prefs) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs));
        } catch (e) {}
    }

    function applyPrefs(prefs) {
        var root = document.documentElement;
        root.classList.toggle('ss-font-lg', prefs.fontScale === 1);
        root.classList.toggle('ss-font-xl', prefs.fontScale === 2);
        root.classList.toggle('ss-high-contrast', Boolean(prefs.highContrast));
        root.classList.toggle('ss-dyslexia', Boolean(prefs.dyslexia));
        root.classList.toggle('ss-highlight-links', Boolean(prefs.highlightLinks));
        root.classList.toggle('ss-grayscale', Boolean(prefs.grayscale));
        root.classList.toggle('ss-reduce-motion', Boolean(prefs.reduceMotion));

        var labels = ['100%', '112%', '125%'];
        if (fontLabel) fontLabel.textContent = labels[prefs.fontScale] || '100%';

        var anyActive = prefs.fontScale > 0
            || prefs.highContrast
            || prefs.dyslexia
            || prefs.highlightLinks
            || prefs.grayscale
            || prefs.reduceMotion;

        if (activeDot) activeDot.classList.toggle('hidden', !anyActive);

        tiles.forEach(function (tile) {
            var key = tile.getAttribute('data-a11y-toggle');
            var on = Boolean(prefs[key]);
            tile.setAttribute('aria-pressed', on ? 'true' : 'false');
            tile.classList.toggle('border-indigo-400', on);
            tile.classList.toggle('bg-indigo-600/25', on);
            tile.classList.toggle('border-slate-700/80', !on);
            tile.classList.toggle('bg-slate-800/70', !on);
            var stateEl = tile.querySelector('.a11y-state');
            if (stateEl) {
                stateEl.textContent = on ? 'On' : 'Off';
                stateEl.classList.toggle('text-emerald-300', on);
                stateEl.classList.toggle('text-slate-400', !on);
            }
        });

        window.dispatchEvent(new CustomEvent('subshield:a11y-changed', { detail: prefs }));
    }

    var prefs = loadPrefs();

    if (detailsEl) {
        detailsEl.addEventListener('toggle', function () {
            if (detailsEl.open) {
                window.dispatchEvent(new CustomEvent('subshield:a11y-opened'));
            }
        });
    }

    if (closeBtn && detailsEl) {
        closeBtn.addEventListener('click', function () {
            detailsEl.removeAttribute('open');
        });
    }

    if (fontDec) {
        fontDec.addEventListener('click', function () {
            prefs.fontScale = Math.max(0, (prefs.fontScale || 0) - 1);
            savePrefs(prefs);
            applyPrefs(prefs);
        });
    }

    if (fontInc) {
        fontInc.addEventListener('click', function () {
            prefs.fontScale = Math.min(2, (prefs.fontScale || 0) + 1);
            savePrefs(prefs);
            applyPrefs(prefs);
        });
    }

    tiles.forEach(function (tile) {
        tile.addEventListener('click', function () {
            var key = this.getAttribute('data-a11y-toggle');
            prefs[key] = !prefs[key];
            savePrefs(prefs);
            applyPrefs(prefs);
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            prefs = Object.assign({}, DEFAULTS);
            savePrefs(prefs);
            applyPrefs(prefs);
        });
    }

    applyPrefs(prefs);
})();
</script>
