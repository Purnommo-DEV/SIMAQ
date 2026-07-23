const SIMAQ_CACHE_VERSION = 'haqu-v2-participant-20260723';
const STATIC_CACHE = `${SIMAQ_CACHE_VERSION}-static`;
const IMAGE_CACHE = `${SIMAQ_CACHE_VERSION}-images`;
const HTML_CACHE = `${SIMAQ_CACHE_VERSION}-html`;
const OFFLINE_URL = '/offline.html';
const PUBLIC_NAVIGATION_PATHS = new Set([
    '/',
    '/jadwal',
    '/faq',
]);

const STATIC_ASSETS = [
    OFFLINE_URL,
    '/manifest.webmanifest',
    '/favicon.ico',
    '/pwa/icon.svg',
    '/pwa/icon-192x192.png',
    '/pwa/icon-512x512.png',
    '/pwa/maskable-icon-512x512.png',
    '/pwa/apple-touch-icon.png',
    '/pwa/favicon-32x32.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => (
                        key.startsWith('simaq-')
                        || key.startsWith('haqu-')
                    ) && !key.startsWith(SIMAQ_CACHE_VERSION))
                    .map((key) => caches.delete(key)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            isPublicNavigation(url)
                ? networkFirst(request, HTML_CACHE, OFFLINE_URL)
                : networkWithoutCache(request, OFFLINE_URL),
        );
        return;
    }

    if (isStaticAsset(request, url)) {
        event.respondWith(cacheFirst(request, STATIC_CACHE));
        return;
    }

    if (request.destination === 'image') {
        event.respondWith(staleWhileRevalidate(request, IMAGE_CACHE));
    }
});

function isStaticAsset(request, url) {
    return ['style', 'script', 'font', 'manifest'].includes(request.destination)
        || url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/pwa/')
        || url.pathname === '/manifest.webmanifest'
        || url.pathname === '/favicon.ico';
}

function isPublicNavigation(url) {
    const pathname = url.pathname.replace(/\/+$/, '') || '/';

    return PUBLIC_NAVIGATION_PATHS.has(pathname);
}

async function cacheFirst(request, cacheName) {
    const cached = await caches.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        const cache = await caches.open(cacheName);
        cache.put(request, response.clone());
    }

    return response;
}

async function networkFirst(request, cacheName, fallbackUrl) {
    try {
        const response = await fetch(request);

        if (response.ok) {
            const cache = await caches.open(cacheName);
            cache.put(request, response.clone());
        }

        return response;
    } catch {
        return await caches.match(request)
            || await caches.match(fallbackUrl)
            || Response.error();
    }
}

async function networkWithoutCache(request, fallbackUrl) {
    try {
        return await fetch(request);
    } catch {
        return await caches.match(fallbackUrl)
            || Response.error();
    }
}

async function staleWhileRevalidate(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);
    const fetchPromise = fetch(request)
        .then((response) => {
            if (response.ok) {
                cache.put(request, response.clone());
            }

            return response;
        })
        .catch(() => cached);

    return cached || fetchPromise;
}
