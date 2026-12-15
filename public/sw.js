const CACHE_NAME = 'web-absen-assets-v1';

const STATIC_PREFIXES = [
    '/build/',
    '/fonts/',
    '/js/',
    '/vendor/',
    '/face-api-model/',
    '/images/',
];

function isStaticAssetRequest(request, url) {
    if (request.method !== 'GET') return false;
    if (url.origin !== self.location.origin) return false;
    if (request.mode === 'navigate') return false;

    const accept = request.headers.get('accept') || '';
    if (accept.includes('text/html')) return false;

    if (request.headers.get('x-requested-with') === 'XMLHttpRequest') return false;
    if (url.pathname === '/keep-alive') return false;

    return STATIC_PREFIXES.some(function (prefix) {
        return url.pathname.startsWith(prefix);
    });
}

self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys
                    .filter(function (key) {
                        return key !== CACHE_NAME;
                    })
                    .map(function (key) {
                        return caches.delete(key);
                    })
            );
        }).then(function () {
            return self.clients.claim();
        })
    );
});

self.addEventListener('fetch', function (event) {
    const request = event.request;
    const url = new URL(request.url);

    // Hanya cache aset statis berat; navigasi HTML, POST, /keep-alive, dan AJAX tetap Network-Only.
    if (!isStaticAssetRequest(request, url)) {
        return;
    }

    event.respondWith(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.match(request).then(function (cached) {
                if (cached) {
                    return cached;
                }

                return fetch(request).then(function (networkResponse) {
                    if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
                        cache.put(request, networkResponse.clone()).catch(function () {});
                    }
                    return networkResponse;
                });
            });
        })
    );
});
