'use strict';
// Only handles notifications. Authenticated pages and API responses are never cached.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('push', event => {
  let data;
  try { data = event.data.json(); } catch (_) { return; }
  const scope = new URL(self.registration.scope);
  let target;
  try { target = new URL(String(data.url || ''), scope); } catch (_) { return; }
  if (target.origin !== scope.origin || !target.pathname.startsWith(`${scope.pathname}push_notification/open/`)) return;
  event.waitUntil(self.registration.showNotification(String(data.title || 'Manager'), {
    body: String(data.body || ''), tag: String(data.tag || 'manager'),
    icon: '/manager_assets/bootstrap/v5.3.8/images/android-chrome-192x192.png',
    data: { url: target.href },
  }));
});
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil((async () => {
    const scope = new URL(self.registration.scope);
    let target;
    try { target = new URL(String(event.notification.data?.url || ''), scope); } catch (_) { return; }
    if (target.origin !== scope.origin || !target.pathname.startsWith(`${scope.pathname}push_notification/open/`)) return;
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const client of windows) {
      if (client.url === target.href && 'focus' in client) return client.focus();
    }
    return self.clients.openWindow(target.href);
  })());
});
