/**
 * AttendX PWA service worker (Module 20).
 *
 * Strategy:
 *   - Navigation requests: network-first, falling back to the cached offline page.
 *   - Our own CSS/JS: stale-while-revalidate — the cached copy renders instantly,
 *     and the background refresh means an edited stylesheet lands on the next
 *     load instead of being pinned forever.
 *   - Third-party assets (CDN fonts/icons): cache-first; they are versioned URLs.
 *   - POST requests are never cached; the app queues failed punches in localStorage
 *     (see employee/home.blade.php) and replays them on the 'online' event.
 *
 * Bump CACHE_NAME whenever the precache list or the strategy changes; 'activate'
 * deletes every cache that does not match it.
 */
const CACHE_NAME = 'attendx-v6';
const OFFLINE_URL = '/offline.html';

const PRECACHE = [
  OFFLINE_URL,
  '/manifest.json',
  '/images/logo.png',
  '/images/logo-transparent.png',
  '/images/icon-192.png',
  '/images/icon-512.png',
  '/css/sky.css',
  '/css/sky-app.css',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  // Never intercept non-GET (punches, form posts) — let them fail so the app can queue them.
  if (request.method !== 'GET') return;

  // Navigations: try network, fall back to offline shell.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  const sameOrigin = request.url.startsWith(self.location.origin);
  const cacheable = sameOrigin || request.url.includes('cdnjs') || request.url.includes('fonts.');

  event.respondWith(
    caches.match(request).then((cached) => {
      const network = fetch(request).then((response) => {
        if (response.ok && cacheable) {
          const clone = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
        }
        return response;
      }).catch(() => cached);

      // Our own assets change between deploys, so always kick off the refresh —
      // the cached copy is returned immediately and the next load gets the new
      // one. Third-party URLs are immutable, so the cache hit is enough.
      if (cached) {
        if (sameOrigin) event.waitUntil(network);
        return cached;
      }

      return network;
    })
  );
});
