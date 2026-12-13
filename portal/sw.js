// Maktab Alzahra portal app: nothing private is ever stored on the device. Only the "No internet" page and the app icon are kept.
var KEEP = 'mz-app-1', FILES = ['/portal/offline.html', '/portal/icon-192.png'];
self.addEventListener('install', function (e) { e.waitUntil(caches.open(KEEP).then(function (c) { return c.addAll(FILES); }).then(function () { return self.skipWaiting(); })); });
self.addEventListener('activate', function (e) { e.waitUntil(caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return k !== KEEP; }).map(function (k) { return caches.delete(k); })); }).then(function () { return self.clients.claim(); })); });
self.addEventListener('fetch', function (e) {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(function () { return caches.match('/portal/offline.html'); }));
});
