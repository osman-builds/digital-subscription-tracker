/* SubShield PWA Service Worker
 * Uses Navigation Preload for near-instant page loads and cache-first for versioned static assets.
 */
const CACHE_NAME = 'subshield-shell-v7';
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

async function cacheFirst(request) {
  const cached = await caches.match(request);
  if (cached) {
    return cached;
  }

  const response = await fetch(request);
  if (response?.status === 200 && response.type === 'basic') {
    const cache = await caches.open(CACHE_NAME);
    cache.put(request, response.clone()).catch(() => {});
  }

  return response;
}

async function handleNavigation(event) {
  try {
    const preloaded = await event.preloadResponse;
    if (preloaded) {
      return preloaded;
    }

    return await fetch(event.request);
  } catch {
    try {
      // Never pass init options onto a mode:'navigate' Request (throws TypeError in Firefox/Gecko)
      return await fetch(event.request.url, {
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'follow',
      });
    } catch {
      const offline = await caches.match(OFFLINE_URL);
      return offline || Response.error();
    }
  }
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
    Promise.all([
      caches.keys().then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      )),
      self.registration.navigationPreload ? self.registration.navigationPreload.enable().catch(() => {}) : Promise.resolve(),
    ]).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  if (
    url.pathname.startsWith('/api/')
    || url.pathname.includes('/export')
    || url.pathname === '/manifest.webmanifest'
    || url.pathname === '/pwa-sw'
    || url.pathname === '/sw.js'
  ) {
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(handleNavigation(event));
    return;
  }

  if (
    isImmutableStaticAsset(url.pathname)
    || STATIC_ASSETS.includes(url.pathname)
    || STATIC_ASSETS.includes(url.pathname + url.search)
  ) {
    event.respondWith(cacheFirst(request));
  }
});
