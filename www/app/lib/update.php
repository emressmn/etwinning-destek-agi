<?php
/* Kendi kendini güncelleme.
   Sunucu, sürüm kaynağındaki (GitHub deposu) release/latest.json dosyasını ara ara denetler. Yeni sürüm varsa
   yalnızca değişen dosyaları indirir, her birini SHA-256 ile doğrular, değişecek dosyaların yedeğini alır,
   yenileri yerine koyar ve sağlık denetimi yapar. Denetim geçmezse kendiliğinden önceki sürüme döner.
   Yapılandırma dosyası (app/config.php) ve kurulum sihirbazı hiçbir zaman değiştirilmez. */
defined('ETD_APP') || exit;

const ETD_UPDATE_SOURCE = 'https://raw.githubusercontent.com/emressmn/etwinning-destek-agi/main/release/latest.json';
const ETD_UPDATE_KEEP = 3;
const ETD_UPDATE_SKIP = ['app/config.php', 'kurulum.php', 'app/release.json'];

final class UpdateError extends RuntimeException
{
    public string $kind;

    public function __construct(string $kind, string $message)
    {
        parent::__construct($message);
        $this->kind = $kind;
    }
}

/* ---------------- Ayarlar ve durum ---------------- */

function update_defaults(): array
{
    return ['auto' => true, 'interval' => 1800, 'token' => '', 'skip' => ''];
}

function update_settings(): array
{
    return array_merge(update_defaults(), (array) setting('update', []));
}

function update_source(): string
{
    $c = etd_config() ?? [];
    return (string) ($c['update_source'] ?? ETD_UPDATE_SOURCE);
}

function update_state(): array
{
    return array_merge(['checked_at' => 0, 'latest' => null, 'error' => '', 'history' => []], (array) setting('update_state', []));
}

function update_state_set(array $patch): void
{
    unset($GLOBALS['etd_settings']);
    setting_set('update_state', array_merge(update_state(), $patch));
}

function update_log(string $kind, string $msg, array $extra = []): void
{
    unset($GLOBALS['etd_settings']);
    $st = update_state();
    array_unshift($st['history'], ['at' => time(), 'kind' => $kind, 'msg' => mb_substr($msg, 0, 400)] + $extra);
    $st['history'] = array_slice($st['history'], 0, 20);
    setting_set('update_state', $st);
}

/** Güncelleme verilerinin klasörü (yedekler, kilit). Nokta ile başladığı için sunucu dışarı vermez. */
function update_data_dir(): string
{
    $d = ETD_WWW . '/app/.data';
    if (!is_dir($d)) {
        @mkdir($d, 0755, true);
        @file_put_contents($d . '/index.html', '');
        @file_put_contents($d . '/.htaccess', "Require all denied\n");
    }
    return $d;
}

/** Kurulu sürümün dosya listesi (app/release.json). */
function update_installed_manifest(): array
{
    $f = ETD_WWW . '/app/release.json';
    $m = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($m) && is_array($m['files'] ?? null) ? $m : ['version' => ETD_VERSION, 'files' => []];
}

/* ---------------- Ağ ---------------- */

function update_url_ok(string $url): bool
{
    $u = parse_url($url);
    if (!$u || empty($u['host']) || !in_array($u['scheme'] ?? '', ['https', 'http'], true)) {
        return false;
    }
    // Düz http yalnızca yerel denemelerde
    return $u['scheme'] === 'https' || in_array($u['host'], ['localhost', '127.0.0.1'], true);
}

function update_curl_opts(string $url, int $timeout, int $max): array
{
    $headers = ['Accept: */*', 'Cache-Control: no-cache'];
    $tok = (string) update_settings()['token'];
    if ($tok !== '' && in_array(parse_url($url, PHP_URL_HOST), ['raw.githubusercontent.com', 'api.github.com'], true)) {
        $headers[] = 'Authorization: token ' . $tok;
    }
    return [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_USERAGENT => 'ETD-Guncelleyici/' . ETD_VERSION,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        // PHP 8.1 uyumlu ilerleme denetimi (yeni XFERINFO seçeneği yalnızca PHP 8.2 ve sonrasında var)
        CURLOPT_NOPROGRESS => false,
        CURLOPT_PROGRESSFUNCTION => static fn ($c, $dlTotal, $dl) => ($dlTotal > $max || $dl > $max) ? 1 : 0,
    ];
}

/** @return array{0:int,1:string,2:string} durum kodu, gövde, hata */
function update_http(string $url, int $timeout = 20, int $max = 8_000_000, array $extra = []): array
{
    if (!function_exists('curl_init')) {
        return [0, '', 'Sunucuda PHP curl eklentisi yok.'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, $extra + update_curl_opts($url, $timeout, $max));
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = $body === false ? curl_error($ch) : '';
    curl_close($ch);
    return [$body === false ? 0 : $code, is_string($body) ? $body : '', $err];
}

/* ---------------- Sürüm bilgisi ---------------- */

function update_path_ok(string $p): bool
{
    return $p !== '' && strlen($p) < 200
        && preg_match('~^[A-Za-z0-9_\-][A-Za-z0-9_\-./]*$~', $p) === 1
        && !str_contains($p, '..') && !str_contains($p, '//')
        && preg_match('~(^|/)\.~', $p) !== 1;
}

function update_validate_meta($m, bool $needBase): array
{
    if (!is_array($m) || ($m['app'] ?? '') !== 'etd' || !preg_match('/^\d+\.\d+\.\d+$/', (string) ($m['version'] ?? ''))
        || !is_array($m['files'] ?? null) || !$m['files']) {
        throw new UpdateError('meta', 'Sürüm bilgisi okunamadı.');
    }
    foreach ($m['files'] as $p => $h) {
        if (!update_path_ok((string) $p) || !preg_match('/^[0-9a-f]{64}$/', (string) $h)) {
            throw new UpdateError('meta', 'Sürüm bilgisinde geçersiz dosya: ' . $p);
        }
    }
    if ($needBase) {
        $base = (string) ($m['base'] ?? '');
        if (!update_url_ok($base) || !str_ends_with($base, '/')
            || parse_url($base, PHP_URL_HOST) !== parse_url(update_source(), PHP_URL_HOST)) {
            throw new UpdateError('meta', 'Sürüm bilgisindeki dosya adresi geçersiz.');
        }
    }
    $m['notes'] = array_values(array_filter(array_map(fn ($n) => mb_substr(trim((string) $n), 0, 300), (array) ($m['notes'] ?? []))));
    $m['date'] = mb_substr((string) ($m['date'] ?? ''), 0, 20);
    $m['min_php'] = preg_match('/^\d+\.\d+(\.\d+)?$/', (string) ($m['min_php'] ?? '')) ? (string) $m['min_php'] : '8.1';
    return $m;
}

/** Kaynaktaki son sürüm bilgisini okur ve durumu kaydeder. */
function update_check(): array
{
    update_state_set(['checked_at' => time()]);
    try {
        $src = update_source();
        if (!update_url_ok($src)) {
            throw new UpdateError('source', 'Güncelleme kaynağı geçersiz.');
        }
        [$code, $body, $err] = update_http($src . (str_contains($src, '?') ? '&' : '?') . 't=' . time(), 15, 2_000_000);
        if ($code !== 200) {
            throw new UpdateError('source', $code === 404
                ? 'Güncelleme kaynağı bulunamadı (depo henüz yayımlanmamış ya da gizli olabilir).'
                : 'Güncelleme kaynağına ulaşılamadı' . ($err !== '' ? ': ' . $err : ' (HTTP ' . $code . ').'));
        }
        $m = update_validate_meta(json_decode($body, true), true);
        update_state_set(['latest' => ['version' => $m['version'], 'date' => $m['date'], 'notes' => $m['notes']], 'error' => '']);
        return $m;
    } catch (Throwable $e) {
        update_state_set(['error' => $e->getMessage()]);
        throw $e;
    }
}

/* ---------------- Plan, indirme, yazma ---------------- */

/** Hangi dosyalar değişecek, hangileri kalkacak? */
function update_plan(array $m): array
{
    $changed = [];
    foreach ($m['files'] as $p => $h) {
        if (in_array($p, ETD_UPDATE_SKIP, true)) {
            continue;
        }
        $f = ETD_WWW . '/' . $p;
        if (!is_file($f) || !hash_equals((string) $h, (string) hash_file('sha256', $f))) {
            $changed[] = (string) $p;
        }
    }
    $removed = [];
    foreach (array_keys(update_installed_manifest()['files']) as $p) {
        $p = (string) $p;
        if (!isset($m['files'][$p]) && update_path_ok($p) && !in_array($p, ETD_UPDATE_SKIP, true) && is_file(ETD_WWW . '/' . $p)) {
            $removed[] = $p;
        }
    }
    // Önce varlıklar, sonra kütüphaneler, en son giriş dosyaları yazılır
    $rank = fn ($p) => str_starts_with($p, 'assets/') ? 0 : (str_starts_with($p, 'app/') ? 1 : 2);
    usort($changed, fn ($a, $b) => [$rank($a), $a] <=> [$rank($b), $b]);
    return ['changed' => $changed, 'removed' => $removed];
}

function update_download(array $m, array $paths): array
{
    if (!function_exists('curl_multi_init')) {
        throw new UpdateError('network', 'Sunucuda PHP curl eklentisi yok.');
    }
    $out = [];
    $total = 0;
    foreach (array_chunk($paths, 8) as $chunk) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($chunk as $p) {
            $url = $m['base'] . str_replace('%2F', '/', rawurlencode($p));
            $ch = curl_init($url);
            curl_setopt_array($ch, update_curl_opts($url, 90, 12_000_000));
            curl_multi_add_handle($mh, $ch);
            $handles[$p] = $ch;
        }
        do {
            $st = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running && $st === CURLM_OK);
        $fail = '';
        foreach ($handles as $p => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            if ($fail !== '') {
                continue;
            }
            if ($code !== 200 || !is_string($body)) {
                $fail = 'Dosya indirilemedi: ' . $p . ' (HTTP ' . $code . ')';
            } elseif (!hash_equals((string) $m['files'][$p], hash('sha256', $body))) {
                $fail = 'İndirilen dosya doğrulanamadı: ' . $p;
            } else {
                $out[$p] = $body;
                $total += strlen($body);
            }
        }
        curl_multi_close($mh);
        if ($fail !== '') {
            throw new UpdateError('download', $fail);
        }
        if ($total > 60_000_000) {
            throw new UpdateError('download', 'Güncelleme beklenenden büyük.');
        }
    }
    return $out;
}

/** Yazılamayan dosyalar (sunucu izinleri). */
function update_unwritable(array $paths): array
{
    $bad = [];
    foreach ($paths as $p) {
        $f = ETD_WWW . '/' . $p;
        $d = dirname($f);
        while (!is_dir($d) && strlen($d) > strlen(ETD_WWW)) {
            $d = dirname($d);
        }
        if (!is_writable($d) || (is_file($f) && !is_writable($f))) {
            $bad[] = $p;
        }
    }
    return $bad;
}

function update_put(string $path, string $content): void
{
    $f = ETD_WWW . '/' . $path;
    $d = dirname($f);
    if (!is_dir($d) && !@mkdir($d, 0755, true) && !is_dir($d)) {
        throw new UpdateError('write', 'Klasör açılamadı: ' . dirname($path));
    }
    $tmp = $f . '.etdyeni';
    if (@file_put_contents($tmp, $content, LOCK_EX) !== strlen($content)) {
        @unlink($tmp);
        throw new UpdateError('write', 'Dosya yazılamadı: ' . $path);
    }
    @chmod($tmp, 0644);
    if (!@rename($tmp, $f)) {
        @unlink($tmp);
        throw new UpdateError('write', 'Dosya yerine konamadı: ' . $path);
    }
}

function update_invalidate(array $paths): void
{
    clearstatcache();
    if (!function_exists('opcache_invalidate')) {
        return;
    }
    foreach ($paths as $p) {
        if (str_ends_with($p, '.php')) {
            @opcache_invalidate(ETD_WWW . '/' . $p, true);
        }
    }
}

/* ---------------- Yedek ve geri dönüş ---------------- */

function update_backup(array $m, array $plan): string
{
    $dir = update_data_dir() . '/yedek/' . date('Ymd-His') . '-' . ETD_VERSION;
    if (!@mkdir($dir . '/dosyalar', 0755, true)) {
        throw new UpdateError('backup', 'Yedek klasörü açılamadı.');
    }
    $created = [];
    $saved = [];
    foreach (array_merge($plan['changed'], $plan['removed']) as $p) {
        $src = ETD_WWW . '/' . $p;
        if (!is_file($src)) {
            $created[] = $p;
            continue;
        }
        $dst = $dir . '/dosyalar/' . $p;
        if (!is_dir(dirname($dst))) {
            @mkdir(dirname($dst), 0755, true);
        }
        if (!@copy($src, $dst)) {
            throw new UpdateError('backup', 'Yedek alınamadı: ' . $p);
        }
        $saved[] = $p;
    }
    if (is_file(ETD_WWW . '/app/release.json')) {
        @copy(ETD_WWW . '/app/release.json', $dir . '/release.json');
    }
    file_put_contents($dir . '/yedek.json', json_encode(['from' => ETD_VERSION, 'to' => $m['version'], 'at' => time(), 'saved' => $saved, 'created' => $created], JSON_UNESCAPED_SLASHES));
    return $dir;
}

function update_restore(string $dir): void
{
    $meta = json_decode((string) @file_get_contents($dir . '/yedek.json'), true);
    if (!is_array($meta)) {
        throw new UpdateError('backup', 'Yedek okunamadı.');
    }
    foreach ((array) $meta['saved'] as $p) {
        if (update_path_ok((string) $p)) {
            update_put((string) $p, (string) file_get_contents($dir . '/dosyalar/' . $p));
        }
    }
    foreach ((array) $meta['created'] as $p) {
        if (update_path_ok((string) $p) && !in_array($p, ETD_UPDATE_SKIP, true)) {
            @unlink(ETD_WWW . '/' . $p);
        }
    }
    if (is_file($dir . '/release.json')) {
        @copy($dir . '/release.json', ETD_WWW . '/app/release.json');
    }
    update_invalidate(array_merge((array) $meta['saved'], (array) $meta['created']));
}

function update_backups(): array
{
    $out = [];
    foreach (glob(ETD_WWW . '/app/.data/yedek/*/yedek.json') ?: [] as $f) {
        $m = json_decode((string) file_get_contents($f), true);
        if (is_array($m)) {
            $out[] = ['id' => basename(dirname($f)), 'from' => (string) $m['from'], 'to' => (string) $m['to'], 'at' => (int) $m['at'] * 1000];
        }
    }
    usort($out, fn ($a, $b) => strcmp($b['id'], $a['id']));
    return $out;
}

function update_rmdir(string $dir): void
{
    if (!is_dir($dir) || !str_starts_with(realpath($dir) ?: '', realpath(ETD_WWW . '/app/.data') ?: "\0")) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}

function update_prune_backups(): void
{
    foreach (array_slice(update_backups(), ETD_UPDATE_KEEP) as $b) {
        update_rmdir(ETD_WWW . '/app/.data/yedek/' . $b['id']);
    }
}

/* ---------------- Sağlık denetimi ---------------- */

/** Sitenin kendisine istek atar. $local: alan adını bu sunucuda (127.0.0.1) çözer. */
function update_probe(string $path, bool $local): array
{
    $base = base_url();
    $u = parse_url($base);
    $extra = [CURLOPT_HTTPHEADER => ['Cache-Control: no-cache']];
    if ($local && !empty($u['host'])) {
        $port = $u['port'] ?? (($u['scheme'] ?? '') === 'https' ? 443 : 80);
        $extra[CURLOPT_RESOLVE] = [$u['host'] . ':' . $port . ':127.0.0.1'];
    }
    [$code, $body, $err] = update_http($base . $path . (str_contains($path, '?') ? '&' : '?') . 'saglik=' . time(), 20, 4_000_000, $extra);
    return ['code' => $code, 'body' => $body, 'err' => $err];
}

/** Hangi yoldan siteye ulaşabiliyoruz? Şu anki sürümün sağlık yanıtıyla sınanır. */
function update_probe_channel(): ?bool
{
    foreach ([true, false] as $local) {
        $r = update_probe('/api.php?r=health', $local);
        $j = json_decode($r['body'], true);
        if ($r['code'] === 200 && is_array($j) && !empty($j['ok']) && ($j['version'] ?? '') === ETD_VERSION) {
            return $local;
        }
    }
    return null;
}

function update_health(?bool $channel, string $expect): array
{
    if ($channel === null) {
        return ['state' => 'unknown', 'detail' => 'Sunucu kendi adresine ulaşamadığı için denetim yapılamadı.'];
    }
    $r = update_probe('/api.php?r=health', $channel);
    $j = json_decode($r['body'], true);
    if ($r['code'] !== 200 || !is_array($j) || empty($j['ok']) || ($j['version'] ?? '') !== $expect) {
        return ['state' => 'fail', 'detail' => 'Yeni sürüm yanıt vermedi (HTTP ' . $r['code'] . ').'];
    }
    $page = update_probe('/', $channel);
    if ($page['code'] !== 200 || !str_contains($page['body'], 'id="etd-boot"')) {
        return ['state' => 'fail', 'detail' => 'Ana sayfa açılmadı (HTTP ' . $page['code'] . ').'];
    }
    $sw = update_probe('/sw.php', $channel);
    if ($sw['code'] !== 200 || !str_contains($sw['body'], 'PRECACHE')) {
        return ['state' => 'fail', 'detail' => 'Uygulama önbellek dosyası açılmadı (HTTP ' . $sw['code'] . ').'];
    }
    return ['state' => 'ok', 'detail' => ''];
}

/* ---------------- Uygulama ---------------- */

/**
 * Sürümü kurar. $contents: elle yüklenen pakette gelen dosyalar; $remote: eksikler kaynaktan indirilsin mi.
 * Hata olursa hiçbir dosya değişmemiş ya da yedekten geri yüklenmiş olur.
 */
function update_apply(array $m, array $contents, bool $remote, string $how): array
{
    @set_time_limit(300);
    ignore_user_abort(true);
    $lockFile = @fopen(update_data_dir() . '/guncelleme.lock', 'c');
    if (!$lockFile || !flock($lockFile, LOCK_EX | LOCK_NB)) {
        throw new UpdateError('busy', 'Şu anda başka bir güncelleme sürüyor.');
    }
    $from = ETD_VERSION;
    try {
        if (version_compare(PHP_VERSION, $m['min_php'], '<')) {
            throw new UpdateError('php', 'Bu sürüm PHP ' . $m['min_php'] . ' istiyor; sunucuda ' . PHP_VERSION . ' var.');
        }
        $plan = update_plan($m);
        if (!$plan['changed'] && !$plan['removed']) {
            return ['result' => 'same', 'version' => $m['version'], 'changed' => 0];
        }
        $need = array_values(array_diff($plan['changed'], array_keys($contents)));
        if ($need) {
            if (!$remote) {
                throw new UpdateError('bundle', 'Pakette eksik dosya var: ' . $need[0]);
            }
            $contents += update_download($m, $need);
        }
        // Sözdizimi denetimi: bozuk bir PHP dosyası hiç yazılmaz (sunucu kendine ulaşamasa bile)
        foreach ($plan['changed'] as $p) {
            if (str_ends_with($p, '.php')) {
                try {
                    token_get_all($contents[$p], TOKEN_PARSE);
                } catch (ParseError $e) {
                    throw new UpdateError('syntax', 'Yeni sürümde hatalı dosya var (' . $p . ', satır ' . $e->getLine() . '); kurulmadı.');
                }
            }
        }
        $bad = update_unwritable(array_merge($plan['changed'], $plan['removed']));
        if ($bad) {
            throw new UpdateError('not_writable', 'Sunucu bazı dosyaları değiştiremiyor (ör. ' . $bad[0] . '). Bu sürümü bir kez FileZilla ile yükleyin.');
        }
        $channel = update_probe_channel();
        $backup = update_backup($m, $plan);
        try {
            foreach ($plan['changed'] as $p) {
                update_put($p, $contents[$p]);
            }
            foreach ($plan['removed'] as $p) {
                @unlink(ETD_WWW . '/' . $p);
            }
            update_put('app/release.json', json_encode(['app' => 'etd', 'version' => $m['version'], 'date' => $m['date'], 'files' => $m['files']], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
        } catch (Throwable $e) {
            update_restore($backup);
            update_rmdir($backup);
            throw $e;
        }
        update_invalidate(array_merge($plan['changed'], $plan['removed'], ['app/release.json']));

        $health = update_health($channel, $m['version']);
        if ($health['state'] === 'fail') {
            update_restore($backup);
            update_rmdir($backup);
            update_settings_set(['skip' => $m['version']]);
            update_log('fail', $m['version'] . ' kurulamadı, ' . $from . ' sürümüne geri dönüldü. ' . $health['detail'], ['from' => $from, 'to' => $m['version'], 'how' => $how]);
            throw new UpdateError('health', 'Yeni sürüm denetimden geçemedi; ' . $from . ' sürümüne geri dönüldü. ' . $health['detail']);
        }
        update_prune_backups();
        $s = update_settings();
        if ($s['skip'] === $m['version']) {
            update_settings_set(['skip' => '']);
        }
        $msg = $from . ' → ' . $m['version'] . ' (' . count($plan['changed']) . ' dosya)' . ($health['state'] === 'unknown' ? ' · ' . $health['detail'] : '');
        update_log('ok', $msg, ['from' => $from, 'to' => $m['version'], 'how' => $how]);
        return ['result' => 'updated', 'version' => $m['version'], 'from' => $from, 'changed' => count($plan['changed']), 'removed' => count($plan['removed']), 'health' => $health['state']];
    } catch (UpdateError $e) {
        if (!in_array($e->kind, ['health', 'busy'], true)) {
            update_log('error', $e->getMessage(), ['to' => $m['version'], 'how' => $how]);
        }
        throw $e;
    } finally {
        flock($lockFile, LOCK_UN);
        fclose($lockFile);
    }
}

function update_settings_set(array $patch): void
{
    unset($GLOBALS['etd_settings']);
    setting_set('update', array_merge(update_settings(), $patch));
}

/** Son yedeğe döner (bir önceki sürüm). */
function update_rollback(): array
{
    $lockFile = @fopen(update_data_dir() . '/guncelleme.lock', 'c');
    if (!$lockFile || !flock($lockFile, LOCK_EX | LOCK_NB)) {
        throw new UpdateError('busy', 'Şu anda başka bir güncelleme sürüyor.');
    }
    try {
        $b = update_backups()[0] ?? null;
        if (!$b) {
            throw new UpdateError('no_backup', 'Dönülecek yedek yok.');
        }
        $dir = ETD_WWW . '/app/.data/yedek/' . $b['id'];
        if (update_unwritable(['api.php', 'app/bootstrap.php'])) {
            throw new UpdateError('not_writable', 'Sunucu dosyaları değiştiremiyor.');
        }
        update_restore($dir);
        update_rmdir($dir);
        update_settings_set(['skip' => ETD_VERSION]);
        update_log('rollback', ETD_VERSION . ' → ' . $b['from'] . ' (elle geri dönüş)', ['from' => ETD_VERSION, 'to' => $b['from'], 'how' => 'manual']);
        return ['result' => 'rolledback', 'version' => $b['from']];
    } finally {
        flock($lockFile, LOCK_UN);
        fclose($lockFile);
    }
}

/** Elle yüklenen güncelleme paketini (.json ya da .json.gz) okur. */
function update_read_bundle(string $raw): array
{
    if (str_starts_with($raw, "\x1f\x8b")) {
        $raw = @gzdecode($raw, 80_000_000);
        if ($raw === false) {
            throw new UpdateError('bundle', 'Paket açılamadı.');
        }
    }
    $b = json_decode($raw, true);
    $m = update_validate_meta($b, false);
    $contents = [];
    foreach ($m['files'] as $p => $h) {
        if (!isset($b['content'][$p])) {
            continue;
        }
        $c = base64_decode((string) $b['content'][$p], true);
        if ($c === false || !hash_equals((string) $h, hash('sha256', $c))) {
            throw new UpdateError('bundle', 'Paketteki dosya bozuk: ' . $p);
        }
        $contents[$p] = $c;
    }
    return [$m, $contents];
}

/* ---------------- Otomatik denetim ---------------- */

function update_due(): bool
{
    $s = update_settings();
    if (empty($s['auto'])) {
        return false;
    }
    $st = (array) setting('update_state', []);
    return time() - (int) ($st['checked_at'] ?? 0) >= max(300, (int) $s['interval']);
}

/** İstek yanıtlandıktan sonra çalışır: yeni sürüm varsa kurar. */
function update_auto(): void
{
    @set_time_limit(300);
    try {
        $m = update_check();
    } catch (Throwable $e) {
        return;
    }
    $s = update_settings();
    if (!empty($s['auto']) && version_compare($m['version'], ETD_VERSION, '>') && $m['version'] !== $s['skip']) {
        try {
            update_apply($m, [], true, 'auto');
        } catch (Throwable $e) {
            error_log('[etd] otomatik güncelleme: ' . $e->getMessage());
        }
    }
}

function update_status(): array
{
    $s = update_settings();
    $st = update_state();
    $src = update_source();
    $repo = preg_match('~^https://raw\.githubusercontent\.com/([^/]+)/([^/]+)/~', $src, $mm) ? $mm[1] . '/' . $mm[2] : '';
    $latest = $st['latest'];
    return [
        'version' => ETD_VERSION, 'date' => ETD_RELEASE_DATE,
        'latest' => $latest, 'newer' => $latest && version_compare((string) $latest['version'], ETD_VERSION, '>'),
        'checkedAt' => (int) $st['checked_at'] * 1000, 'error' => (string) $st['error'],
        'auto' => (bool) $s['auto'], 'interval' => (int) $s['interval'], 'hasToken' => $s['token'] !== '', 'skip' => (string) $s['skip'],
        'repo' => $repo, 'repoUrl' => $repo !== '' ? 'https://github.com/' . $repo : '', 'source' => $src,
        'history' => array_map(fn ($h) => array_merge($h, ['at' => (int) $h['at'] * 1000]), (array) $st['history']),
        'backups' => update_backups(),
        'writable' => update_unwritable(['api.php', 'index.php', 'app/bootstrap.php', 'app/lib/update.php', 'assets/js/core.js', 'assets/css/app.css']) === [],
        'curl' => function_exists('curl_init'),
        'php' => PHP_VERSION,
    ];
}
