<?php
/* Uygulama kabuğu: tek sayfa uygulamanın HTML'i. Kullanıcıya özel veri içermez (çevrimdışı önbelleğe alınır). */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

// Herkese açık tanıtım sayfası: /tanitim
if (rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/') === '/tanitim') {
    require __DIR__ . '/tanitim.php';
    exit;
}

if (!etd_installed()) {
    if (is_file(__DIR__ . '/kurulum.php')) {
        header('Location: kurulum.php', true, 302);
        exit;
    }
    http_response_code(503);
    exit('Kurulum dosyası bulunamadı.');
}

try {
    etd_migrate();
} catch (Throwable $e) {
    error_log('[etd] geçiş: ' . $e->getMessage());
}

/** Varlık adresine sürüm ekler: dosya değişince tarayıcı yenisini alır. */
function asset(string $path): string
{
    $f = __DIR__ . '/' . $path;
    return $path . '?v=' . (is_file($f) ? substr(md5((string) filemtime($f) . filesize($f)), 0, 10) : ETD_VERSION);
}

$site = htmlspecialchars((string) setting('site_name', 'Destek Ağı'), ENT_QUOTES, 'UTF-8');
$modules = glob(__DIR__ . '/assets/js/modules/*.js') ?: [];
sort($modules);

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; frame-ancestors 'self' https://*.meb.gov.tr; base-uri 'self'; form-action 'self'; object-src 'none'");
header('Cache-Control: no-cache');
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= $site ?></title>
<meta name="description" content="Öğretmenleri mentorlarla buluşturan destek ağı: destek talepleri, ortak okul rehberi, duyurular, rehberler ve araçlar.">
<meta name="theme-color" content="#2c286c" id="meta-theme">
<meta name="color-scheme" content="light dark">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= $site ?>">
<meta name="format-detection" content="telephone=no">
<link rel="manifest" href="manifest.php">
<link rel="icon" href="assets/icons/favicon.svg" type="image/svg+xml">
<link rel="icon" href="assets/icons/favicon-32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<link rel="preload" href="assets/fonts/lexend-latin-600.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/source-sans-3-latin-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
<div id="app" aria-live="polite">
  <div class="splash">
    <svg class="splash-mark" viewBox="0 0 92 68" aria-hidden="true"><circle cx="34" cy="34" r="26" fill="none" stroke="#f3ce4c" stroke-width="8"/><circle cx="58" cy="34" r="26" fill="none" stroke="currentColor" stroke-width="8"/></svg>
    <p><?= $site ?></p>
  </div>
</div>
<noscript><p style="padding:24px;font:16px system-ui">Bu uygulama için JavaScript açık olmalı.</p></noscript>
<script type="application/json" id="etd-boot"><?= json_encode(['version' => ETD_VERSION, 'date' => ETD_RELEASE_DATE, 'site' => (string) setting('site_name', '')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('assets/js/core.js') ?>"></script>
<script src="<?= asset('assets/js/ui.js') ?>"></script>
<script src="<?= asset('assets/js/auth.js') ?>"></script>
<?php foreach ($modules as $m): ?>
<script src="<?= asset('assets/js/modules/' . basename($m)) ?>"></script>
<?php endforeach; ?>
<script src="<?= asset('assets/js/main.js') ?>"></script>
</body>
</html>
