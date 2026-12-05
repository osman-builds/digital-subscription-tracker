/* SubShield Privacy-First PWA Service Worker
 * Never caches authenticated HTML, API payloads, manifest, or CSRF-protected forms.
 * Cache-first strictly for immutable versioned build/vendor static assets & public shell icons.
 */
const CACHE_NAME = 'subshield-shell-v5';
const OFFLINE_URL = '/offline';
const STATIC_ASSETS = [
  OFFLINE_URL,
  '/favicon.svg?v=2',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/vendor/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3',
  '/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6',
];

function isImmutableStaticAsset(pathname) {
  return pathname.startsWith('/build/assets/') || pathname.startsWith('/vendor/');
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  // Never intercept non-GET requests (forms, CSRF mutations, AI chat, receipt scans)
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);

  // Only handle same-origin requests; never cache external CDN/API traffic here
  if (url.origin !== self.location.origin) {
    return;
  }

  // Never cache API endpoints, exports, manifest, or service worker updates
  if (
    url.pathname.startsWith('/api/')
    || url.pathname.includes('/export')
    || url.pathname === '/manifest.webmanifest'
    || url.pathname === '/pwa-sw'
    || url.pathname === '/sw.js'
  ) {
    return;
  }

  // Network-first for HTML page navigations — fall back to /offline when disconnected
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Cache-first for immutable hashed Vite builds, self-hosted vendor assets, and whitelisted icons
  if (
    isImmutableStaticAsset(url.pathname)
    || STATIC_ASSETS.includes(url.pathname)
    || STATIC_ASSETS.includes(url.pathname + url.search)
  ) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) {
          return cached;
        }
        return fetch(request).then((response) => {
          if (response && response.status === 200 && response.type === 'basic') {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone)).catch(() => {});
          }
          return response;
        });
      })
    );
  }
});
