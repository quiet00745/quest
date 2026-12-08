/**
 * Service worker di Quest (funzione 19: installabile come app).
 *
 * Strategia semplice e sicura:
 *  - file statici di /build/ e /icons/ (CSS, JS, caratteri, icone): presi dalla cache se ci sono → l'app si apre veloce;
 *  - pagine: sempre dalla rete (i dati delle prenotazioni devono essere freschi);
 *    se la rete non c'è, si mostra /offline.html invece della pagina di errore del browser.
 *  - i modelli 3D (pesanti) e le richieste che modificano dati non passano mai dalla cache.
 */
const CACHE = 'quest-v1';
const OFFLINE = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll([OFFLINE, '/icons/icon-192.png'])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    // Cancella le cache delle versioni vecchie.
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Pagine: rete, e se manca la pagina "sei offline".
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
        return;
    }

    // File statici con nome versionato: prima la cache, poi la rete (e si salvano).
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                const copy = response.clone();
                caches.open(CACHE).then((cache) => cache.put(request, copy));
                return response;
            })),
        );
    }
});
