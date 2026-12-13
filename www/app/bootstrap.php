<?php
/* Uygulamanın giriş noktası: yapılandırma, kütüphaneler ve modüller burada yüklenir. */
declare(strict_types=1);

const ETD_APP = true;
$etdRelease = require __DIR__ . '/version.php';
define('ETD_VERSION', (string) $etdRelease['version']);
define('ETD_RELEASE_DATE', (string) $etdRelease['date']);
unset($etdRelease);
define('ETD_WWW', dirname(__DIR__));

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

require __DIR__ . '/lib/core.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/push.php';
require __DIR__ . '/lib/notify.php';
require __DIR__ . '/lib/docs.php';
require __DIR__ . '/lib/update.php';

/** Yapılandırma dosyası (kurulum sihirbazı oluşturur). Kurulum yapılmadıysa null. */
function etd_config(): ?array
{
    if (isset($GLOBALS['etd_install_cfg'])) {
        return $GLOBALS['etd_install_cfg'];
    }
    static $cfg = false;
    if ($cfg === false) {
        $f = __DIR__ . '/config.php';
        $cfg = is_file($f) ? (require $f) : null;
        if (!is_array($cfg)) {
            $cfg = null;
        }
    }
    return $cfg;
}

function etd_installed(): bool
{
    return etd_config() !== null;
}

/**
 * Veritabanını kurulu sürüme getirir. Güncellemeden sonraki ilk istekte çalışır:
 * eksik tabloları açar ve sırası gelen geçişleri (app/migrations.php) uygular.
 */
function etd_migrate(): void
{
    if ((string) setting('db_version', '1.0.0') === ETD_VERSION) {
        return;
    }
    $lock = etd_config()['db']['name'] . '.etd_migrate';
    if ((int) qval('SELECT GET_LOCK(?, 20)', [$lock]) !== 1) {
        throw new RuntimeException('Veritabanı güncellemesi başka bir istekte sürüyor.');
    }
    try {
        unset($GLOBALS['etd_settings']);
        $from = (string) setting('db_version', '1.0.0');
        if ($from === ETD_VERSION) {
            return;
        }
        foreach (require __DIR__ . '/schema.php' as $sql) {
            db()->exec(str_replace('{p}', etd_config()['db']['prefix'], $sql));
        }
        $steps = require __DIR__ . '/migrations.php';
        uksort($steps, 'version_compare');
        foreach ($steps as $v => $fn) {
            if (version_compare((string) $v, $from, '>') && version_compare((string) $v, ETD_VERSION, '<=')) {
                $fn();
            }
        }
        setting_set('db_version', ETD_VERSION);
    } finally {
        qval('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
