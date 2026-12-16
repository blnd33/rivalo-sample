/*
 * RIVALO service worker (player website PWA).
 *
 * - Built assets, icons and images: cache first (file names change when content changes).
 * - Pages: always from the network, so nobody sees stale scores or someone else's data.
 *   When the network is down, the offline page is shown instead.
 * - Never touches the admin panel, Seller Hub, API, Livewire or uploads.
 * - Signing out deletes everything cached except the static files.
 *
 * Bump VERSION when this file changes in a way that needs old caches dropped.
 */
const VERSION = 'v1';
const STATIC_CACHE = `rivalo-static-${VERSION}`;
const PAGES_CACHE = `rivalo-pages-${VERSION}`;
const OFFLINE_URL = '/offline';

const PRECACHE = [OFFLINE_URL, '/favicon.svg', '/icons/icon-192.png', '/manifest.webmanifest'];
const NEVER = [/^\/admin/, /^\/seller/, /^\/api\//, /^\/livewire/, /^\/filament/, /^\/storage\//, /^\/up$/, /^\/sw\.js$/];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(PAGES_CACHE)
            .then((cache) => cache.addAll(PRECACHE.map((url) => new Request(url, { credentials: 'same-origin', cache: 'reload' }))))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('rivalo-') && !key.endsWith(VERSION)).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'sign-out') {
        event.waitUntil(
            caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== STATIC_CACHE && key !== PAGES_CACHE).map((key) => caches.delete(key)))),
        );
    }
});

function isStaticAsset(url) {
    return url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/images/')
        || url.pathname === '/favicon.svg' || url.pathname === '/favicon.ico';
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin || NEVER.some((pattern) => pattern.test(url.pathname))) return;

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(request);
                if (cached) return cached;
                const response = await fetch(request);
                if (response.ok) cache.put(request, response.clone());
                return response;
            }),
        );
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => (await caches.match(OFFLINE_URL)) || Response.error()),
        );
    }
});
