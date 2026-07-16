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

// Field devices are sometimes shared between workers. Cached job/customer
// pages are real PII, so the cache must not survive a switch to a different
// authenticated user - worker-layout.blade.php posts the current user's id
// on every page load; if it differs from the id the cache was built under,
// wipe the cache before anything else is served from it.
const WORKER_ID_KEY = new Request('/__bkb_worker_id__');

self.addEventListener('message', (event) => {
    if (!event.data || event.data.type !== 'BKB_WORKER_ID') return;
    const incomingId = String(event.data.workerId ?? '');

    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            const stored = await cache.match(WORKER_ID_KEY);
            const storedId = stored ? await stored.text() : null;

            if (storedId !== null && storedId !== incomingId) {
                await caches.delete(CACHE_NAME);
            }

            const freshCache = await caches.open(CACHE_NAME);
            await freshCache.put(WORKER_ID_KEY, new Response(incomingId));
        })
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
