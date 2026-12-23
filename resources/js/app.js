import Alpine from '@alpinejs/csp';

// ── CSP-safe Alpine UI components (strict property/method bindings only) ──
function focusFirstInDialog(root) {
    if (!root) return;
    let dialog = null;
    if (root.matches?.('dialog')) {
        dialog = root;
    } else if (root.querySelectorAll) {
        const dialogs = Array.from(root.querySelectorAll('dialog'));
        dialog = dialogs.find((d) => window.getComputedStyle(d).display !== 'none') || null;
    }
    if (!dialog) return;
    const focusable = dialog.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([data-modal-backdrop]):not([disabled]), a[href]');
    focusable?.focus?.();
}

Alpine.data('appShell', () => ({
    installGuideOpen: false,
    isIosGuide: false,
    isOtherGuide: true,
    isOffline: typeof navigator !== 'undefined' ? !navigator.onLine : false,
    lastTrigger: null,
    init() {
        window.addEventListener('online', () => {
            this.isOffline = false;
        });
        window.addEventListener('offline', () => {
            this.isOffline = true;
        });
        window.addEventListener('subshield:open-install-guide', (event) => {
            this.lastTrigger = document.activeElement;
            const ios = event.detail?.mode === 'ios';
            this.isIosGuide = ios;
            this.isOtherGuide = !ios;
            this.installGuideOpen = true;
            this.$nextTick(() => focusFirstInDialog(document.getElementById('appInstallGuideModal')));
        });
    },
    closeInstallGuide() {
        if (!this.installGuideOpen) return;
        this.installGuideOpen = false;
        this.lastTrigger?.focus?.();
        this.lastTrigger = null;
    },
}));

Alpine.data('splashShell', () => ({
    navOpen: false,
    installGuideOpen: false,
    isIosGuide: false,
    isOtherGuide: true,
    lastTrigger: null,
    init() {
        window.addEventListener('subshield:open-install-guide', (event) => {
            this.lastTrigger = document.activeElement;
            const ios = event.detail?.mode === 'ios';
            this.isIosGuide = ios;
            this.isOtherGuide = !ios;
            this.installGuideOpen = true;
            this.$nextTick(() => focusFirstInDialog(document.getElementById('pwaInstallGuideModal')));
        });
    },
    toggleNav() {
        this.navOpen = !this.navOpen;
    },
    closeNav() {
        this.navOpen = false;
    },
    closeInstallGuide() {
        if (!this.installGuideOpen) return;
        this.installGuideOpen = false;
        this.lastTrigger?.focus?.();
        this.lastTrigger = null;
    },
    handleEscape() {
        if (this.installGuideOpen) {
            this.closeInstallGuide();
        }
        if (this.navOpen) {
            this.navOpen = false;
        }
    },
}));

Alpine.data('dismissible', () => ({
    open: true,
    close() {
        this.open = false;
    },
}));

Alpine.data('disclosure', () => ({
    open: false,
    lastTrigger: null,
    toggle() {
        if (this.open) {
            this.hide();
        } else {
            this.show();
        }
    },
    show() {
        this.lastTrigger = document.activeElement;
        this.open = true;
        this.$nextTick(() => focusFirstInDialog(this.$el));
    },
    hide() {
        if (!this.open) return;
        this.open = false;
        this.lastTrigger?.focus?.();
        this.lastTrigger = null;
    },
}));

Alpine.data('openDisclosure', () => ({
    open: true,
    lastTrigger: null,
    init() {
        this.$nextTick(() => focusFirstInDialog(this.$el));
    },
    toggle() {
        if (this.open) {
            this.hide();
        } else {
            this.show();
        }
    },
    show() {
        this.lastTrigger = document.activeElement;
        this.open = true;
        this.$nextTick(() => focusFirstInDialog(this.$el));
    },
    hide() {
        if (!this.open) return;
        this.open = false;
        this.lastTrigger?.focus?.();
        this.lastTrigger = null;
    },
}));

window.Alpine = Alpine;
Alpine.start();

// ── Close native <details data-ss-dropdown> menus on outside click or Escape ──
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-ss-dropdown][open]').forEach((el) => {
        if (!el.contains(event.target)) {
            el.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('details[data-ss-dropdown][open]').forEach((el) => {
            el.removeAttribute('open');
        });
    }
});

document.addEventListener('change', (event) => {
    const target = event.target;
    if (target instanceof HTMLInputElement && target.getAttribute('role') === 'switch') {
        target.setAttribute('aria-checked', target.checked ? 'true' : 'false');
    }
});

// ── Snappy Navigation: Universal Link Prefetcher + Instant Top Progress Bar ──
(function initSnappyNavigation() {
    const prefetched = new Set();
    const saveData = Boolean(navigator.connection?.saveData);

    function isPrefetchableAnchor(anchor) {
        if (!anchor?.href) return false;
        if (anchor.target && anchor.target !== '_self') return false;
        if (anchor.hasAttribute('download') || 'noPrefetch' in anchor.dataset) return false;

        let url;
        try {
            url = new URL(anchor.href, window.location.origin);
        } catch {
            return false;
        }

        if (url.origin !== window.location.origin) return false;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return false;
        if (url.hash && url.pathname === window.location.pathname) return false;
        if (/^\/(?:logout|api\/)/.test(url.pathname) || /\/(?:export|renew|apply-receipt)/.test(url.pathname)) return false;

        return true;
    }

    function prefetchUrl(href) {
        if (saveData || prefetched.has(href)) return;
        prefetched.add(href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = href;
        document.head.appendChild(link);
    }

    const supportsSpeculation = typeof HTMLScriptElement !== 'undefined' && HTMLScriptElement.supports?.('speculationrules');
    let hoverTimer = null;

    function handleHoverPrefetch(event) {
        if (supportsSpeculation) return;
        const anchor = event.target?.closest?.('a[href]') ?? null;
        if (!isPrefetchableAnchor(anchor)) return;
        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(() => prefetchUrl(anchor.href), 120);
    }

    function cancelHoverPrefetch() {
        if (hoverTimer) {
            clearTimeout(hoverTimer);
            hoverTimer = null;
        }
    }

    function handleIntentPrefetch(event) {
        if (supportsSpeculation) return;
        const anchor = event.target?.closest?.('a[href]') ?? null;
        if (isPrefetchableAnchor(anchor)) {
            prefetchUrl(anchor.href);
        }
    }

    document.addEventListener('pointerenter', handleHoverPrefetch, { capture: true, passive: true });
    document.addEventListener('pointerleave', cancelHoverPrefetch, { capture: true, passive: true });
    document.addEventListener('touchstart', handleIntentPrefetch, { capture: true, passive: true });
    document.addEventListener('pointerdown', handleIntentPrefetch, { capture: true, passive: true });

    // Instant visual feedback bar on navigation click so transitions never feel frozen
    let bar = null;
    function showNavProgress() {
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'ssNavProgress';
            bar.className = 'ss-nav-progress';
            document.body.appendChild(bar);
        }
        bar.classList.remove('ss-nav-progress-done');
        bar.classList.add('ss-nav-progress-active');
    }

    function resetNavProgress() {
        if (bar) {
            bar.classList.remove('ss-nav-progress-active');
            bar.classList.add('ss-nav-progress-done');
        }
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const anchor = event.target?.closest?.('a[href]') ?? null;
        if (isPrefetchableAnchor(anchor)) {
            showNavProgress();
        }
    });

    window.addEventListener('pageshow', resetNavProgress);
})();

// ── Floating SubShield AI Concierge & Copilot Widget (Cached in Vite Bundle) ──
(function initSubshieldAiWidget() {
    if (typeof document === 'undefined') return;
    const widget = document.getElementById('subshieldAiWidget');
    if (!widget) return;

    const csrfToken = widget.dataset.csrf || '';
    const endpoint = widget.dataset.endpoint || '';
    const toggleBtn = document.getElementById('ssAiToggleBtn');
    const windowPane = document.getElementById('ssAiWindow');
    const closeBtn = document.getElementById('ssAiCloseBtn');
    const resetBtn = document.getElementById('ssAiResetBtn');
    const messagesBox = document.getElementById('ssAiMessages');
    const input = document.getElementById('ssAiInput');
    const sendBtn = document.getElementById('ssAiSendBtn');
    const form = document.getElementById('ssAiForm');
    const typing = document.getElementById('ssAiTyping');
    const counter = document.getElementById('ssAiCounter');
    const bubbleDot = document.getElementById('ssAiBubbleDot');
    const bubbleIcon = document.getElementById('ssAiBubbleIcon');

    let isOpen = false;
    let isSending = false;
    const initialHtml = messagesBox?.innerHTML ?? '';
    const MAX_DOM_MESSAGES = 40;

    function scrollToBottom() {
        if (messagesBox) {
            messagesBox.scrollTop = messagesBox.scrollHeight;
        }
    }

    function toggleChat(open) {
        isOpen = open === undefined ? !isOpen : open;
        widget.classList.toggle('ss-ai-open', isOpen);
        toggleBtn?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (isOpen) {
            document.getElementById('a11yWidgetDetails')?.removeAttribute('open');
            windowPane.setAttribute('open', '');
            windowPane.style.display = 'flex';
            bubbleIcon.className = 'bi bi-x-lg ss-ai-bubble-icon';
            if (bubbleDot) bubbleDot.style.display = 'none';
            if (window.innerWidth >= 768) {
                setTimeout(() => input.focus(), 100);
            }
            if (messagesBox?.querySelector('.ss-ai-msg-user')) {
                scrollToBottom();
            } else if (messagesBox) {
                messagesBox.scrollTop = 0;
            }
        } else {
            windowPane.removeAttribute('open');
            windowPane.style.display = 'none';
            bubbleIcon.className = 'bi bi-chat-square-text ss-ai-bubble-icon';
        }
    }

    window.addEventListener('subshield:a11y-opened', () => {
        if (isOpen) toggleChat(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) {
            toggleChat(false);
            toggleBtn?.focus();
        }
    });

    function updateCounter() {
        const len = input.value.length;
        counter.textContent = `${len}/250`;
        sendBtn.disabled = len === 0 || isSending;
    }

    function pruneOldMessages() {
        if (!messagesBox) return;
        let items = messagesBox.querySelectorAll('.ss-ai-msg');
        while (items.length > MAX_DOM_MESSAGES) {
            items[0].remove();
            items = messagesBox.querySelectorAll('.ss-ai-msg');
        }
    }

    function appendUserMessage(text) {
        const wrap = document.createElement('div');
        wrap.className = 'ss-ai-msg ss-ai-msg-user';
        const bubble = document.createElement('div');
        bubble.className = 'ss-ai-bubble-user';
        bubble.textContent = text;
        wrap.appendChild(bubble);
        messagesBox.appendChild(wrap);
        pruneOldMessages();
        scrollToBottom();
    }

    function appendFormattedInline(parent, text) {
        const tokenRegex = /(\*\*[^*]+\*\*|<(?:b|strong|i|em)>[\s\S]*?<\/(?:b|strong|i|em)>|<br\s*\/?>)/gi;
        let lastIndex = 0;
        let match;
        while ((match = tokenRegex.exec(text)) !== null) {
            if (match.index > lastIndex) {
                parent.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
            }
            const token = match[0];
            if (/^<br/i.test(token)) {
                parent.appendChild(document.createElement('br'));
            } else if (token.startsWith('**') && token.endsWith('**')) {
                const strongMd = document.createElement('strong');
                strongMd.textContent = token.slice(2, -2);
                parent.appendChild(strongMd);
            } else if (/^<(?:b|strong)>/i.test(token)) {
                const strongTag = document.createElement('strong');
                strongTag.textContent = token.replaceAll(/(?:^<(?:b|strong)>)|(?:<\/(?:b|strong)>$)/gi, '');
                parent.appendChild(strongTag);
            } else {
                const emTag = document.createElement('em');
                emTag.textContent = token.replaceAll(/(?:^<(?:i|em)>)|(?:<\/(?:i|em)>$)/gi, '');
                parent.appendChild(emTag);
            }
            lastIndex = tokenRegex.lastIndex;
        }
        if (lastIndex < text.length) {
            parent.appendChild(document.createTextNode(text.slice(lastIndex)));
        }
    }

    function buildSafeAiFragment(rawText) {
        const frag = document.createDocumentFragment();
        const listBlockRegex = /<(ul|ol)>([\s\S]*?)<\/\1>/gi;
        let lastIndex = 0;
        let match;
        while ((match = listBlockRegex.exec(rawText)) !== null) {
            if (match.index > lastIndex) {
                appendFormattedInline(frag, rawText.slice(lastIndex, match.index));
            }
            const listEl = document.createElement(match[1].toLowerCase() === 'ol' ? 'ol' : 'ul');
            const itemRegex = /<li>([\s\S]*?)<\/li>/gi;
            let itemMatch;
            while ((itemMatch = itemRegex.exec(match[2])) !== null) {
                const li = document.createElement('li');
                appendFormattedInline(li, itemMatch[1]);
                listEl.appendChild(li);
            }
            frag.appendChild(listEl);
            lastIndex = listBlockRegex.lastIndex;
        }
        if (lastIndex < rawText.length) {
            appendFormattedInline(frag, rawText.slice(lastIndex));
        }
        return frag;
    }

    function buildConciergeChallengeHeader() {
        const serverChallenge = widget.dataset.botChallenge || '';
        if (!serverChallenge) return '';
        try {
            return btoa(JSON.stringify({
                c: serverChallenge,
                sw: window.screen?.width ?? 0,
                sh: window.screen?.height ?? 0,
                cd: window.screen?.colorDepth ?? 0,
                tp: navigator.maxTouchPoints || 0,
                hc: navigator.hardwareConcurrency || 1,
                tz: new Date().getTimezoneOffset(),
            }));
        } catch {
            return '';
        }
    }

    function appendAiMessage(rawText) {
        const wrap = document.createElement('div');
        wrap.className = 'ss-ai-msg ss-ai-msg-ai';
        const bubble = document.createElement('div');
        bubble.className = 'ss-ai-bubble-ai';
        bubble.appendChild(buildSafeAiFragment(String(rawText || '')));
        wrap.appendChild(bubble);
        messagesBox.appendChild(wrap);
        pruneOldMessages();
        scrollToBottom();
    }

    async function sendQuery(rawQuery) {
        const text = rawQuery ? rawQuery.trim() : '';
        if (!text || isSending) return;

        isSending = true;
        sendBtn.disabled = true;
        input.disabled = true;
        input.value = '';
        updateCounter();
        appendUserMessage(text);

        const chips = document.getElementById('ssAiChips');
        if (chips) chips.style.display = 'none';
        typing.style.display = 'flex';
        scrollToBottom();

        const headers = {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        };
        const botHeader = buildConciergeChallengeHeader();
        if (botHeader) {
            headers['X-Bot-Challenge'] = botHeader;
        }

        let replyText = "Connection error. Please check your internet or retry shortly.";
        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers,
                body: JSON.stringify({ query: text }),
            });
            if (res.status === 429) {
                replyText = "You're sending questions very quickly. Please wait a moment before asking again!";
            } else if (res.status === 419) {
                replyText = "Your session token refreshed after idle time. Please reload the page and ask again!";
            } else if (res.status === 403) {
                replyText = "This request was blocked by security policy. Please try from a standard browser session.";
            } else {
                const data = await res.json();
                replyText = data?.reply || "I'm having trouble processing that right now. Please try again in a few moments.";
            }
        } catch {
            // Retain default connection error message
        } finally {
            typing.style.display = 'none';
            isSending = false;
            input.disabled = false;
            if (window.innerWidth >= 768) {
                input.focus();
            }
            updateCounter();
            appendAiMessage(replyText);
        }
    }

    function wireChips() {
        document.querySelectorAll('.ss-ai-chip-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                void sendQuery(btn.dataset.query || '');
            });
        });
    }

    toggleBtn?.addEventListener('click', () => toggleChat());
    closeBtn?.addEventListener('click', () => toggleChat(false));
    resetBtn?.addEventListener('click', () => {
        messagesBox.innerHTML = initialHtml;
        wireChips();
        input.value = '';
        updateCounter();
    });

    input.addEventListener('input', updateCounter);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            void sendQuery(input.value);
        }
    });
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        void sendQuery(input.value);
    });

    wireChips();
})();
