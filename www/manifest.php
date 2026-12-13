<?php
/* Web uygulaması bildirimi (telefona kurulum için). */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$name = etd_installed() ? (string) setting('site_name', 'Destek Ağı') : 'Destek Ağı';
$short = mb_strlen($name) > 14 ? trim(preg_replace('/\s+(Destek\s+)?Ağı$/u', '', $name) ?? $name) : $name;
if (mb_strlen($short) > 14) {
    $short = mb_substr($short, 0, 14);
}

$shots = [];
foreach (['narrow' => [1170, 2532], 'wide' => [2560, 1600]] as $form => [$w, $hgt]) {
    if (is_file(__DIR__ . "/assets/icons/screenshot-$form.png")) {
        $shots[] = ['src' => "assets/icons/screenshot-$form.png", 'sizes' => "{$w}x{$hgt}", 'type' => 'image/png', 'form_factor' => $form, 'label' => $name];
    }
}

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo json_encode([
    'id' => '/',
    'name' => $name,
    'short_name' => $short,
    'description' => 'Öğretmenleri mentorlarla buluşturan destek ağı.',
    'lang' => 'tr',
    'dir' => 'ltr',
    'start_url' => '/?kaynak=uygulama',
    'scope' => '/',
    'display' => 'standalone',
    'display_override' => ['standalone', 'minimal-ui'],
    'orientation' => 'any',
    'background_color' => '#2c286c',
    'theme_color' => '#2c286c',
    'categories' => ['education', 'productivity'],
    'icons' => [
        ['src' => 'assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => 'assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => 'assets/icons/maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ['src' => 'assets/icons/maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Destek iste', 'short_name' => 'Destek iste', 'url' => '/#/yeni-talep', 'icons' => [['src' => 'assets/icons/shortcut-help.png', 'sizes' => '96x96']]],
        ['name' => 'Bildirimler', 'short_name' => 'Bildirimler', 'url' => '/#/bildirimler', 'icons' => [['src' => 'assets/icons/shortcut-bell.png', 'sizes' => '96x96']]],
    ],
    'screenshots' => $shots,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
