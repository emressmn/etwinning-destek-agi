<?php
/* Kurulum sihirbazı. Kurulum tamamlanınca kendini devre dışı bırakır (ve silmeyi dener). */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$defaults = require __DIR__ . '/app/kurulum-varsayilan.php';
$h = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$errors = [];
$done = false;
$configText = null;

/* ---- Gereksinimler ---- */
$checks = [
    ['PHP 8.1 veya üzeri', version_compare(PHP_VERSION, '8.1.0', '>='), 'Sürüm: ' . PHP_VERSION, true],
    ['PDO MySQL eklentisi', extension_loaded('pdo_mysql'), '', true],
    ['OpenSSL eklentisi', extension_loaded('openssl'), 'Anlık bildirimler ve güvenli bağlantılar için', true],
    ['mbstring eklentisi', extension_loaded('mbstring'), 'Türkçe karakterler için', true],
    ['cURL eklentisi', extension_loaded('curl'), 'Yoksa anlık bildirimler gönderilemez, uygulama yine çalışır', false],
    ['app klasörü yazılabilir', is_writable(__DIR__ . '/app'), 'Ayar dosyası buraya yazılacak', false],
    ['HTTPS bağlantısı', is_https(), 'Telefona kurulum ve bildirimler için gerekli', false],
];
$blocking = array_filter($checks, fn ($c) => $c[3] && !$c[1]);

/* ---- Form CSRF ---- */
$csrf = (string) ($_COOKIE['etd_install'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $csrf)) {
    $csrf = bin2hex(random_bytes(16));
    setcookie('etd_install', $csrf, ['path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
}

$in = fn (string $k, string $d = '') => trim((string) ($_POST[$k] ?? $d));
$form = [
    'site_name' => $in('site_name', $defaults['site_name']),
    'site_url' => $in('site_url', base_url()),
    'db_host' => $in('db_host', $defaults['db_host']),
    'db_name' => $in('db_name', $defaults['db_name']),
    'db_user' => $in('db_user', $defaults['db_user']),
    'db_prefix' => $in('db_prefix', $defaults['db_prefix']),
    'admin_name' => $in('admin_name'),
    'admin_email' => strtolower($in('admin_email', $defaults['admin_email'] ?? '')),
    'admin_school' => $in('admin_school'),
];

if (etd_installed()) {
    $done = true;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Form süresi doldu. Sayfayı yenileyip tekrar deneyin.';
    }
    if ($blocking) {
        $errors[] = 'Sunucu gereksinimleri karşılanmıyor.';
    }
    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $pw = (string) ($_POST['admin_pass'] ?? '');
    $pw2 = (string) ($_POST['admin_pass2'] ?? '');
    // Güvenlik: yalnızca aynı sunucudaki veritabanına izin verilir
    if (!preg_match('~^(localhost|127\.0\.0\.1|::1)(:\d+)?$|^localhost;unix_socket=/[\w/.\-]+$~', $form['db_host'])) {
        $errors[] = 'Veritabanı sunucusu localhost olmalı.';
    }
    if (!preg_match('/^[a-z][a-z0-9_]{0,15}$/', $form['db_prefix'])) {
        $errors[] = 'Tablo öneki yalnızca küçük harf, rakam ve alt çizgi içerebilir.';
    }
    if ($form['site_name'] === '' || $form['db_name'] === '' || $form['db_user'] === '') {
        $errors[] = 'Site adı, veritabanı adı ve kullanıcısı boş bırakılamaz.';
    }
    if ($form['admin_name'] === '' || !filter_var($form['admin_email'], FILTER_VALIDATE_EMAIL) || $form['admin_school'] === '') {
        $errors[] = 'Yönetici adı, geçerli bir e-posta ve okul/kurum bilgisi gerekli.';
    }
    if (mb_strlen($pw) < 10) {
        $errors[] = 'Yönetici şifresi en az 10 karakter olmalı.';
    } elseif ($pw !== $pw2) {
        $errors[] = 'Yönetici şifreleri birbirini tutmuyor.';
    }
    $siteUrl = rtrim(clean_url($form['site_url']), '/');
    if ($siteUrl === '') {
        $errors[] = 'Site adresi geçerli değil.';
    }

    if (!$errors) {
        try {
            $pdo = db_connect($form['db_host'], $form['db_name'], $form['db_user'], $dbPass);
        } catch (Throwable $e) {
            $errors[] = 'Veritabanına bağlanılamadı. Bilgileri kontrol edin. (' . $e->getMessage() . ')';
        }
    }

    if (!$errors) {
        $secret = bin2hex(random_bytes(32));
        $GLOBALS['etd_install_cfg'] = ['db' => ['host' => $form['db_host'], 'name' => $form['db_name'], 'user' => $form['db_user'], 'pass' => $dbPass, 'prefix' => $form['db_prefix']], 'secret' => $secret];
        try {
            $existing = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($form['db_prefix'] . 'users'))->fetchColumn();
            if ($existing && (int) $pdo->query('SELECT COUNT(*) FROM ' . $form['db_prefix'] . 'users')->fetchColumn() > 0) {
                throw new RuntimeException('Bu veritabanında zaten bir kurulum var. Yeniden kurmak için önce tabloları silin ya da farklı bir tablo öneki seçin.');
            }
            foreach (require __DIR__ . '/app/schema.php' as $sql) {
                $pdo->exec(str_replace('{p}', $form['db_prefix'], $sql));
            }
            $pdo->exec('INSERT IGNORE INTO ' . $form['db_prefix'] . 'seq (id, v) VALUES (1, 0)');

            require __DIR__ . '/app/api/admin.php';
            [$vpub, $vpriv] = vapid_generate();
            $host = (string) parse_url($siteUrl, PHP_URL_HOST);
            setting_set('site_name', $form['site_name']);
            setting_set('site_url', $siteUrl);
            setting_set('registration', 'approval');
            setting_set('email_verify', false);
            $contact = (string) ($defaults['contact_email'] ?? $form['admin_email']);
            setting_set('contact_email', $contact);
            setting_set('privacy_text', str_replace('[iletişim adresi]', $contact, require __DIR__ . '/app/privacy-template.php'));
            // Gönderen: Gmail hesabı (SMTP). Uygulama şifresini site yöneticisi Yönetim › Site ayarları'nda girer.
            setting_set('mail', str_ends_with($contact, '@gmail.com')
                ? ['driver' => 'smtp', 'from' => $contact, 'from_name' => $form['site_name'], 'host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls', 'user' => $contact, 'pass' => '']
                : ['driver' => 'mail', 'from' => 'bildirim@' . preg_replace('/^www\./', '', $host), 'from_name' => $form['site_name'], 'host' => '', 'port' => 587, 'secure' => 'tls', 'user' => '', 'pass' => '']);
            setting_set('update', update_defaults());
            setting_set('db_version', ETD_VERSION);
            setting_set('credit', (string) ($defaults['credit'] ?? ''));
            setting_set('vapid', ['public' => $vpub, 'private' => $vpriv]);
            setting_set('installed_at', date('c'));

            q('INSERT INTO ' . t('users') . ' (email, name, school, pass_hash, status, is_super, email_verified, consent_at, created_at, rev)
               VALUES (?, ?, ?, ?, \'active\', 1, 1, ?, ?, ?)',
                [$form['admin_email'], $form['admin_name'], $form['admin_school'], password_hash($pw, PASSWORD_DEFAULT), now_sql(), now_sql(), next_rev()]);
            $adminId = (int) db()->lastInsertId();

            create_program_from_preset('etwinning', 'eTwinning', 'etwinning', true, $adminId);
            create_program_from_preset('erasmus', 'Erasmus+', 'erasmus', false, $adminId);
            q('INSERT INTO ' . t('members') . ' (user_id, program_id, role, mentor, profile, joined_at, rev) VALUES (?, \'etwinning\', \'admin\', \'none\', \'{}\', ?, ?)',
                [$adminId, now_sql(), next_rev()]);

            $configText = "<?php\n/* Kurulum sihirbazı oluşturdu: " . date('Y-m-d H:i') . " */\ndefined('ETD_APP') || exit;\n\nreturn " . var_export($GLOBALS['etd_install_cfg'], true) . ";\n";
            $target = __DIR__ . '/app/config.php';
            if (@file_put_contents($target, $configText, LOCK_EX) !== false) {
                @chmod($target, 0640);
                $configText = null;
                @unlink(__FILE__);
            }
            $done = true;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Kurulum</title>
<style>
:root{color-scheme:light dark;--bg:#f6f5fb;--card:#fff;--ink:#1b1840;--mut:#5d5980;--line:#e4e2f0;--blue:#2c286c;--ok:#0b7a4b;--bad:#b3261e;--warn:#b04a0c}
@media (prefers-color-scheme:dark){:root{--bg:#121027;--card:#1b1935;--ink:#edecf8;--mut:#aaa6c9;--line:#322e56;--blue:#b4aef2;--on-blue:#121027;--ok:#52cf92;--bad:#ff8a82;--warn:#ffa267}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
.wrap{max-width:720px;margin:0 auto;padding:32px max(16px,4vw) 64px}
header{display:flex;align-items:center;gap:12px;margin-bottom:22px}header b{font-size:22px}
h1{font-size:30px;margin:0 0 6px;letter-spacing:-.02em}h2{font-size:18px;margin:0 0 12px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px 22px;margin-bottom:16px}
.muted{color:var(--mut)}.small{font-size:14px}
ul.req{list-style:none;padding:0;margin:0;display:grid;gap:6px}ul.req li{display:flex;gap:10px;align-items:baseline}
.ok{color:var(--ok);font-weight:700}.bad{color:var(--bad);font-weight:700}.warn{color:var(--warn);font-weight:700}
label{display:grid;gap:4px;font-weight:600;font-size:15px;margin-bottom:12px}label small{font-weight:400;color:var(--mut)}
input{font:inherit;color:inherit;background:var(--card);border:1px solid color-mix(in srgb,var(--mut) 50%,transparent);border-radius:10px;padding:10px 12px;width:100%}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:0 14px;align-items:end}
button{font:600 16px system-ui,sans-serif;background:var(--blue);color:var(--on-blue,#fff);border:0;border-radius:12px;padding:12px 22px;cursor:pointer}
.err{background:color-mix(in srgb,var(--bad) 12%,transparent);color:var(--bad);border-radius:12px;padding:12px 16px;margin-bottom:16px}
.err li{margin:2px 0}
pre{background:var(--bg);padding:12px;border-radius:10px;overflow-x:auto;font-size:13px}
a{color:var(--blue)}
</style>
</head>
<body>
<div class="wrap">
<header><svg width="46" height="34" viewBox="0 0 46 34" aria-hidden="true"><circle cx="17" cy="17" r="13" fill="none" stroke="#f3ce4c" stroke-width="4"/><circle cx="29" cy="17" r="13" fill="none" stroke="#2c286c" stroke-width="4"/></svg><b>Destek Ağı kurulumu</b></header>

<?php if ($done && $configText === null): ?>
  <div class="card">
    <h1>Kurulum tamamlandı</h1>
    <p>Sistem hazır. Oluşturduğunuz yönetici hesabıyla giriş yapabilirsiniz.</p>
    <?php if (is_file(__FILE__)): ?><p class="warn">Güvenlik için <code>kurulum.php</code> dosyasını sunucudan silin. (Silinmese de yeniden kurulum yapılamaz.)</p><?php endif; ?>
    <p><a href="./">Uygulamayı aç →</a></p>
  </div>
<?php elseif ($done && $configText !== null): ?>
  <div class="card">
    <h1>Son bir adım</h1>
    <p>Veritabanı kuruldu ama ayar dosyası sunucuya yazılamadı. Aşağıdaki metni <code>app/config.php</code> adıyla kaydedip SFTP ile yükleyin, sonra <code>kurulum.php</code> dosyasını silin.</p>
    <pre><?= $h($configText) ?></pre>
  </div>
<?php else: ?>
  <h1>Hoş geldiniz</h1>
  <p class="muted">Bu sihirbaz veritabanı tablolarını oluşturur, eTwinning programını hazırlar ve site yöneticisi hesabınızı açar. Yaklaşık bir dakika sürer.</p>

  <?php if ($errors): ?><div class="err" role="alert"><b>Kurulum yapılamadı:</b><ul><?php foreach ($errors as $e): ?><li><?= $h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <div class="card">
    <h2>Sunucu kontrolü</h2>
    <ul class="req">
      <?php foreach ($checks as [$name, $ok, $note, $required]): ?>
        <li><span class="<?= $ok ? 'ok' : ($required ? 'bad' : 'warn') ?>"><?= $ok ? '✓' : ($required ? '✕' : '!') ?></span><span><?= $h($name) ?><?= $note ? ' <span class="muted small">· ' . $h($note) . '</span>' : '' ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>

  <?php if (!$blocking): ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
    <div class="card">
      <h2>Site</h2>
      <div class="grid">
        <label>Site adı<input name="site_name" value="<?= $h($form['site_name']) ?>" required></label>
        <label>Site adresi<input name="site_url" value="<?= $h($form['site_url']) ?>" required></label>
      </div>
    </div>
    <div class="card">
      <h2>Veritabanı</h2>
      <p class="muted small">Hosting sağlayıcınızın verdiği bilgiler. Şifre yalnızca sunucudaki ayar dosyasına yazılır.</p>
      <div class="grid">
        <label>Sunucu<input name="db_host" value="<?= $h($form['db_host']) ?>" required></label>
        <label>Veritabanı adı<input name="db_name" value="<?= $h($form['db_name']) ?>" required></label>
        <label>Kullanıcı adı<input name="db_user" value="<?= $h($form['db_user']) ?>" required></label>
        <label>Şifre<input name="db_pass" type="password" autocomplete="new-password"></label>
        <label>Tablo öneki <small>Değiştirmeniz gerekmez</small><input name="db_prefix" value="<?= $h($form['db_prefix']) ?>" required></label>
      </div>
    </div>
    <div class="card">
      <h2>Site yöneticisi hesabı</h2>
      <div class="grid">
        <label>Ad soyad<input name="admin_name" value="<?= $h($form['admin_name']) ?>" required></label>
        <label>E-posta<input name="admin_email" type="email" value="<?= $h($form['admin_email']) ?>" required></label>
        <label>Okul / kurum<input name="admin_school" value="<?= $h($form['admin_school']) ?>" required></label>
        <label>Şifre <small>En az 10 karakter</small><input name="admin_pass" type="password" autocomplete="new-password" required minlength="10"></label>
        <label>Şifre (tekrar)<input name="admin_pass2" type="password" autocomplete="new-password" required minlength="10"></label>
      </div>
    </div>
    <button type="submit">Kurulumu başlat</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
