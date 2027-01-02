const CACHE_NAME = 'customer-portal-shell-v3';
const SHELL = '/customer-portal-offline.html';

self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.add(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);

    // Never intercept or cache authenticated portal pages, login, API responses, webhooks, forms, invoices, payments, or cross-origin requests.
    if (
        request.method !== 'GET' ||
        url.origin !== self.location.origin ||
        url.pathname.startsWith('/customer/') ||
        url.pathname.startsWith('/portal/') ||
        url.pathname.startsWith('/login') ||
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/webhooks/')
    ) {
        return;
    }

    event.respondWith(fetch(request).catch(() => caches.match(SHELL)));
});
