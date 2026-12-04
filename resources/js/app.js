import Alpine from '@alpinejs/csp';

// ── CSP-safe Alpine UI components (strict property/method bindings only) ──
Alpine.data('appShell', () => ({
    drawerOpen: false,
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
    openDrawer() {
        this.drawerOpen = true;
    },
    closeDrawer() {
        this.drawerOpen = false;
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
