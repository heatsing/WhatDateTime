'use strict';

// Only the offline shell and these exact, public assets may enter Cache Storage.
// Bump the version when changing the offline shell or removing assets.
const PREFIX = 'whatdatetime-offline-';
const CACHE = PREFIX + 'v1';
const SHELL = '/offline.html';
const ASSETS = new Set([
  '/assets/site.css', '/assets/converter.css', '/assets/alpine.min.js',
  '/assets/tools.js', '/assets/homepage.js', '/assets/converter.js', '/assets/pwa.js',
  '/assets/icon.svg', '/assets/barlow-semi-condensed-600.woff2',
  '/assets/source-sans-3-variable.woff2', '/icons/icon-192.png', '/icons/icon-512.png',
  '/icons/maskable-512.png', '/icons/apple-touch-icon.png'
]);

function cacheable(response, mime) {
  return response.status === 200 && response.type === 'basic' && !response.redirected &&
    mime.test(response.headers.get('content-type') || '') &&
    !/(?:no-store|private)/i.test(response.headers.get('cache-control') || '') &&
    !response.headers.get('vary')?.includes('*');
}

self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const page = await fetch(SHELL, {cache: 'reload', credentials: 'omit', redirect: 'error'});
    if (!cacheable(page, /^text\/html\b/i)) throw new Error('Offline page unavailable.');
    const cache = await caches.open(CACHE);
    await cache.put(SHELL, page);
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const stale = (await caches.keys()).filter(name => name.startsWith(PREFIX) && name !== CACHE);
    await Promise.all(stale.map(name => caches.delete(name)));
    await self.clients.claim();
  })());
});

async function fallback(path) {
  try {
    const cached = await caches.match(path, {cacheName: CACHE});
    if (cached) return cached;
  } catch { /* Browser storage may have been cleared. */ }
  return Response.error();
}

self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.method !== 'GET' || request.headers.has('range')) return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin || url.search) return;
  if (request.mode === 'navigate') {
    // Never store live pages. Preserve all server responses, including 301s and 404s.
    if (!url.pathname.startsWith('/api/') && !/\.[^/]+$/.test(url.pathname)) {
      event.respondWith(fetch(request).catch(() => fallback(SHELL)));
    }
    return;
  }
  if (!ASSETS.has(url.pathname)) return;
  const online = fetch(request);
  event.waitUntil(online.then(response => {
    if (!cacheable(response, /^(?:text\/css|(?:text|application)\/javascript|image\/(?:png|svg\+xml)|font\/woff2)\b/i)) return;
    const copy = response.clone();
    return caches.open(CACHE).then(cache => cache.put(url.pathname, copy));
  }).catch(() => {}));
  event.respondWith(online.catch(() => fallback(url.pathname)));
});
