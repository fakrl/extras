const CACHE = 'jbtb-static-v5';
const PAGE_CACHE_PREFIX = 'sicasti-pages-';
const PRECACHE_URLS = ['/manifest.webmanifest', '/favicon.ico', '/images/brand/icon-192.png', '/images/brand/icon-512.png', '/images/brand/icon-192-maskable.png', '/images/brand/icon-512-maskable.png'];
const NEVER_CACHE_PREFIXES = ['/media', '/pembayaran', '/kontrak', '/invoice', '/admin/akun', '/manajemen-akun', '/setting', '/monitoring', '/absensi', '/honor', '/tagihan', '/transaksi'];
const STATIC_ASSET_RE = /\.(css|woff2?|ttf|otf|png|jpe?g|svg|ico|webmanifest)$/i;
const READ_PAGE_RE = [/^\/extras\/dashboard\/?$/, /^\/extras\/profil\/?$/, /^\/extras\/lowongan(?:\/[^/]+)?\/?$/, /^\/admin\/projects(?:\/[^/]+)?\/?$/, /^\/client\/jadwal(?:\/[^/]+)?\/?$/];
const OFFLINE_HTML = `<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline - SiCasti</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;text-align:center;background:#F7F4EE;color:#1A1714}</style></head><body><p>Kamu sedang offline. Coba lagi setelah tersambung internet.</p></body></html>`;
const clientUsers = new Map();

self.addEventListener('install', (event) => event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE_URLS)).then(() => self.skipWaiting())));
self.addEventListener('activate', (event) => event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE && !key.startsWith(PAGE_CACHE_PREFIX)).map((key) => caches.delete(key)))).then(() => self.clients.claim())));
self.addEventListener('message', (event) => {
    const data = event.data || {};
    if (data.type === 'IDENTIFY' && event.source && data.userId) {
        clientUsers.set(event.source.id, String(data.userId));
        const page = new URL(event.source.url);
        if (page.origin === self.location.origin && isReadablePage(page.pathname)) {
            const cacheName = PAGE_CACHE_PREFIX + data.userId;
            event.waitUntil(caches.open(cacheName).then((cache) => cache.match(page.href)).then((cached) => {
                if (cached) return;
                return fetch(page.href, { credentials: 'include' }).then((response) => {
                    if (response.ok && response.type === 'basic' && new URL(response.url).pathname === page.pathname && !response.headers.has('Set-Cookie')) {
                        return caches.open(cacheName).then((cache) => cache.put(page.href, response));
                    }
                });
            }));
        }
    }
    if (data.type === 'LOGOUT' && data.userId) {
        if (event.source) clientUsers.delete(event.source.id);
        event.waitUntil(caches.delete(PAGE_CACHE_PREFIX + data.userId));
    }
});

function isNeverCache(pathname) { return NEVER_CACHE_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix + '/')); }
function isReadablePage(pathname) { return READ_PAGE_RE.some((pattern) => pattern.test(pathname)); }

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        if (request.method === 'POST' && /\/logout\/?$/.test(new URL(request.url).pathname)) {
            const userId = clientUsers.get(event.clientId);
            if (userId) event.waitUntil(caches.delete(PAGE_CACHE_PREFIX + userId).then(() => clientUsers.delete(event.clientId)));
        }
        return;
    }
    const url = new URL(request.url);
    if (url.origin !== self.location.origin || isNeverCache(url.pathname)) return;

    if (request.mode === 'navigate') {
        const userId = clientUsers.get(event.clientId);
        if (userId && isReadablePage(url.pathname)) {
            const cacheName = PAGE_CACHE_PREFIX + userId;
            event.respondWith(fetch(request).then((response) => {
                if (response.ok && response.type === 'basic' && new URL(response.url).pathname === url.pathname && !response.headers.has('Set-Cookie')) {
                    const copy = response.clone();
                    event.waitUntil(caches.open(cacheName).then((cache) => cache.put(request, copy)));
                }
                return response;
            }).catch(() => caches.open(cacheName).then((cache) => cache.match(request)).then((cached) => cached || new Response(OFFLINE_HTML, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))));
        } else {
            event.respondWith(fetch(request).catch(() => new Response(OFFLINE_HTML, { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
        }
        return;
    }
    if (STATIC_ASSET_RE.test(url.pathname)) {
        event.respondWith(caches.match(request).then((cached) => cached || fetch(request).then((response) => {
            if (response.ok) caches.open(CACHE).then((cache) => cache.put(request, response.clone()));
            return response;
        })));
    }
});

function readQueuedSelfies(owner) {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('sicasti-offline', 1);
        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('selfies')) { resolve([]); return; }
            const tx = db.transaction('selfies', 'readonly');
            const get = tx.objectStore('selfies').getAll();
            get.onsuccess = () => resolve(get.result.filter((item) => item.owner === owner));
            get.onerror = () => reject(get.error);
        };
    });
}

function deleteQueuedSelfie(submissionId) {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('sicasti-offline', 1);
        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const tx = request.result.transaction('selfies', 'readwrite');
            tx.objectStore('selfies').delete(submissionId);
            tx.oncomplete = resolve;
            tx.onerror = () => reject(tx.error);
        };
    });
}

self.addEventListener('sync', (event) => {
    const match = event.tag.match(/^sicasti-selfies-(.+)$/);
    if (!match) return;
    const owner = match[1];
    event.waitUntil(readQueuedSelfies(owner).then((items) => items.reduce((chain, item) => chain.then(() => {
        const data = new FormData();
        data.append('foto', item.foto, item.filename || 'selfie.jpg');
        data.append('event_shooting_date_id', item.event_shooting_date_id);
        data.append('submission_uuid', item.submission_uuid);
        data.append('_token', item.token);
        return fetch(item.action, { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'include' }).then((response) => {
            if (response.status === 422) return;
            if (!response.ok || new URL(response.url).pathname !== new URL(item.action).pathname) throw new Error('Retry background sync');
            return response.json().then((result) => {
                if (result.ok && ['queued', 'already_recorded'].includes(result.status)) return deleteQueuedSelfie(item.submission_uuid);
                throw new Error('Retry background sync');
            });
        });
    }), Promise.resolve())));
});
