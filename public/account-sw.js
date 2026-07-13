/* BiKuBe Customer OS service worker.
 * Deliberately network-only: authenticated customer pages and personal data are
 * never stored in Cache Storage by this worker.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
