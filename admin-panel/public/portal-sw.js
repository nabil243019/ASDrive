/* Service worker ASDrive (Web Push) untuk aplikasi web teknisi. Hanya menampilkan notifikasi dari server; tidak menyimpan cache. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
  let d = {};
  try { d = event.data ? event.data.json() : {}; } catch (e) { d = { title: 'ASDrive', body: event.data ? event.data.text() : '' }; }
  const title = d.title || 'ASDrive';
  event.waitUntil((async () => {
    const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const focused = wins.find((w) => w.visibilityState === 'visible');
    if (focused) { focused.postMessage({ type: 'push', payload: d }); return; } // halaman terbuka: halaman yang membunyikan alarm
    await self.registration.showNotification(title, {
      body: d.body || '',
      tag: d.tag || 'asdrive',
      renotify: true,
      requireInteraction: true,
      vibrate: [300, 150, 300, 150, 500],
      icon: '/img/logo-192.png',
      data: { url: d.url || '/app' },
    });
  })());
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const url = (event.notification.data && event.notification.data.url) || '/app';
  event.waitUntil((async () => {
    const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const w of wins) { if ('focus' in w) { await w.focus(); if ('navigate' in w) { try { await w.navigate(url); } catch (e) {} } return; } }
    await self.clients.openWindow(url);
  })());
});
