// Worker Cockpit offline mutation queue (Stage L).
//
// Scope: only forms explicitly marked data-offline-queueable (accept/reject/
// start/arrived-pickup/picked-up/arrived-dropoff/complete/completion-proof).
// When the browser is offline at submit time, the form is queued in
// IndexedDB instead of failing with a network error, and replayed in the
// SAME order once connectivity returns (foreground reconnect + a 30s poll,
// not the Background Sync API - unsupported on iOS Safari, which a
// meaningful share of field workers use).
//
// When online, forms behave exactly as before (plain full-page POST) - this
// module never touches submission behavior while connected.
(function () {
    'use strict';

    const DB_NAME = 'bkb-worker-offline';
    const STORE = 'pending_mutations';
    const DB_VERSION = 1;

    function openDb() {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(STORE)) {
                    db.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function queueMutation(record) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, 'readwrite');
            const req = tx.objectStore(STORE).add(record);
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function allMutations() {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, 'readonly');
            const req = tx.objectStore(STORE).getAll();
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function removeMutation(id) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, 'readwrite');
            const req = tx.objectStore(STORE).delete(id);
            req.onsuccess = () => resolve();
            req.onerror = () => reject(req.error);
        });
    }

    function updateBadge(count) {
        const badge = document.getElementById('worker-offline-badge');
        if (!badge) return;
        if (count > 0) {
            badge.hidden = false;
            badge.textContent = count === 1 ? '1 action queued offline' : (count + ' actions queued offline');
        } else {
            badge.hidden = true;
        }
    }

    async function refreshBadge() {
        const items = await allMutations().catch(() => []);
        updateBadge(items.length);
        return items.length;
    }

    function formToRecord(form) {
        const data = new FormData(form);
        const fields = [];
        let file = null;
        let fileFieldName = null;
        let fileName = null;
        for (const [key, value] of data.entries()) {
            if (value instanceof File && value.size > 0) {
                file = value;
                fileFieldName = key;
                fileName = value.name;
            } else if (key !== '_token') {
                fields.push([key, value]);
            }
        }
        return {
            url: form.action,
            fields: fields,
            file: file,
            fileFieldName: fileFieldName,
            fileName: fileName,
            queuedAt: new Date().toISOString(),
            label: form.dataset.offlineLabel || 'Worker action',
        };
    }

    function recordToFormData(record) {
        const fd = new FormData();
        const token = document.querySelector('meta[name="csrf-token"]');
        if (token) fd.append('_token', token.content);
        record.fields.forEach(([k, v]) => fd.append(k, v));
        if (record.file && record.fileFieldName) fd.append(record.fileFieldName, record.file, record.fileName);
        return fd;
    }

    async function trySubmit(record) {
        // fetch() follows redirects transparently, so a normal successful
        // Laravel back()-redirect never surfaces as 302 here - only the
        // final response's status matters.
        const response = await fetch(record.url, {
            method: 'POST',
            body: recordToFormData(record),
            headers: { Accept: 'text/html' },
            credentials: 'same-origin',
        });
        if (response.status === 419 || response.status >= 500) {
            // CSRF expired or server error - worth retrying later.
            throw new Error('retryable:' + response.status);
        }
        // Any other response (200 success, or a 4xx the server explicitly
        // rejected) means the request was delivered - don't keep retrying
        // something the server has already made a final decision on.
        return { delivered: true };
    }

    async function flushQueueUnlocked() {
        const items = await allMutations().catch(() => []);
        if (!items.length) return;
        let flushedAny = false;
        for (const item of items) {
            // Re-check this specific item still exists - another tab holding
            // the lock sequentially before us may have already flushed it.
            const stillQueued = await allMutations().then((all) => all.some((x) => x.id === item.id)).catch(() => false);
            if (!stillQueued) continue;
            try {
                await trySubmit(item);
                await removeMutation(item.id);
                flushedAny = true;
            } catch (e) {
                break; // preserve order: stop here, retry this item next time
            }
        }
        const remaining = await refreshBadge();
        if (flushedAny) {
            window.location.reload();
        } else if (remaining === 0) {
            // nothing left to do
        }
    }

    /**
     * Wraps the actual flush in a Web Locks API lock so two tabs of the same
     * origin can never submit the same queued mutation concurrently - only
     * one tab runs flushQueueUnlocked() at a time; a second call while one is
     * already running is dropped rather than queued (the 30s poll/online
     * event will simply try again shortly after).
     */
    function flushQueue() {
        if (!navigator.onLine) return Promise.resolve();
        if (!('locks' in navigator)) return flushQueueUnlocked(); // no Web Locks support: best-effort, unlocked
        return navigator.locks.request('bkb-worker-offline-flush', { ifAvailable: true }, (lock) => {
            if (!lock) return; // another tab is already flushing
            return flushQueueUnlocked();
        });
    }

    function interceptForms() {
        document.querySelectorAll('form[data-offline-queueable]').forEach((form) => {
            if (form.dataset.offlineBound) return;
            form.dataset.offlineBound = '1';
            form.addEventListener('submit', function (event) {
                if (navigator.onLine) return; // online: behave exactly as before
                event.preventDefault();
                const record = formToRecord(form);
                queueMutation(record).then(() => {
                    refreshBadge();
                    const banner = document.getElementById('worker-offline-queued-banner');
                    if (banner) banner.hidden = false;
                });
            });
        });
    }

    function updateConnectivityBanner() {
        const banner = document.getElementById('worker-offline-banner');
        if (banner) banner.hidden = navigator.onLine;
    }

    window.addEventListener('online', () => {
        updateConnectivityBanner();
        flushQueue();
    });
    window.addEventListener('offline', updateConnectivityBanner);
    document.addEventListener('DOMContentLoaded', () => {
        interceptForms();
        updateConnectivityBanner();
        refreshBadge();
        flushQueue();
    });
    setInterval(flushQueue, 30000);

    window.BiKuBeWorkerOfflineQueue = { flushQueue, refreshBadge };
})();
