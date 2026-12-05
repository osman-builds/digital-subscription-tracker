import Alpine from '@alpinejs/csp';

// ── CSP-safe Alpine UI components (strict property/method bindings only) ──
Alpine.data('appShell', () => ({
    installGuideOpen: false,
    isIosGuide: false,
    isOtherGuide: true,
    isOffline: typeof navigator !== 'undefined' ? !navigator.onLine : false,
    init() {
        window.addEventListener('online', () => {
            this.isOffline = false;
        });
        window.addEventListener('offline', () => {
            this.isOffline = true;
        });
        window.addEventListener('subshield:open-install-guide', (event) => {
            const ios = event.detail?.mode === 'ios';
            this.isIosGuide = ios;
            this.isOtherGuide = !ios;
            this.installGuideOpen = true;
        });
    },
    closeInstallGuide() {
        this.installGuideOpen = false;
    },
}));

Alpine.data('splashShell', () => ({
    navOpen: false,
    installGuideOpen: false,
    isIosGuide: false,
    isOtherGuide: true,
    init() {
        window.addEventListener('subshield:open-install-guide', (event) => {
            const ios = event.detail?.mode === 'ios';
            this.isIosGuide = ios;
            this.isOtherGuide = !ios;
            this.installGuideOpen = true;
        });
    },
    toggleNav() {
        this.navOpen = !this.navOpen;
    },
    closeNav() {
        this.navOpen = false;
    },
    closeInstallGuide() {
        this.installGuideOpen = false;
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
    toggle() {
        this.open = !this.open;
    },
    show() {
        this.open = true;
    },
    hide() {
        this.open = false;
    },
}));

Alpine.data('openDisclosure', () => ({
    open: true,
    toggle() {
        this.open = !this.open;
    },
    show() {
        this.open = true;
    },
    hide() {
        this.open = false;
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

// ── Snappy Navigation: Universal Link Prefetcher + Instant Top Progress Bar ──
(function initSnappyNavigation() {
    const prefetched = new Set();
    const saveData = Boolean(navigator.connection && navigator.connection.saveData);

    function isPrefetchableAnchor(anchor) {
        if (!anchor || !anchor.href) return false;
        if (anchor.target && anchor.target !== '_self') return false;
        if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-prefetch')) return false;

        let url;
        try {
            url = new URL(anchor.href, window.location.origin);
        } catch {
            return false;
        }

        if (url.origin !== window.location.origin) return false;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return false;
        if (url.hash && url.pathname === window.location.pathname) return false;
        if (/^\/(logout|api\/)|\/(export|renew|apply-receipt)/.test(url.pathname)) return false;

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

    function handlePrefetchEvent(event) {
        const anchor = event.target && event.target.closest ? event.target.closest('a[href]') : null;
        if (isPrefetchableAnchor(anchor)) {
            prefetchUrl(anchor.href);
        }
    }

    document.addEventListener('pointerenter', handlePrefetchEvent, { capture: true, passive: true });
    document.addEventListener('touchstart', handlePrefetchEvent, { capture: true, passive: true });
    document.addEventListener('pointerdown', handlePrefetchEvent, { capture: true, passive: true });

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
        const anchor = event.target && event.target.closest ? event.target.closest('a[href]') : null;
        if (isPrefetchableAnchor(anchor)) {
            showNavProgress();
        }
    });

    window.addEventListener('pageshow', resetNavProgress);
})();
