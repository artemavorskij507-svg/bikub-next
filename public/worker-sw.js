// Worker Cockpit service worker (Stage L). Scope: /worker/ only - does not
// touch /account/ (account-sw.js) or / (customer-sw.js).
//
// Deliberately narrow: caches the worker page SHELL (GET requests to already-
// visited /worker/* pages and static assets) so a worker with no signal can
// still SEE their last-loaded job details. It does NOT intercept or replay
// POST mutations - that is handled entirely in the foreground by
// worker-offline-queue.js via IndexedDB, since Background Sync API has no
// support on iOS Safari, which a meaningful share of field workers use; a
// service-worker-only queue would silently fail exactly where offline
// resilience matters most.
const CACHE_NAME = 'bkb-worker-shell-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key !== CACHE_NAME && key.startsWith('bkb-worker-shell-')).map((key) => caches.delete(key))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return; // never cache/intercept mutations
    if (!request.url.includes('/worker/') && !/\.(css|js|png|jpg|jpeg|svg|webp)$/.test(new URL(request.url).pathname)) return;

    event.respondWith(
        fetch(request)
            .then((response) => {
                if (response && response.ok) {
                    const copy = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                }
                return response;
            })
            .catch(() => caches.match(request).then((cached) => cached || Response.error()))
    );
});
