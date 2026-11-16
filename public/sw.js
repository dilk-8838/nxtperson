// NxtPerson Agritech Service Worker (Production v1.3.2 - Security Hardened & Restrictive Caching)
const CACHE_NAME = 'nxtperson-v1.3.2';

// Only strictly public, unauthenticated static assets are pre-cached.
// DYNAMIC SERVER-RENDERED HTML (INCLUDING '/') IS INTENTIONALLY EXCLUDED to prevent
// CSRF token staleness, persona leakage, and cross-user data exposure on shared devices.
const PRECACHE_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/favicon.ico',
    '/favicon.png',
    '/images/icon-192.png',
    '/images/icon-512.png',
    '/images/logo-mark.png',
    '/images/logo-mark-light.png'
];

// Sensitive, authenticated, or streaming paths that the Service Worker MUST NEVER intercept or cache
const SENSITIVE_PATH_PATTERNS = [
    /^\/ratings\/evidence\//i,
    /^\/delivery-evidence/i,
    /^\/rating-disputes/i,
    /^\/notifications/i,
    /^\/buyer\/notifications/i,
    /^\/admin/i,
    /^\/buyer/i,
    /^\/farmer/i,
    /^\/fpo/i,
    /^\/supplier/i,
    /^\/dashboard/i,
    /^\/my-farm/i,
    /^\/orders/i,
    /^\/quotations/i,
    /^\/rfqs/i,
    /^\/ratings/i,
    /^\/login/i,
    /^\/logout/i,
    /^\/register/i,
    /^\/password/i,
    /^\/demo\/switch-role/i,
    /^\/api\//i
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch((err) => {
                console.warn('[PWA SW] Precache partial error:', err);
            });
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // 1. Only process GET requests
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // 2. Strict origin check - only handle same-origin requests
    if (url.origin !== self.location.origin) {
        return;
    }

    // 3. Strict exclusion for sensitive/authenticated/polling/evidence endpoints
    const pathname = url.pathname;
    const isSensitive = SENSITIVE_PATH_PATTERNS.some((pattern) => pattern.test(pathname));
    if (isSensitive) {
        // Let the browser handle sensitive requests directly over the network without service worker interception
        return;
    }

    // 4. HTML Navigation Requests: Network-First with safe /offline.html fallback
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .catch(async () => {
                    const cache = await caches.open(CACHE_NAME);
                    const offlineFallback = await cache.match('/offline.html');
                    return offlineFallback || new Response('Offline', {
                        status: 503,
                        statusText: 'Service Unavailable',
                        headers: { 'Content-Type': 'text/plain' }
                    });
                })
        );
        return;
    }

    // 5. Approved Static Public Assets (Vite build assets, images, icons, fonts)
    const isStaticAsset = pathname.startsWith('/build/') ||
                          pathname.startsWith('/images/') ||
                          pathname.startsWith('/fonts/') ||
                          pathname === '/manifest.json' ||
                          pathname === '/favicon.ico' ||
                          pathname === '/favicon.png' ||
                          pathname === '/offline.html';

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }

                return fetch(request).then((networkResponse) => {
                    if (!networkResponse || networkResponse.status !== 200 || networkResponse.type !== 'basic') {
                        return networkResponse;
                    }

                    // Security check: NEVER cache responses with Set-Cookie or private/no-store Cache-Control
                    const cacheControl = networkResponse.headers.get('cache-control') || '';
                    const setCookie = networkResponse.headers.get('set-cookie');
                    if (setCookie || cacheControl.includes('no-store') || cacheControl.includes('private')) {
                        return networkResponse;
                    }

                    const responseToCache = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(request, responseToCache);
                    });

                    return networkResponse;
                }).catch(() => {
                    // Static asset fetch failed and not in cache
                    return new Response('', { status: 404, statusText: 'Not Found' });
                });
            })
        );
    }
});
