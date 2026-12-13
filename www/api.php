<?php
/* JSON API giriş noktası: /api.php?r=rota */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

if (!etd_installed()) {
    send_json(['ok' => false, 'error' => 'not_installed', 'message' => 'Kurulum henüz yapılmadı.'], 503);
    exit;
}

$route = preg_replace('~[^a-z0-9/\-]~', '', strtolower((string) ($_GET['r'] ?? '')));
$routes = array_merge(
    require __DIR__ . '/app/api/auth.php',
    require __DIR__ . '/app/api/member.php',
    require __DIR__ . '/app/api/admin.php',
    require __DIR__ . '/app/api/update.php',
    etd_modules()['actions']
);

// Bu rotalar yalnızca okuma yapar; GET ile çağrılabilir
$readOnly = ['auth/me', 'auth/verify', 'sync', 'notify/list', 'partners/search', 'partners/countries', 'admin/members', 'admin/stats', 'admin/programs', 'admin/audit', 'admin/backup', 'health', 'update/status'];

try {
    etd_migrate();
    if (!isset($routes[$route])) {
        fail('not_found', 'İstek bulunamadı.', 404);
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'POST' && !in_array($route, $readOnly, true)) {
        fail('method', 'Bu istek POST ile yapılmalı.', 405);
    }
    if ($method === 'POST') {
        require_csrf();
    }
    $result = $routes[$route]();
    send_json(['ok' => true] + (is_array($result) ? $result : []));
} catch (ApiError $e) {
    send_json(['ok' => false, 'error' => $e->errCode, 'message' => $e->getMessage()], $e->http);
} catch (Throwable $e) {
    error_log('[etd] ' . $route . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    send_json(['ok' => false, 'error' => 'server', 'message' => 'Beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.'], 500);
}

// Sırada kalmış e-posta ve bildirimleri ara ara işle (yanıt gönderildikten sonra)
if (random_int(1, 20) === 1) {
    defer(function (): void {
        process_mail_queue(10);
        process_push_queue(50);
    });
}
// Yeni sürüm denetimi: belirlenen aralıkta bir kez, yanıt gönderildikten sonra
try {
    if ($route !== 'health' && !str_starts_with($route, 'update/') && update_due()) {
        update_state_set(['checked_at' => time()]);
        defer('update_auto');
    }
} catch (Throwable $e) {
    error_log('[etd] güncelleme denetimi: ' . $e->getMessage());
}
run_deferred();
