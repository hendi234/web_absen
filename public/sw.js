const ASSET_CACHE_NAME = 'web-absen-assets-v2';
const MEDIA_CACHE_NAME = 'web-absen-media-v1';
const ACTIVE_CACHES = [ASSET_CACHE_NAME, MEDIA_CACHE_NAME];
const MAX_MEDIA_ENTRIES = 40;

const STATIC_PREFIXES = [
    '/build/',
    '/fonts/',
    '/js/',
    '/vendor/',
    '/face-api-model/',
    '/images/',
];

const MEDIA_PREFIXES = [
    '/storage/pengumuman/',
    '/storage/karyawan/',
];

function isCacheableGetRequest(request, url) {
    if (request.method !== 'GET') return false;
    if (url.origin !== self.location.origin) return false;
    if (request.mode === 'navigate') return false;

    const accept = request.headers.get('accept') || '';
    if (accept.includes('text/html')) return false;

    if (request.headers.get('x-requested-with') === 'XMLHttpRequest') return false;
    if (url.pathname === '/keep-alive') return false;

    return true;
}

function isStaticAssetRequest(request, url) {
    if (!isCacheableGetRequest(request, url)) return false;

    return STATIC_PREFIXES.some(function (prefix) {
        return url.pathname.startsWith(prefix);
    });
}

function isMediaStorageRequest(request, url) {
    if (!isCacheableGetRequest(request, url)) return false;

    return MEDIA_PREFIXES.some(function (prefix) {
        return url.pathname.startsWith(prefix);
    });
}

async function trimCache(cache, maxEntries) {
    try {
        const keys = await cache.keys();
        if (keys.length <= maxEntries) return;
        const overflow = keys.length - maxEntries;
        for (let i = 0; i < overflow; i++) {
            await cache.delete(keys[i]);
        }
    } catch (e) {}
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
                        return !ACTIVE_CACHES.includes(key);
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

    // 1. Aset statis berat -> Cache-First (instan 0ms)
    if (isStaticAssetRequest(request, url)) {
        event.respondWith(
            caches.open(ASSET_CACHE_NAME).then(function (cache) {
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
        return;
    }

    // 2. Gambar pengumuman & avatar karyawan -> Stale-While-Revalidate (dibatasi maks 40 entri)
    if (isMediaStorageRequest(request, url)) {
        event.respondWith(
            caches.open(MEDIA_CACHE_NAME).then(function (cache) {
                return cache.match(request).then(function (cached) {
                    const networkFetch = fetch(request)
                        .then(function (networkResponse) {
                            if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
                                cache.put(request, networkResponse.clone())
                                    .then(function () {
                                        return trimCache(cache, MAX_MEDIA_ENTRIES);
                                    })
                                    .catch(function () {});
                            }
                            return networkResponse;
                        })
                        .catch(function () {
                            return cached;
                        });

                    return cached || networkFetch;
                });
            })
        );
        return;
    }

    // Navigasi HTML, POST, /keep-alive, dan AJAX tetap Network-Only.
});
