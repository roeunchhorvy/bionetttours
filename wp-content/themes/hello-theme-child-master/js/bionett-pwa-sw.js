/* ===========================
   Bionett PWA – Service Worker Amélioré
=========================== */
const CACHE_VERSION = 'v5';
const CACHE_NAME = 'bionett-cache-' + CACHE_VERSION;
const DYNAMIC_CACHE = 'bionett-dynamic-cache-' + CACHE_VERSION;

// Fichiers à pré-cacher
const urlsToCache = [
    '/',
    '/wp-content/themes/hello-theme-child-master/style.css',
    '/wp-content/uploads/2025/07/logo_Bionett_TOURS-removebg-preview.png',
    '/offline.html'  // Page offline
];

// ==============================
// Installation et pré-cache
// ==============================
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(urlsToCache))
    );
    self.skipWaiting();
});

// ==============================
// Activation et suppression anciens caches
// ==============================
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then(keys => 
            Promise.all(keys.map(key => {
                if (key !== CACHE_NAME && key !== DYNAMIC_CACHE) return caches.delete(key);
            }))
        )
    );
    self.clients.claim();
});

// ==============================
// Gestion du fetch
// ==============================
self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Stratégie cache d'abord pour le pré-cache
    if (urlsToCache.includes(new URL(request.url).pathname)) {
        event.respondWith(
            caches.match(request).then(response => response || fetch(request))
        );
        return;
    }

    // Stratégie "Cache puis réseau" pour images, PDFs et JS/CSS
    if (request.destination === 'image' || request.destination === 'document' || request.destination === 'script' || request.destination === 'style') {
        event.respondWith(
            caches.open(DYNAMIC_CACHE).then(cache =>
                fetch(request).then(response => {
                    cache.put(request, response.clone());
                    return response;
                }).catch(() => caches.match(request))
            )
        );
        return;
    }

    // Fallback général
    event.respondWith(
        fetch(request).catch(() => caches.match('/offline.html') || caches.match('/'))
    );
});
