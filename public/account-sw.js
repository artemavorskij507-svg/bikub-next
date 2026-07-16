/* BiKuBe Customer OS service worker.
 * Deliberately network-only: authenticated customer pages and personal data are
 * never stored in Cache Storage by this worker.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));

const accountUrl = candidate => {
  try {
    const url = new URL(candidate, self.location.origin);
    if (url.origin !== self.location.origin || (url.pathname !== '/account' && !url.pathname.startsWith('/account/'))) {
      throw new Error('unsafe account URL');
    }
    return `${url.pathname}${url.search}${url.hash}`;
  } catch (_) {
    return '/account/notifications';
  }
};

self.addEventListener('push', event => {
  let payload = {};
  try {
    payload = event.data ? event.data.json() : {};
  } catch (_) {
    // A malformed provider payload must not prevent a safe fallback notification.
  }

  const url = accountUrl(payload.data?.url);
  event.waitUntil(self.registration.showNotification(payload.title || 'BiKuBe', {
    body: payload.body || '',
    data: { url },
    tag: 'bikube-account',
    renotify: false,
  }));
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  const url = accountUrl(event.notification.data?.url);
  event.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windows => {
    const client = windows.find(item => new URL(item.url).origin === self.location.origin);
    return client ? client.focus().then(() => client.navigate(url)) : clients.openWindow(url);
  }));
});
