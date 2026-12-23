{{-- Shared form fields for create & edit with Intelligent URL, Fuzzy Typo Correction & Official Brand Logo Sync --}}
<input type="hidden" id="sub_input_source" name="input_source" value="{{ old('input_source', $subscription->input_source ?? 'manual') }}">
<input type="hidden" id="sub_ai_audit_id" name="ai_audit_id" value="{{ old('ai_audit_id', '') }}">

{{-- ── Quick Brand Auto-Detect Bar ───────────────────────────────────── --}}
<x-brand-picker />

<div class="grid gap-4 md:grid-cols-12">
    {{-- Service Website URL --}}
    <div class="md:col-span-6">
        <label for="sub_website_url" class="ss-label flex items-center gap-1.5">
            <span>Service Website URL</span>
            <span class="ss-badge bg-brand-600/12 text-brand-700 dark:text-brand-300">Auto-Detects Brand</span>
        </label>
        <div class="flex overflow-hidden rounded-xl border border-[#d6d2c6] bg-white focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-500/20 dark:border-surface-700 dark:bg-surface-900 @error('website_url') border-rose-500 @enderror">
            <span class="flex items-center px-3 text-zinc-400"><i class="bi bi-globe"></i></span>
            <input type="text" id="sub_website_url" name="website_url"
                   class="w-full min-w-0 border-0 bg-transparent py-2.5 pr-2 text-base text-zinc-900 placeholder:text-zinc-400 focus:outline-none sm:text-sm dark:text-zinc-100"
                   value="{{ old('website_url', $subscription->website_url ?? '') }}"
                   placeholder="e.g. calm.com, strava.com, or any domain"
                   autocomplete="off">
            <button type="button" id="btnFetchIcon" title="Fetch Brand Icon" aria-label="Fetch Brand Icon"
                    class="cursor-pointer border-l border-[#e2dfd5] px-3 text-zinc-500 transition hover:bg-[#f2f0e8] hover:text-brand-700 dark:border-surface-700 dark:hover:bg-surface-800 dark:hover:text-brand-400">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
            Type any domain to resolve its icon automatically.
            <button type="button" id="btnToggleCustomLogo" class="ml-1 cursor-pointer font-semibold text-brand-700 hover:text-brand-600 dark:text-brand-400">Custom icon URL</button>
        </p>
        <div id="tldSuggestionWrapper" class="mt-1.5 hidden">
            <span class="mr-1 text-xs text-slate-500">Quick domain:</span>
            <span id="tldPillsContainer" class="inline-flex flex-wrap gap-1"></span>
        </div>
        @error('website_url')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Service Name with Live Logo Preview --}}
    <div class="md:col-span-6">
        <label for="sub_name" class="ss-label">Service Name <span class="text-rose-500">*</span></label>
        <div class="flex overflow-hidden rounded-xl border border-[#d6d2c6] bg-white focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-500/20 dark:border-surface-700 dark:bg-surface-900 @error('name') border-rose-500 @enderror">
            <span class="flex w-11 shrink-0 items-center justify-center border-r border-[#e2dfd5] bg-[#f6f5f1] dark:border-surface-700 dark:bg-surface-850">
                <img id="liveLogoPreview"
                     src="{{ old('logo_url', $subscription->logo_url ?? '') ?: 'data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'24\' height=\'24\' fill=\'%2394a3b8\' viewBox=\'0 0 16 16\'><path d=\'M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zm0 14A6 6 0 1 1 8 2a6 6 0 0 1 0 12z\'/></svg>' }}"
                     width="26" height="26" class="rounded" alt="Icon">
            </span>
            <input type="text" id="sub_name" name="name"
                   class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none sm:text-sm dark:text-slate-100"
                   value="{{ old('name', $subscription->name ?? '') }}"
                   placeholder="e.g. Netflix, Calm, Strava"
                   list="popularServiceList"
                   autocomplete="off" required>
        </div>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Supports Health &amp; Fitness, Software, Streaming, Finance, Education, and custom domains.</p>
        @error('name')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    <datalist id="popularServiceList">
        @foreach(($brandCatalog ?? []) as $brandItem)
            <option value="{{ $brandItem['name'] }}">
        @endforeach
    </datalist>

    {{-- Dynamic Smart Auto-Correction & Typo Suggestion Box --}}
    <div id="smartTypoAlert" class="hidden md:col-span-12">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-500/35 border-l-4 border-l-amber-500 bg-amber-500/12 px-4 py-2.5">
            <div class="flex items-center gap-2 text-xs">
                <i class="bi bi-lightbulb-fill text-base text-amber-500"></i>
                <span class="text-slate-600 dark:text-slate-300">Did you mean:</span>
                <strong id="suggestedNameText" class="text-slate-900 dark:text-white">Netflix</strong>
                <span id="suggestedDomainText" class="rounded-md bg-slate-200 px-1.5 py-0.5 font-mono text-[11px] text-slate-700 dark:bg-slate-800 dark:text-slate-300">netflix.com</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="btnApplyTypoCorrection" class="ss-btn-sm bg-amber-400 text-slate-950 hover:bg-amber-300">
                    <i class="bi bi-check-circle-fill"></i><span>Auto-Correct &amp; Sync Logo</span>
                </button>
                <button type="button" id="btnDismissTypo" title="Dismiss" aria-label="Dismiss" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Match Confirmed Notification Box --}}
    <div id="smartDetectedAlert" class="hidden md:col-span-12">
        <div class="flex items-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-2.5 text-xs text-emerald-700 dark:text-emerald-300">
            <i class="bi bi-check-circle-fill shrink-0"></i>
            <span>Recognized <strong id="detectedNameText">Netflix</strong>. Official brand logo, clean URL, and category automatically synced.</span>
        </div>
    </div>

    {{-- Amount --}}
    <div class="md:col-span-4">
        <label for="sub_amount" class="ss-label">Billing Amount <span class="text-rose-500">*</span></label>
        <div class="flex overflow-hidden rounded-xl border border-[#d6d2c6] bg-white focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-500/20 dark:border-surface-700 dark:bg-surface-900 @error('amount') border-rose-500 @enderror">
            <span id="amountCurrencySymbol" class="flex items-center border-r border-[#e2dfd5] bg-[#f6f5f1] px-3 text-xs font-bold text-zinc-700 dark:border-surface-700 dark:bg-surface-850 dark:text-zinc-300">$</span>
            <input type="number" id="sub_amount" step="0.01" min="0" name="amount"
                   class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none sm:text-sm dark:text-slate-100"
                   value="{{ old('amount', $subscription->amount ?? '') }}" placeholder="9.99" required>
        </div>
        <p id="foreignConversionHint" class="mt-1 hidden text-xs font-medium text-emerald-600 dark:text-emerald-400"></p>
        @error('amount')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Currency --}}
    <div class="md:col-span-4">
        <x-currency-select :currencies="$currencies" :selected="$subscription->currency ?? (auth()->user()?->getSettings()->base_currency ?? 'USD')" />
    </div>

    {{-- Billing Cycle --}}
    <div class="md:col-span-4">
        <label for="sub_billing_cycle" class="ss-label">Billing Cycle <span class="text-rose-500">*</span></label>
        <select id="sub_billing_cycle" name="billing_cycle" class="ss-select @error('billing_cycle') ss-input-invalid @enderror" required>
            @foreach(['weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'semi_annual' => 'Semi-Annual', 'annual' => 'Annual'] as $val => $label)
                <option value="{{ $val }}" {{ old('billing_cycle', $subscription->billing_cycle ?? 'monthly') === $val ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('billing_cycle')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Status --}}
    <div class="md:col-span-4">
        <label for="sub_status" class="ss-label">Status <span class="text-rose-500">*</span></label>
        <select id="sub_status" name="status" class="ss-select @error('status') ss-input-invalid @enderror" required>
            @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'cancelled' => 'Cancelled'] as $val => $label)
                <option value="{{ $val }}" {{ old('status', $subscription->status ?? 'active') === $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Category --}}
    <div class="md:col-span-4">
        <label for="sub_category_id" class="ss-label">Category</label>
        <select id="sub_category_id" name="category_id" class="ss-select @error('category_id') ss-input-invalid @enderror">
            <option value="">— Select Category —</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" data-name="{{ $cat->name }}"
                    {{ old('category_id', $subscription->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Start Date --}}
    <div class="md:col-span-4">
        <label for="sub_start_date" class="ss-label">Start Date <span class="text-rose-500">*</span></label>
        <input type="date" id="sub_start_date" name="start_date"
               class="ss-input @error('start_date') ss-input-invalid @enderror"
               value="{{ old('start_date', isset($subscription) ? $subscription->start_date->format('Y-m-d') : date('Y-m-d')) }}" required>
        @error('start_date')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Next Billing Date --}}
    <div class="md:col-span-4">
        <div class="mb-1.5 flex items-center justify-between">
            <label for="sub_next_billing_date" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Next Billing Date <span class="text-rose-500">*</span></label>
            <button type="button" id="btnPlusMonth" class="cursor-pointer text-xs font-semibold text-brand-700 hover:text-brand-600 dark:text-brand-400">+1 Month</button>
        </div>
        <input type="date" id="sub_next_billing_date" name="next_billing_date"
               class="ss-input @error('next_billing_date') ss-input-invalid @enderror"
               value="{{ old('next_billing_date', isset($subscription) ? $subscription->next_billing_date->format('Y-m-d') : date('Y-m-d', strtotime('+1 month'))) }}" required>
        @error('next_billing_date')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Description --}}
    <div class="md:col-span-12">
        <label for="sub_description" class="ss-label">Description / Plan Details</label>
        <textarea id="sub_description" name="description" rows="2" class="ss-textarea @error('description') ss-input-invalid @enderror"
                  placeholder="e.g. 4K UHD 4 Screens plan">{{ old('description', $subscription->description ?? '') }}</textarea>
        @error('description')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Optional Custom Logo URL Override --}}
    <div id="customLogoWrapper" class="{{ $errors->has('logo_url') ? '' : 'hidden' }} md:col-span-12">
        <label for="sub_logo_url" class="ss-label">Custom Brand Icon URL <span class="font-normal text-slate-400">(Optional)</span></label>
        <input type="url" id="sub_logo_url" name="logo_url"
               class="ss-input @error('logo_url') ss-input-invalid @enderror"
               value="{{ old('logo_url', $subscription->logo_url ?? '') }}"
               placeholder="https://example.com/logo.png">
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Leave auto-detected or paste a direct HTTPS image URL if a niche provider has no public favicon.</p>
        @error('logo_url')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>

    {{-- Free Trial & Cancellation --}}
    <div class="md:col-span-12">
        <x-trial-fields :subscription="$subscription ?? null" />
    </div>

    {{-- Notes --}}
    <div class="md:col-span-12">
        <label for="sub_notes" class="ss-label">Private Notes</label>
        <input type="text" id="sub_notes" name="notes" class="ss-input @error('notes') ss-input-invalid @enderror"
               value="{{ old('notes', $subscription->notes ?? '') }}" placeholder="e.g. Split with roommate or trial ends Friday">
        @error('notes')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
    </div>
</div>

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function() {
    const urlInput = document.getElementById('sub_website_url');
    const nameInput = document.getElementById('sub_name');
    const logoInput = document.getElementById('sub_logo_url');
    const previewImg = document.getElementById('liveLogoPreview');
    const categorySelect = document.getElementById('sub_category_id');
    const currencySelect = document.getElementById('sub_currency');
    const amountInput = document.getElementById('sub_amount');
    const amountCurrencySymbol = document.getElementById('amountCurrencySymbol');
    const foreignConversionHint = document.getElementById('foreignConversionHint');
    const preferredBaseCurrency = @json(strtoupper((string) ($baseCurrency ?? (auth()->user()?->getSettings()->base_currency ?? 'MYR'))));
    const preferredCurrencySymbol = @json($currencySymbol ?? app(\App\Services\FxRateService::class)->symbol($baseCurrency ?? (auth()->user()?->getSettings()->base_currency ?? 'MYR')));
    const fxRatesToBase = @json($fxRatesToBase ?? []);
    const cycleSelect = document.getElementById('sub_billing_cycle');
    const startDateInput = document.getElementById('sub_start_date');
    const nextDateInput = document.getElementById('sub_next_billing_date');
    const btnPlusMonth = document.getElementById('btnPlusMonth');
    const btnFetchIcon = document.getElementById('btnFetchIcon');
    const btnToggleCustomLogo = document.getElementById('btnToggleCustomLogo');
    const customLogoWrapper = document.getElementById('customLogoWrapper');

    const currencySymbols = {
        MYR: 'RM', USD: '$', EUR: '€', GBP: '£', SGD: 'S$', AUD: 'A$',
        CAD: 'C$', JPY: '¥', CNY: '¥', HKD: 'HK$', INR: '₹', KRW: '₩',
        THB: '฿', PHP: '₱', IDR: 'Rp', VND: '₫', TWD: 'NT$', NZD: 'NZ$',
        CHF: 'CHF', SAR: 'SAR', AED: 'AED', TRY: '₺', BRL: 'R$', MXN: 'MX$',
        PLN: 'zł', CLP: '$', COP: '$', ARS: '$', ZAR: 'R', NGN: '₦', PKR: '₨', BDT: '৳', KES: 'KSh'
    };

    function syncForeignConversionHint() {
        if (!foreignConversionHint || !currencySelect || !amountInput) return;
        const code = (currencySelect.value || 'USD').toUpperCase();
        const rawAmount = Number.parseFloat(amountInput.value);
        const rate = Number(fxRatesToBase[code] || 0);
        if (code !== preferredBaseCurrency && Number.isFinite(rawAmount) && rawAmount > 0 && rate > 0) {
            const converted = (rawAmount * rate).toFixed(2);
            foreignConversionHint.textContent = `Billed in ${code} ${rawAmount.toFixed(2)} · ≈ ${preferredCurrencySymbol} ${converted} (${preferredBaseCurrency})`;
            foreignConversionHint.classList.remove('hidden');
        } else {
            foreignConversionHint.textContent = '';
            foreignConversionHint.classList.add('hidden');
        }
    }

    function syncCurrencySymbol() {
        if (!currencySelect || !amountCurrencySymbol) return;
        const code = (currencySelect.value || 'USD').toUpperCase();
        amountCurrencySymbol.textContent = currencySymbols[code] || code;
        syncForeignConversionHint();
    }

    if (currencySelect) {
        currencySelect.addEventListener('change', syncCurrencySymbol);
        syncCurrencySymbol();
    }
    if (amountInput) {
        amountInput.addEventListener('input', syncForeignConversionHint);
    }

    const typoAlert = document.getElementById('smartTypoAlert');
    const suggestedNameText = document.getElementById('suggestedNameText');
    const suggestedDomainText = document.getElementById('suggestedDomainText');
    const btnApplyTypo = document.getElementById('btnApplyTypoCorrection');
    const btnDismissTypo = document.getElementById('btnDismissTypo');
    const detectedAlert = document.getElementById('smartDetectedAlert');
    const detectedNameText = document.getElementById('detectedNameText');
    const tldWrapper = document.getElementById('tldSuggestionWrapper');
    const tldContainer = document.getElementById('tldPillsContainer');
    const commonTlds = ['.com', '.io', '.app', '.ai', '.co', '.org'];

    function renderTldPills(brandClean, selectedTld) {
        if (!tldWrapper || !tldContainer || !brandClean || brandClean.length < 2) {
            if (tldWrapper) tldWrapper.classList.add('hidden');
            return;
        }

        tldContainer.innerHTML = '';
        commonTlds.forEach(function(tld) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = tld === selectedTld
                ? 'rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-semibold text-white cursor-pointer'
                : 'rounded-full border border-zinc-300 px-2 py-0.5 text-[11px] font-medium text-zinc-600 hover:border-brand-400 dark:border-surface-700 dark:text-zinc-300 cursor-pointer';
            btn.textContent = tld;
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const newDomain = brandClean + tld;
                urlInput.value = 'https://' + newDomain;
                urlInput.dataset.autoInferred = 'true';
                if (!userEditedLogoManually) {
                    setPreviewWithFallbacks(getGoogleFaviconUrl(newDomain), newDomain);
                }
                renderTldPills(brandClean, tld);
            });
            tldContainer.appendChild(btn);
        });
        tldWrapper.classList.remove('hidden');
    }

    const serviceDatabase = @json($brandCatalog ?? []);
    const resolveIconEndpoint = @json(route('subscriptions.resolve_icon'));
    const isSandboxSession = @json(auth()->user()?->isSandbox() ?? false);
    const defaultPlaceholderSvg = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' fill='%2394a3b8' viewBox='0 0 16 16'><path d='M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zm0 14A6 6 0 1 1 8 2a6 6 0 0 1 0 12z'/></svg>";

    const isEditMode = @json(isset($subscription) && $subscription->exists);
    let currentPendingCorrection = null;
    let typoDismissedFor = '';
    let activeFetchController = null;
    let previewFallbackQueue = [];
    let userEditedLogoManually = isEditMode && Boolean(logoInput && logoInput.value.trim());
    let userEditedCategoryManually = isEditMode || Boolean(categorySelect && categorySelect.value);
    let userEditedCycleManually = isEditMode;

    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            userEditedCategoryManually = true;
        });
    }
    if (cycleSelect) {
        cycleSelect.addEventListener('change', function() {
            userEditedCycleManually = true;
        });
    }

    function levenshtein(a, b) {
        if (!a || !b) return (a || '').length + (b || '').length;
        if (a === b) return 0;
        const matrix = [];
        for (let i = 0; i <= b.length; i++) matrix[i] = [i];
        for (let j = 0; j <= a.length; j++) matrix[0][j] = j;

        for (let i = 1; i <= b.length; i++) {
            for (let j = 1; j <= a.length; j++) {
                matrix[i][j] = b.charAt(i - 1) === a.charAt(j - 1)
                    ? matrix[i - 1][j - 1]
                    : Math.min(matrix[i - 1][j - 1] + 1, matrix[i][j - 1] + 1, matrix[i - 1][j] + 1);
            }
        }
        return matrix[b.length][a.length];
    }

    function normalizeString(text) {
        if (!text) return '';
        return text.toLowerCase()
            .replace(/^https?:\/\//i, '')
            .replace(/^www\./i, '')
            .split('/')[0]
            .replace(/\.(com|org|net|io|so|app|us|tv|me|ai|co|health|fit|uk|my|sg|au|edu|gov)(\.[a-z]{2})?$/i, '')
            .replace(/[^a-z0-9]/g, '');
    }

    function extractCleanDomain(input) {
        if (!input) return '';
        let clean = input.trim().toLowerCase();
        clean = clean.replace(/^https?:\/\//i, '');
        clean = clean.split(/[/?#]/)[0];
        clean = clean.replace(/^www\./i, '');
        return clean;
    }

    function isValidDomain(domain) {
        return /^[a-z0-9.-]+\.[a-z]{2,}$/i.test(domain);
    }

    function getGoogleFaviconUrl(domain) {
        return 'https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=' + encodeURIComponent('https://' + domain) + '&size=128';
    }

    function getDuckDuckGoUrl(domain) {
        return 'https://icons.duckduckgo.com/ip3/' + encodeURIComponent(domain) + '.ico';
    }

    function getIconHorseUrl(domain) {
        return 'https://icon.horse/icon/' + encodeURIComponent(domain);
    }

    function setPreviewWithFallbacks(primaryUrl, domain) {
        if (!primaryUrl) return;
        const candidates = [
            primaryUrl,
            domain ? getGoogleFaviconUrl(domain) : null,
            domain ? getDuckDuckGoUrl(domain) : null,
            domain ? getIconHorseUrl(domain) : null,
        ].filter(Boolean);

        const unique = [...new Set(candidates)];
        const initial = unique.shift();
        previewFallbackQueue = unique;

        if (!userEditedLogoManually) logoInput.value = initial;
        previewImg.src = initial;
    }

    function applyCategoryAndCycle(service, force = false) {
        if (categorySelect && service.category && (force || !userEditedCategoryManually)) {
            for (let i = 0; i < categorySelect.options.length; i++) {
                const opt = categorySelect.options[i];
                if (opt.getAttribute('data-name') === service.category || opt.text.trim() === service.category) {
                    categorySelect.selectedIndex = i;
                    break;
                }
            }
        }
        if (cycleSelect && service.cycle && (force || !userEditedCycleManually)) {
            cycleSelect.value = service.cycle;
        }
    }

    function applyService(service, overwriteUrl = true, forceFields = true) {
        currentPendingCorrection = null;
        typoAlert.classList.add('hidden');
        if (tldWrapper) tldWrapper.classList.add('hidden');

        if (forceFields || !nameInput.value.trim()) {
            nameInput.value = service.name;
        }
        if (overwriteUrl) urlInput.value = 'https://' + service.domain;
        if (forceFields) {
            userEditedLogoManually = false;
        }
        if (!userEditedLogoManually) {
            setPreviewWithFallbacks(getGoogleFaviconUrl(service.domain), service.domain);
        }
        applyCategoryAndCycle(service, forceFields);

        if (detectedAlert && detectedNameText) {
            detectedNameText.textContent = service.name;
            detectedAlert.classList.remove('hidden');
            setTimeout(() => detectedAlert.classList.add('hidden'), 4000);
        }
    }

    function findExactServiceByDomain(domain) {
        const clean = extractCleanDomain(domain);
        return serviceDatabase.find((s) => s.domain === clean || clean.endsWith('.' + s.domain)) || null;
    }

    function checkFuzzyMatch(rawInput, isDomainInput = false) {
        const norm = normalizeString(rawInput);
        if (!norm || norm.length < 3) {
            typoAlert.classList.add('hidden');
            return null;
        }

        if (typoDismissedFor && typoDismissedFor === norm) return null;

        for (const s of serviceDatabase) {
            const sNorm = normalizeString(s.name);
            const dNorm = normalizeString(s.domain);
            if (norm === sNorm || norm === dNorm) {
                typoAlert.classList.add('hidden');
                return { type: 'exact', service: s };
            }
            if (s.aliases && s.aliases.includes(norm)) {
                return { type: 'typo', service: s, distance: 1 };
            }
        }

        if (isDomainInput) {
            typoAlert.classList.add('hidden');
            return null;
        }

        let bestMatch = null;
        let minDistance = 999;

        for (const s of serviceDatabase) {
            const dNorm = normalizeString(s.domain);
            if (dNorm.length < 4) continue;

            const candidates = [
                normalizeString(s.name),
                dNorm,
                ...(s.aliases || []).map(a => normalizeString(a)),
            ];

            for (const cand of candidates) {
                if (!cand || cand.length < 4) continue;
                const dist = levenshtein(norm, cand);
                if (dist < minDistance) {
                    minDistance = dist;
                    bestMatch = s;
                }
            }
        }

        const threshold = norm.length <= 4 ? 1 : 2;
        if (bestMatch && minDistance > 0 && minDistance <= threshold) {
            return { type: 'typo', service: bestMatch, distance: minDistance };
        }

        typoAlert.classList.add('hidden');
        return null;
    }

    function fetchResolvedIconForDomain(domain) {
        if (isSandboxSession || !isValidDomain(domain)) return;

        if (activeFetchController) activeFetchController.abort();
        activeFetchController = new AbortController();

        fetch(resolveIconEndpoint + '?domain=' + encodeURIComponent(domain), {
            headers: { 'Accept': 'application/json' },
            signal: activeFetchController.signal,
        })
            .then((res) => res.ok ? res.json() : null)
            .then((data) => {
                if (!data || !data.logo_url) return;
                setPreviewWithFallbacks(data.logo_url, data.domain || domain);

                if (data.matched_brand) {
                    if (!nameInput.value.trim()) nameInput.value = data.matched_brand.name;
                    applyCategoryAndCycle(data.matched_brand);
                }
            })
            .catch(() => {});
    }

    function autoDetectFromUrl(inputVal, normalizeUrlInput = false) {
        const domain = extractCleanDomain(inputVal);
        if (!domain) return;

        if (normalizeUrlInput && isValidDomain(domain)) urlInput.value = 'https://' + domain;

        const exactCatalogBrand = findExactServiceByDomain(domain);
        if (exactCatalogBrand) {
            applyService(exactCatalogBrand, normalizeUrlInput, false);
            return;
        }

        if (!isValidDomain(domain)) {
            const match = checkFuzzyMatch(domain, false);
            if (match && match.type === 'exact') applyService(match.service, normalizeUrlInput, false);
            else if (match && match.type === 'typo') showTypoSuggestion(match.service);
            return;
        }

        typoAlert.classList.add('hidden');
        userEditedLogoManually = false;
        setPreviewWithFallbacks(getGoogleFaviconUrl(domain), domain);
        fetchResolvedIconForDomain(domain);

        if (!nameInput.value.trim() && normalizeUrlInput) {
            const namePart = domain.split('.')[0];
            nameInput.value = namePart.charAt(0).toUpperCase() + namePart.slice(1);
        }
    }

    function showTypoSuggestion(service) {
        currentPendingCorrection = service;
        suggestedNameText.textContent = service.name;
        suggestedDomainText.textContent = service.domain;
        typoAlert.classList.remove('hidden');
    }

    let debounceTimer = null;
    nameInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            const val = nameInput.value.trim();
            if (!val) {
                typoAlert.classList.add('hidden');
                return;
            }

            if (val.includes('.') && !val.includes(' ')) {
                autoDetectFromUrl(val, false);
                return;
            }

            const match = checkFuzzyMatch(val, false);
            if (match && match.type === 'exact') {
                applyService(match.service, !urlInput.value.trim() || urlInput.dataset.autoInferred === 'true', false);
                if (tldWrapper) tldWrapper.classList.add('hidden');
            } else if (match && match.type === 'typo') {
                showTypoSuggestion(match.service);
                if (tldWrapper) tldWrapper.classList.add('hidden');
            } else {
                typoAlert.classList.add('hidden');
                const clean = normalizeString(val);
                if (clean && clean.length >= 2) {
                    const candidateDomain = clean + '.com';
                    if (!urlInput.value.trim() || urlInput.dataset.autoInferred === 'true') {
                        urlInput.value = 'https://' + candidateDomain;
                        urlInput.dataset.autoInferred = 'true';
                    }
                    if (!userEditedLogoManually) {
                        setPreviewWithFallbacks(getGoogleFaviconUrl(candidateDomain), candidateDomain);
                    }
                    renderTldPills(clean, '.com');
                } else if (tldWrapper) {
                    tldWrapper.classList.add('hidden');
                }
            }
        }, 200);
    });

    urlInput.addEventListener('input', function() {
        this.dataset.autoInferred = 'false';
        if (tldWrapper) tldWrapper.classList.add('hidden');
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            const val = urlInput.value.trim();
            if (!val) {
                typoAlert.classList.add('hidden');
                return;
            }
            autoDetectFromUrl(val, false);
        }, 250);
    });

    urlInput.addEventListener('blur', function() {
        if (this.value.trim()) autoDetectFromUrl(this.value, true);
    });

    if (btnFetchIcon) {
        btnFetchIcon.addEventListener('click', function() {
            if (urlInput.value.trim()) {
                userEditedLogoManually = false;
                autoDetectFromUrl(urlInput.value, true);
            }
        });
    }

    if (btnToggleCustomLogo && customLogoWrapper) {
        btnToggleCustomLogo.addEventListener('click', function() {
            customLogoWrapper.classList.toggle('hidden');
            if (!customLogoWrapper.classList.contains('hidden')) logoInput.focus();
        });
    }

    const trialToggle = document.getElementById('sub_is_trial');
    const trialWrapper = document.getElementById('trialEndDateWrapper');
    if (trialToggle && trialWrapper) {
        trialToggle.addEventListener('change', function() {
            trialWrapper.classList.toggle('hidden', !this.checked);
        });
    }

    logoInput.addEventListener('input', function() {
        const customUrl = this.value.trim();
        userEditedLogoManually = customUrl.length > 0;
        previewFallbackQueue = [];
        previewImg.src = customUrl || defaultPlaceholderSvg;
    });

    btnApplyTypo.addEventListener('click', function() {
        if (currentPendingCorrection) applyService(currentPendingCorrection, true);
    });

    btnDismissTypo.addEventListener('click', function() {
        const val = nameInput.value.trim() || urlInput.value.trim();
        typoDismissedFor = normalizeString(val);
        typoAlert.classList.add('hidden');
    });

    document.querySelectorAll('.quick-brand-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            applyService({
                name: this.getAttribute('data-name'),
                domain: extractCleanDomain(this.getAttribute('data-url')),
                category: this.getAttribute('data-category'),
                cycle: this.getAttribute('data-cycle'),
            }, true);
        });
    });

    if (previewImg) {
        previewImg.addEventListener('error', function() {
            if (previewFallbackQueue.length > 0) {
                const nextUrl = previewFallbackQueue.shift();
                if (!userEditedLogoManually) logoInput.value = nextUrl;
                this.src = nextUrl;
                return;
            }
            this.src = defaultPlaceholderSvg;
        });
    }

    if (btnPlusMonth && startDateInput && nextDateInput) {
        btnPlusMonth.addEventListener('click', function() {
            let year, month, day;
            if (/^\d{4}-\d{2}-\d{2}$/.test(startDateInput.value)) {
                [year, month, day] = startDateInput.value.split('-').map(Number);
            } else {
                const now = new Date();
                year = now.getFullYear();
                month = now.getMonth() + 1;
                day = now.getDate();
            }
            const targetYear = month === 12 ? year + 1 : year;
            const targetMonth = month === 12 ? 1 : month + 1;
            const maxDay = new Date(targetYear, targetMonth, 0).getDate();
            const clampedDay = Math.min(day, maxDay);
            const m = String(targetMonth).padStart(2, '0');
            const d = String(clampedDay).padStart(2, '0');
            nextDateInput.value = `${targetYear}-${m}-${d}`;
        });
    }
});
</script>
@endpush
