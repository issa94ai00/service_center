// Makes the app installable and lets it open without a connection.
//
// Only the app itself is cached here: the page shell and the built scripts and
// styles. Figures — prices, stock, balances — are never served from this cache;
// the app keeps its own copy of the last screens it loaded and labels them as
// offline (see resources/js/services/offline). Entries made offline wait in the
// app's outbox and are sent once the connection is back.
const CACHE = 'app-shell-v3';
const SHELL_KEY = '/__shell';

const OFFLINE_PAGE = `<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>لا يوجد اتصال</title>
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;
font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;text-align:center;padding:16px}
button{margin-top:16px;padding:10px 20px;border:0;border-radius:10px;background:#2563eb;color:#fff;font-size:15px}</style>
</head><body><div><h1 style="font-size:20px">لا يوجد اتصال بالإنترنت</h1>
<p style="color:#64748b">تحقّق من الاتصال ثم أعد المحاولة.</p>
<button onclick="location.reload()">إعادة المحاولة</button></div></body></html>`;

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(precacheBuild());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter((name) => name !== CACHE).map((name) => caches.delete(name)));
        await self.clients.claim();
    })());
});

// The app asks again on every start, so a new build is picked up after a deploy
// even though this file did not change.
self.addEventListener('message', (event) => {
    if (event.data?.type === 'precache') event.waitUntil(precacheBuild());
});

/** Every file of the current build, from Vite's manifest; files of older builds are dropped. */
async function precacheBuild() {
    try {
        const response = await fetch('/build/manifest.json', { cache: 'no-store' });
        if (!response.ok) return;
        const manifest = await response.json();

        const wanted = new Set(['/manifest.json', '/icons/icon-192.png']);
        for (const entry of Object.values(manifest)) {
            if (entry.file) wanted.add(`/build/${entry.file}`);
            for (const css of entry.css ?? []) wanted.add(`/build/${css}`);
        }

        const cache = await caches.open(CACHE);
        const cached = new Set((await cache.keys()).map((request) => new URL(request.url).pathname));

        await Promise.all([...wanted].filter((path) => !cached.has(path)).map((path) => cache.add(path).catch(() => {})));
        await Promise.all(
            [...cached]
                .filter((path) => path.startsWith('/build/') && !wanted.has(path))
                .map((path) => cache.delete(path))
        );
    } catch {
        // Offline at install, or no build (dev server): try again on the next start.
    }
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        // PDFs and other API documents open as navigations too; they are not the app.
        if (url.pathname.startsWith('/api/')) return;
        event.respondWith(navigate(request));
        return;
    }

    // Built files carry a content hash in their name, so a cached copy is never stale.
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(cacheFirst(request));
    }
});

/** Network first, so a signed-out or suspended shop still gets the server's answer. */
async function navigate(request) {
    try {
        const response = await fetch(request);
        const type = response.headers.get('Content-Type') ?? '';
        if (response.ok && type.includes('text/html')) {
            const cache = await caches.open(CACHE);
            await cache.put(SHELL_KEY, response.clone());
        }
        return response;
    } catch {
        // Every screen is the same single-page shell; the router picks the view.
        const shell = await caches.match(SHELL_KEY);
        return shell ?? new Response(OFFLINE_PAGE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
    }
}

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) return cached;

    const response = await fetch(request);
    if (response.ok) {
        const cache = await caches.open(CACHE);
        await cache.put(request, response.clone());
    }
    return response;
}
