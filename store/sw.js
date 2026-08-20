var CACHE = 'bellugapp-menu-v1';

self.addEventListener('install', function(e) {
    self.skipWaiting();
});

self.addEventListener('activate', function(e) {
    e.waitUntil(
        caches.keys().then(function(keys) {
            return Promise.all(
                keys.filter(function(k) { return k !== CACHE; })
                    .map(function(k) { return caches.delete(k); })
            );
        }).then(function() { return clients.claim(); })
    );
});

self.addEventListener('fetch', function(e) {
    var url = new URL(e.request.url);
    if (e.request.method !== 'GET' || url.origin !== location.origin) return;
    // Network-only for API actions (always fresh menu/order data)
    if (url.pathname.indexOf('/actions/') !== -1) return;

    e.respondWith(
        caches.match(e.request).then(function(cached) {
            var net = fetch(e.request).then(function(resp) {
                if (resp && resp.ok) {
                    var clone = resp.clone();
                    caches.open(CACHE).then(function(c) { c.put(e.request, clone); });
                }
                return resp;
            }).catch(function() { return cached; });
            return cached || net;
        })
    );
});
