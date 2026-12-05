{{-- Ephemeral In-Memory Multimodal Vision AI Receipt & PDF Scanner (Zero Disk / Zero DB Blob) --}}
<div id="receiptScanner" class="ss-card mb-5 border-l-4 border-l-indigo-500 p-5">
    <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900 dark:text-white">
                <i class="bi bi-file-earmark-medical text-indigo-500"></i><span>AI Receipt &amp; PDF Auto-Scanner</span>
            </h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Upload a billing screenshot, photo, or PDF invoice to auto-fill your subscription details and check for price changes. Files are never stored.
            </p>
        </div>
        <span class="ss-badge border border-emerald-500/30 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300">
            <i class="bi bi-shield-check"></i>Private · Not Stored
        </span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <input type="file" id="receiptFileInput"
               class="block w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-xs text-slate-600 file:mr-3 file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 sm:max-w-xs dark:border-slate-700 dark:bg-[#0d1320] dark:text-slate-300 dark:file:bg-indigo-500/20 dark:file:text-indigo-300"
               accept="image/jpeg,image/png,image/webp,application/pdf"
               aria-label="Upload subscription receipt image or PDF">
        <button type="button" id="btnScanReceipt" class="ss-btn ss-btn-primary flex-1 px-3 py-2 text-xs whitespace-nowrap sm:flex-none">
            <i class="bi bi-stars"></i><span>Scan &amp; Pre-Fill</span>
        </button>
        @if(auth()->user()?->isSandbox())
            <button type="button" id="btnSandboxDemoScan" class="ss-btn ss-btn-outline-primary flex-1 px-3 py-2 text-xs whitespace-nowrap sm:flex-none">
                <i class="bi bi-play-circle"></i><span><span class="hidden sm:inline">Try </span>Sample Receipt</span>
            </button>
        @endif
        <span id="scannerSpinner" class="hidden items-center gap-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400">
            <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-indigo-500 border-t-transparent" aria-hidden="true"></span>
            <span>Analyzing receipt...</span>
        </span>
    </div>
    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Allowed: JPG, PNG, WebP, or PDF up to 4 MB. Personal card numbers and addresses are automatically excluded.</p>

    {{-- Error Alert --}}
    <div id="scanErrorAlert" class="mt-3 hidden rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-2.5 text-xs font-medium text-rose-700 dark:text-rose-300" role="alert"></div>

    {{-- Duplicate Receipt Guard Alert --}}
    <div id="scanDuplicateAlert" class="mt-3 hidden rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-800 dark:text-amber-200" role="alert">
        <i class="bi bi-exclamation-triangle-fill mr-1 text-amber-500"></i>
        <strong>Duplicate Receipt Detected:</strong>
        <span id="scanDuplicateText"></span>
    </div>

    {{-- Verified HITL Result Banner --}}
    <div id="scanSuccessBanner" class="mt-3 hidden rounded-2xl border border-emerald-500/35 bg-emerald-500/10 p-4 text-xs text-emerald-900 dark:text-emerald-100" aria-live="polite">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <i class="bi bi-check-circle-fill text-emerald-500"></i>
                <strong>Receipt Extracted — Review &amp; Accept to Save</strong>
                <span id="scanModelBadge" class="ss-badge bg-slate-900/15 text-slate-700 dark:bg-white/15 dark:text-slate-200"></span>
            </div>
            <span id="scanConfidenceBadge" class="ss-badge bg-emerald-600 text-white">Confidence: --%</span>
        </div>

        <div id="scanExtractedSummary" class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-slate-800 dark:border-slate-700 dark:bg-[#0d1320] dark:text-slate-200"></div>
        <div id="scanFieldBadges" class="mt-2 flex flex-wrap gap-1.5"></div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-emerald-500/25 pt-3">
            <span class="text-slate-600 dark:text-slate-300">
                <i class="bi bi-shield-check mr-1 text-emerald-500"></i>Form auto-filled below. Nothing is saved until you accept.
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnAcceptAndSaveScan" class="ss-btn-sm bg-emerald-600 px-3 py-1.5 text-white hover:bg-emerald-500">
                    <i class="bi bi-check2-circle"></i><span>Accept &amp; Save Subscription</span>
                </button>
                <button type="button" id="btnReviewScanForm" class="ss-btn-sm ss-btn-secondary py-1.5">
                    <i class="bi bi-pencil-square"></i><span>Edit Details Below</span>
                </button>
                <button type="button" id="btnDiscardScan" class="px-1.5 py-1 text-xs font-semibold text-rose-600 hover:text-rose-500 dark:text-rose-400 cursor-pointer">
                    Discard
                </button>
            </div>
        </div>
    </div>

    {{-- Matched Existing Subscription Action Card --}}
    <div id="scanMatchedCard" class="mt-3 hidden rounded-2xl border border-amber-500/40 bg-amber-500/8 p-4">
        <div class="mb-2 flex flex-wrap items-start justify-between gap-3">
            <div>
                <span class="ss-badge mb-1 bg-amber-400 text-slate-950">
                    <i class="bi bi-arrow-left-right"></i>Existing Subscription Match
                </span>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white" id="scanMatchedTitle">Matched Subscription</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300" id="scanMatchedSubtitle"></p>
            </div>
            <form id="scanApplyExistingForm" method="POST" action="#">
                @csrf
                <input type="hidden" name="amount" id="applyAmount">
                <input type="hidden" name="currency" id="applyCurrency">
                <input type="hidden" name="billing_cycle" id="applyCycle">
                <input type="hidden" name="next_billing_date" id="applyNextDate">
                <input type="hidden" name="ai_audit_id" id="applyAuditId">
                <input type="hidden" name="input_source" id="applyInputSource" value="ai_pdf">
                <button type="submit" class="ss-btn-sm bg-amber-400 px-3 py-2 text-slate-950 hover:bg-amber-300">
                    <i class="bi bi-check2-all"></i><span>Accept &amp; Update Existing Subscription</span>
                </button>
            </form>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400">Or click <strong>Accept &amp; Save Subscription</strong> above / edit below to save as a separate subscription.</p>
    </div>
</div>

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('receiptFileInput');
    const btnScan = document.getElementById('btnScanReceipt');
    const btnSandboxDemo = document.getElementById('btnSandboxDemoScan');
    const spinner = document.getElementById('scannerSpinner');
    const errorAlert = document.getElementById('scanErrorAlert');
    const duplicateAlert = document.getElementById('scanDuplicateAlert');
    const duplicateText = document.getElementById('scanDuplicateText');
    const successBanner = document.getElementById('scanSuccessBanner');
    const extractedSummary = document.getElementById('scanExtractedSummary');
    const modelBadge = document.getElementById('scanModelBadge');
    const confidenceBadge = document.getElementById('scanConfidenceBadge');
    const fieldBadges = document.getElementById('scanFieldBadges');
    const matchedCard = document.getElementById('scanMatchedCard');
    const matchedTitle = document.getElementById('scanMatchedTitle');
    const matchedSubtitle = document.getElementById('scanMatchedSubtitle');
    const applyForm = document.getElementById('scanApplyExistingForm');
    const btnAcceptAndSave = document.getElementById('btnAcceptAndSaveScan');
    const btnReviewForm = document.getElementById('btnReviewScanForm');
    const btnDiscardScan = document.getElementById('btnDiscardScan');
    const createForm = document.getElementById('subscriptionCreateForm');

    const scanEndpoint = @json(route('subscriptions.scan_receipt'));
    const csrfToken = @json(csrf_token());

    function resetAlerts() {
        errorAlert.classList.add('hidden');
        duplicateAlert.classList.add('hidden');
        successBanner.classList.add('hidden');
        matchedCard.classList.add('hidden');
        fieldBadges.innerHTML = '';
        if (extractedSummary) extractedSummary.innerHTML = '';
    }

    function setLoading(loading) {
        btnScan.disabled = loading;
        if (btnSandboxDemo) btnSandboxDemo.disabled = loading;
        spinner.classList.toggle('hidden', !loading);
        spinner.classList.toggle('inline-flex', loading);
    }

    function highlightField(el) {
        if (!el) return;
        el.classList.add('ring-2', 'ring-indigo-500');
        setTimeout(() => el.classList.remove('ring-2', 'ring-indigo-500'), 4000);
    }

    function appendSummaryItem(label, value) {
        if (!extractedSummary || !value) return;
        const item = document.createElement('div');
        const lbl = document.createElement('span');
        lbl.className = 'mr-1 text-slate-500 dark:text-slate-400';
        lbl.textContent = label + ':';
        const val = document.createElement('strong');
        val.textContent = value;
        item.appendChild(lbl);
        item.appendChild(val);
        extractedSummary.appendChild(item);
    }

    function applyExtractedToForm(data) {
        const ex = data.extracted;
        if (!ex) return;

        const nameEl = document.getElementById('sub_name');
        const amountEl = document.getElementById('sub_amount');
        const currencyEl = document.getElementById('sub_currency');
        const cycleEl = document.getElementById('sub_billing_cycle');
        const startEl = document.getElementById('sub_start_date');
        const nextEl = document.getElementById('sub_next_billing_date');
        const urlEl = document.getElementById('sub_website_url');
        const cancelEl = document.getElementById('sub_cancellation_url');
        const logoEl = document.getElementById('sub_logo_url');
        const previewEl = document.getElementById('liveLogoPreview');
        const catEl = document.getElementById('sub_category_id');
        const descEl = document.getElementById('sub_description');
        const trialEl = document.getElementById('sub_is_trial');
        const trialDateEl = document.getElementById('sub_trial_ends_at');
        const trialWrap = document.getElementById('trialEndDateWrapper');
        const sourceEl = document.getElementById('sub_input_source');
        const auditEl = document.getElementById('sub_ai_audit_id');

        if (nameEl) { nameEl.value = ex.name || ''; if (ex.name) highlightField(nameEl); }
        if (amountEl) { amountEl.value = ex.amount || ''; if (ex.amount) highlightField(amountEl); }
        if (currencyEl && ex.currency) {
            currencyEl.value = ex.currency;
            currencyEl.dispatchEvent(new Event('change'));
            highlightField(currencyEl);
        }
        if (cycleEl && ex.billing_cycle) { cycleEl.value = ex.billing_cycle; highlightField(cycleEl); }
        if (startEl && ex.start_date) { startEl.value = ex.start_date; highlightField(startEl); }
        if (nextEl && ex.next_billing_date) { nextEl.value = ex.next_billing_date; highlightField(nextEl); }
        if (urlEl) {
            urlEl.value = ex.website_url || '';
            urlEl.dataset.autoInferred = 'false';
            if (ex.website_url) highlightField(urlEl);
        }
        if (cancelEl) { cancelEl.value = ex.cancellation_url || ''; if (ex.cancellation_url) highlightField(cancelEl); }
        if (logoEl) { logoEl.value = ex.logo_url || ''; }
        if (previewEl && ex.logo_url) { previewEl.src = ex.logo_url; }
        if (catEl) {
            catEl.value = ex.category_id ? String(ex.category_id) : '';
            if (ex.category_id) highlightField(catEl);
        }
        if (descEl) { descEl.value = ex.description || ''; }
        if (trialEl) {
            trialEl.checked = Boolean(ex.is_trial);
            if (trialWrap) trialWrap.classList.toggle('hidden', !trialEl.checked);
        }
        if (trialDateEl) { trialDateEl.value = ex.trial_ends_at || ''; }
        if (sourceEl && data.input_source) { sourceEl.value = data.input_source; }
        if (auditEl) { auditEl.value = data.audit_id ? String(data.audit_id) : ''; }

        const cycleLabels = {
            weekly: 'Weekly',
            monthly: 'Monthly',
            quarterly: 'Quarterly',
            semi_annual: 'Semi-Annual',
            annual: 'Annual',
        };
        if (extractedSummary) {
            extractedSummary.innerHTML = '';
            appendSummaryItem('Service', ex.name || 'Needs review');
            appendSummaryItem('Amount', (ex.currency || '') + ' ' + (ex.amount || '0.00'));
            appendSummaryItem('Cycle', cycleLabels[ex.billing_cycle] || ex.billing_cycle || 'Monthly');
            appendSummaryItem('Next Renewal', ex.next_billing_date || '—');
            if (ex.category_name) appendSummaryItem('Category', ex.category_name);
            if (ex.is_trial) appendSummaryItem('Trial Ends', ex.trial_ends_at || 'Yes');
        }

        modelBadge.textContent = data.sandbox_simulated ? 'Demo Sample' : (data.model_used || 'SubShield AI');
        confidenceBadge.textContent = 'Overall Confidence: ' + Number(ex.confidence_score || 0).toFixed(0) + '%';

        const fieldConf = ex.field_confidence || {};
        Object.keys(fieldConf).forEach(function (fieldKey) {
            const pill = document.createElement('span');
            pill.className = 'ss-badge border border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
            pill.textContent = fieldKey.replace(/_/g, ' ') + ': ' + fieldConf[fieldKey] + '%';
            fieldBadges.appendChild(pill);
        });
        successBanner.classList.remove('hidden');

        if (data.matched_subscription) {
            const m = data.matched_subscription;
            matchedTitle.textContent = m.name + ' (Current: ' + m.current_currency + ' ' + m.current_amount + ' -> Scanned: ' + m.new_currency + ' ' + m.new_amount + ')';
            let subText = 'Next renewal will update automatically to ' + ex.next_billing_date + ' and record a billing ledger entry.';
            if (m.price_delta !== null && m.price_delta > 0) {
                subText = 'Price hike of +' + m.symbol + Number(m.price_delta).toFixed(2) + ' (+' + m.price_change_percent + '%) detected! Click to accept, update & log price creep.';
            } else if (m.price_delta !== null && m.price_delta < 0) {
                subText = 'Price reduction of ' + m.symbol + Number(m.price_delta).toFixed(2) + ' (' + m.price_change_percent + '%) detected.';
            }
            matchedSubtitle.textContent = subText;

            applyForm.action = m.apply_url;
            document.getElementById('applyAmount').value = ex.amount;
            document.getElementById('applyCurrency').value = ex.currency;
            document.getElementById('applyCycle').value = ex.billing_cycle;
            document.getElementById('applyNextDate').value = ex.next_billing_date;
            document.getElementById('applyAuditId').value = data.audit_id ? String(data.audit_id) : '';
            document.getElementById('applyInputSource').value = data.input_source || 'ai_pdf';
            matchedCard.classList.remove('hidden');
        }
    }

    if (btnAcceptAndSave && createForm) {
        btnAcceptAndSave.addEventListener('click', function () {
            if (!createForm.reportValidity()) {
                createForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            btnAcceptAndSave.disabled = true;
            btnAcceptAndSave.innerHTML = '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-white border-t-transparent" aria-hidden="true"></span><span>Saving...</span>';
            createForm.submit();
        });
    }

    if (btnReviewForm && createForm) {
        btnReviewForm.addEventListener('click', function () {
            createForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
            const nameEl = document.getElementById('sub_name');
            if (nameEl) setTimeout(() => nameEl.focus(), 300);
        });
    }

    if (btnDiscardScan) {
        btnDiscardScan.addEventListener('click', function () {
            resetAlerts();
            const sourceEl = document.getElementById('sub_input_source');
            const auditEl = document.getElementById('sub_ai_audit_id');
            if (sourceEl) sourceEl.value = 'manual';
            if (auditEl) auditEl.value = '';
            if (fileInput) fileInput.value = '';
        });
    }

    async function rasterizePdfFirstPage(pdfFile) {
        try {
            if (!window.pdfjsLib) {
                await new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = '/vendor/pdfjs/pdf.min.js?v=3.11.174';
                    s.onload = resolve;
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
            }
            if (!window.pdfjsLib) return pdfFile;
            const buffer = await pdfFile.arrayBuffer();
            const pdf = await window.pdfjsLib.getDocument({ data: buffer, disableWorker: true }).promise;
            const page = await pdf.getPage(1);
            const viewport = page.getViewport({ scale: 1.8 });
            const canvas = document.createElement('canvas');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
            let blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
            let outName = pdfFile.name.replace(/\.pdf$/i, '.png');
            let outType = 'image/png';
            if (blob && blob.size > 3500000) {
                blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));
                outName = pdfFile.name.replace(/\.pdf$/i, '.jpg');
                outType = 'image/jpeg';
            }
            // Immediately release rendered receipt pixels from browser memory
            canvas.width = 0;
            canvas.height = 0;
            if (!blob) return pdfFile;
            return new File([blob], outName, { type: outType });
        } catch (e) {
            return pdfFile;
        }
    }

    async function runScan(allowEmptyForSandbox) {
        resetAlerts();
        let file = fileInput.files && fileInput.files[0];

        if (!file && !allowEmptyForSandbox) {
            errorAlert.textContent = 'Please select a receipt image (JPG/PNG/WebP) or PDF invoice first.';
            errorAlert.classList.remove('hidden');
            return;
        }

        setLoading(true);
        try {
            const formData = new FormData();
            if (file) {
                if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
                    file = await rasterizePdfFirstPage(file);
                }
                formData.append('receipt', file);
            }

            const response = await fetch(scanEndpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const data = await response.json();
            if (!response.ok) {
                const msg = (data.errors && data.errors.receipt && data.errors.receipt[0])
                    || data.message
                    || 'Receipt scan failed.';
                errorAlert.textContent = msg;
                errorAlert.classList.remove('hidden');
                return;
            }

            if (data.duplicate_receipt) {
                const target = data.existing_subscription_name
                    ? ' This exact receipt was already verified for "' + data.existing_subscription_name + '".'
                    : ' This exact receipt was already verified earlier.';
                duplicateText.textContent = target + ' AI scan was skipped to protect your quota.';
                duplicateAlert.classList.remove('hidden');
                return;
            }

            applyExtractedToForm(data);
        } catch (err) {
            errorAlert.textContent = 'Network or server error while analyzing receipt. Please enter fields manually.';
            errorAlert.classList.remove('hidden');
        } finally {
            // Clear uploaded receipt reference from the file input immediately after extraction
            if (fileInput) fileInput.value = '';
            setLoading(false);
        }
    }

    if (btnScan) btnScan.addEventListener('click', () => runScan(false));
    if (btnSandboxDemo) btnSandboxDemo.addEventListener('click', () => runScan(true));
});
</script>
@endpush
