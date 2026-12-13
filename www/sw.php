<?php
/* Servis çalışanı: uygulama kabuğunu önbelleğe alır, çevrimdışı açılışı ve anlık bildirimleri sağlar.
   Varlıklar değişince içeriği de değişir; tarayıcı yeni sürümü fark eder. */
declare(strict_types=1);

$files = array_merge(
    ['assets/css/app.css', 'assets/js/core.js', 'assets/js/ui.js', 'assets/js/auth.js', 'assets/js/main.js'],
    array_map(fn ($f) => 'assets/js/modules/' . basename($f), glob(__DIR__ . '/assets/js/modules/*.js') ?: [])
);
sort($files);
$static = array_merge(
    array_map(fn ($f) => 'assets/fonts/' . basename($f), glob(__DIR__ . '/assets/fonts/*.woff2') ?: []),
    ['assets/icons/favicon.svg', 'assets/icons/icon-192.png', 'assets/icons/badge-96.png', 'assets/icons/apple-touch-icon.png'],
    array_map(fn ($f) => 'assets/brand/' . basename($f), glob(__DIR__ . '/assets/brand/*.png') ?: [])
);
$sig = '';
$urls = [];
foreach ($files as $f) {
    $p = __DIR__ . '/' . $f;
    if (!is_file($p)) {
        continue;
    }
    $v = substr(md5((string) filemtime($p) . filesize($p)), 0, 10);
    $sig .= $f . $v;
    $urls[] = $f . '?v=' . $v;
}
foreach ($static as $f) {
    if (is_file(__DIR__ . '/' . $f)) {
        $urls[] = $f;
        $sig .= $f . filesize(__DIR__ . '/' . $f);
    }
}
$sig .= is_file(__DIR__ . '/index.php') ? (string) filemtime(__DIR__ . '/index.php') : '';
$sig .= (string) ((require __DIR__ . '/app/version.php')['version'] ?? '');
$version = substr(md5($sig), 0, 12);

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('Service-Worker-Allowed: /');
?>
/* Sürüm: <?= $version ?> */
'use strict';
const VERSION = '<?= $version ?>';
const SHELL = 'etd-shell-' + VERSION;
const RUNTIME = 'etd-runtime';
const PRECACHE = <?= json_encode(array_merge(['./'], $urls), JSON_UNESCAPED_SLASHES) ?>;

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(SHELL).then((c) => c.addAll(PRECACHE)));
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter((k) => k.startsWith('etd-shell-') && k !== SHELL).map((k) => caches.delete(k)));
    if (self.registration.navigationPreload) { try { await self.registration.navigationPreload.enable(); } catch (e) {} }
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  if (event.data === 'skipWaiting') self.skipWaiting();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  // API ve kurulum her zaman ağdan
  if (url.pathname.endsWith('/api.php') || url.pathname.endsWith('/kurulum.php') || url.pathname.endsWith('/sw.php')) return;
  // Tanıtım sayfası ve video her zaman ağdan (video parça parça iner, önbelleğe alınmaz)
  if (/\/tanitim(\.php)?\/?$/.test(url.pathname) || url.pathname.endsWith('.mp4')) return;

  // Sayfa açılışı: önce ağ, olmazsa önbellekteki kabuk
  if (req.mode === 'navigate') {
    event.respondWith((async () => {
      try {
        const pre = event.preloadResponse ? await event.preloadResponse : null;
        const res = pre || await fetch(req);
        const scope = new URL(self.registration.scope).pathname;
        if (res && res.ok && (url.pathname === scope || url.pathname.endsWith('/index.php'))) {
          const copy = res.clone();
          caches.open(SHELL).then((c) => c.put('./', copy));
        }
        return res;
      } catch (e) {
        const cached = await caches.match('./');
        return cached || new Response('<h1>Çevrimdışısınız</h1>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
      }
    })());
    return;
  }

  // Varlıklar: önce önbellek
  if (url.pathname.includes('/assets/') || url.pathname.endsWith('/manifest.php')) {
    event.respondWith((async () => {
      const cached = await caches.match(req);
      if (cached) return cached;
      try {
        const res = await fetch(req);
        if (res.ok) {
          const c = await caches.open(RUNTIME);
          c.put(req, res.clone());
        }
        return res;
      } catch (e) {
        return cached || Response.error();
      }
    })());
  }
});

self.addEventListener('push', (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { title: 'Yeni bildirim', body: event.data ? event.data.text() : '' }; }
  const title = data.title || 'Yeni bildirim';
  event.waitUntil(self.registration.showNotification(title, {
    body: data.body || '',
    icon: 'assets/icons/icon-192.png',
    badge: 'assets/icons/badge-96.png',
    tag: data.tag || undefined,
    renotify: !!data.tag,
    data: { url: data.url || '/' },
    lang: 'tr',
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = new URL(event.notification.data && event.notification.data.url || '/', self.location.origin).href;
  event.waitUntil((async () => {
    const all = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const c of all) {
      if (new URL(c.url).origin === self.location.origin) {
        await c.focus();
        c.postMessage({ type: 'navigate', url: target });
        return;
      }
    }
    await self.clients.openWindow(target);
  })());
});
