/* mydeviceservice service worker — static shell + offline fallback only.
   Authenticated, cart, checkout, admin, API and webhook requests are never
   cached or served from cache. */
const CACHE = 'mydeviceservice-v2';
const SHELL = ['/offline', '/icons/icon-192.png', '/icons/icon-512.png'];
const NEVER_CACHE = [/^\/support\/chat/, /^\/admin/, /^\/technician/, /^\/agent/, /^\/account/, /^\/cart/, /^\/checkout/, /^\/pay\//, /^\/api\//, /^\/webhooks\//, /^\/payouts\//];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

function isCacheable(url) {
    return url.origin === self.location.origin && !NEVER_CACHE.some((pattern) => pattern.test(url.pathname));
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (!isCacheable(url)) return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                    return response;
                })
                .catch(() => caches.match(request).then((cached) => cached || caches.match('/offline')))
        );
        return;
    }

    if (/\.(css|js|png|jpg|jpeg|webp|svg|woff2?)$/.test(url.pathname) || url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                }
                return response;
            }))
        );
    }
});

self.addEventListener('push', (event) => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { title: 'mydeviceservice', body: event.data ? event.data.text() : '' }; }
    event.waitUntil(self.registration.showNotification(data.title || 'mydeviceservice', {
        body: data.body || '',
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        data: { url: data.url || '/' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = event.notification.data?.url || '/';
    event.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
        for (const client of list) {
            if (client.url.includes(self.location.origin) && 'focus' in client) {
                client.navigate(target);
                return client.focus();
            }
        }
        return clients.openWindow(target);
    }));
});
