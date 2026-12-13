<?php
/* Sürüm güncelleme (yalnızca site yöneticisi) ve herkese açık sağlık denetimi. */
defined('ETD_APP') || exit;

function update_fail(Throwable $e): void
{
    if ($e instanceof ApiError) {
        throw $e;
    }
    $kind = $e instanceof UpdateError ? $e->kind : 'update';
    fail($kind, $e->getMessage(), $kind === 'busy' ? 409 : 400);
}

return [
    // Kurulumdan sonraki ve her güncellemeden sonraki denetim: veritabanı, kütüphaneler ve modüller yükleniyor mu?
    'health' => function (): array {
        qval('SELECT 1');
        etd_modules();
        return ['version' => ETD_VERSION, 'date' => ETD_RELEASE_DATE];
    },

    'update/status' => function (): array {
        require_super();
        return update_status();
    },

    'update/check' => function (): array {
        require_super();
        try {
            update_check();
        } catch (Throwable $e) {
            // Hata durum bilgisine yazıldı; ekranda gösterilir
        }
        return update_status();
    },

    'update/apply' => function (): array {
        require_super();
        try {
            $m = update_check();
            if (version_compare($m['version'], ETD_VERSION, '<')) {
                fail('older', 'Kaynaktaki sürüm (' . $m['version'] . ') kurulu sürümden eski.');
            }
            $r = update_apply($m, [], true, 'manual');
        } catch (Throwable $e) {
            update_fail($e);
        }
        audit('update.apply', ($r['from'] ?? ETD_VERSION) . ' → ' . $r['version']);
        return ['result' => $r];
    },

    'update/rollback' => function (): array {
        require_super();
        try {
            $r = update_rollback();
        } catch (Throwable $e) {
            update_fail($e);
        }
        audit('update.rollback', ETD_VERSION . ' → ' . $r['version']);
        return ['result' => $r];
    },

    'update/settings' => function (): array {
        require_super();
        $b = body();
        $patch = [];
        if (array_key_exists('auto', $b)) {
            $patch['auto'] = (bool) $b['auto'];
            if ($patch['auto']) {
                $patch['skip'] = '';
            }
        }
        if (array_key_exists('token', $b)) {
            $tok = trim((string) $b['token']);
            if ($tok !== '' && !preg_match('/^[A-Za-z0-9_]{20,255}$/', $tok)) {
                fail('token', 'Erişim anahtarı geçersiz görünüyor.');
            }
            $patch['token'] = $tok;
        }
        update_settings_set($patch);
        audit('update.settings', implode(',', array_keys($patch)));
        return update_status();
    },

    // Elle güncelleme: sunucu GitHub'a ulaşamıyorsa paket dosyası buradan yüklenir. Şifre yeniden sorulur.
    'update/upload' => function (): array {
        $u = require_super();
        rate_limit('update-upload:' . $u['id'], 10, 3600);
        $row = q1('SELECT pass_hash FROM ' . t('users') . ' WHERE id = ?', [$u['id']]);
        if (!$row || !password_verify((string) ($_POST['password'] ?? ''), $row['pass_hash'])) {
            fail('password', 'Şifre doğru değil.', 403);
        }
        $f = $_FILES['paket'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            fail('upload', 'Paket yüklenemedi' . (in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? ': dosya sunucu sınırından büyük.' : '.'));
        }
        try {
            [$m, $contents] = update_read_bundle((string) file_get_contents($f['tmp_name']));
            $r = update_apply($m, $contents, false, 'upload');
        } catch (Throwable $e) {
            update_fail($e);
        }
        audit('update.upload', ETD_VERSION . ' → ' . $r['version']);
        return ['result' => $r];
    },
];
