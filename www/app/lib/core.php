<?php
/* Temel yardımcılar: veritabanı, HTTP yanıtları, girdi temizleme, ayarlar, hız sınırı, denetim kaydı. */
defined('ETD_APP') || exit;

/* ---------------- Veritabanı ---------------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = etd_config()['db'];
        $pdo = db_connect($c['host'], $c['name'], $c['user'], $c['pass']);
    }
    return $pdo;
}

function db_connect(string $host, string $name, string $user, string $pass): PDO
{
    $dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec("SET time_zone = '+03:00'");
    return $pdo;
}

/** Tablo adı (önekli). */
function t(string $name): string
{
    return (etd_config()['db']['prefix'] ?? 'etd_') . $name;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q1(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function qall(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function qval(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

/** Artan sürüm numarası: istemcilerin yalnızca değişenleri çekmesi için. */
function next_rev(): int
{
    q('UPDATE ' . t('seq') . ' SET v = LAST_INSERT_ID(v + 1) WHERE id = 1');
    return (int) db()->lastInsertId();
}

function current_rev(): int
{
    return (int) qval('SELECT v FROM ' . t('seq') . ' WHERE id = 1');
}

function now_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

function now_sql(): string
{
    return date('Y-m-d H:i:s');
}

/* ---------------- Ayarlar ---------------- */

function setting(string $key, $default = null)
{
    if (!isset($GLOBALS['etd_settings'])) {
        $GLOBALS['etd_settings'] = [];
        foreach (qall('SELECT k, v FROM ' . t('settings')) as $r) {
            $GLOBALS['etd_settings'][$r['k']] = json_decode($r['v'], true);
        }
    }
    return array_key_exists($key, $GLOBALS['etd_settings']) ? $GLOBALS['etd_settings'][$key] : $default;
}

function setting_set(string $key, $value): void
{
    q('INSERT INTO ' . t('settings') . ' (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)',
        [$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    unset($GLOBALS['etd_settings']);
}

/* ---------------- HTTP ---------------- */

final class ApiError extends Exception
{
    public string $errCode;
    public int $http;

    public function __construct(string $errCode, string $message, int $http = 400)
    {
        parent::__construct($message);
        $this->errCode = $errCode;
        $this->http = $http;
    }
}

function fail(string $code, string $message, int $http = 400): never
{
    throw new ApiError($code, $message, $http);
}

function send_json(array $data, int $code = 200): void
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}

/** Yanıttan sonra çalışacak işler (bildirim gönderimi gibi). */
function defer(callable $fn): void
{
    $GLOBALS['etd_deferred'][] = $fn;
}

function run_deferred(): void
{
    $jobs = $GLOBALS['etd_deferred'] ?? [];
    $GLOBALS['etd_deferred'] = [];
    if (!$jobs) {
        return;
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        @ob_end_flush();
        @flush();
    }
    ignore_user_abort(true);
    @set_time_limit(60);
    foreach ($jobs as $job) {
        try {
            $job();
        } catch (Throwable $e) {
            error_log('[etd] deferred: ' . $e->getMessage());
        }
    }
}

function body(): array
{
    static $b = null;
    if ($b === null) {
        $raw = file_get_contents('php://input') ?: '';
        if (strlen($raw) > 4_000_000) {
            fail('too_large', 'İstek çok büyük.', 413);
        }
        $b = $raw === '' ? [] : json_decode($raw, true);
        if (!is_array($b)) {
            fail('bad_json', 'İstek okunamadı.');
        }
    }
    return $b;
}

/** Metin girdisi: kırpılır, uzunluk sınırlanır, kontrol karakterleri atılır. */
function str_in($v, int $max = 1000): string
{
    if (is_int($v) || is_float($v)) {
        $v = (string) $v;
    }
    if (!is_string($v)) {
        return '';
    }
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    $v = trim($v);
    if (mb_strlen($v) > $max) {
        $v = mb_substr($v, 0, $max);
    }
    return $v;
}

function arg(string $key, int $max = 1000, bool $required = false, ?string $label = null): string
{
    $b = body();
    $v = str_in($b[$key] ?? ($_GET[$key] ?? ''), $max);
    if ($required && $v === '') {
        fail('missing', ($label ?? $key) . ' alanı boş bırakılamaz.');
    }
    return $v;
}

function arg_int(string $key, int $default = 0): int
{
    $b = body();
    $v = $b[$key] ?? ($_GET[$key] ?? $default);
    return is_numeric($v) ? (int) $v : $default;
}

function arg_list(string $key, int $maxItems = 50, int $maxLen = 80): array
{
    $v = body()[$key] ?? [];
    if (!is_array($v)) {
        return [];
    }
    $out = [];
    foreach (array_slice(array_values($v), 0, $maxItems) as $x) {
        $s = str_in($x, $maxLen);
        if ($s !== '') {
            $out[] = $s;
        }
    }
    return array_values(array_unique($out));
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function base_url(): string
{
    $u = etd_installed() ? (string) setting('site_url', '') : '';
    if ($u !== '') {
        return rtrim($u, '/');
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https://' : 'http://') . $host;
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function user_agent(): string
{
    return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200);
}

function rand_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

function b64u(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function b64u_dec(string $s): string
{
    $s = strtr($s, '-_', '+/');
    $pad = strlen($s) % 4;
    if ($pad) {
        $s .= str_repeat('=', 4 - $pad);
    }
    return (string) base64_decode($s, true);
}

function valid_email(string $e): bool
{
    return (bool) filter_var($e, FILTER_VALIDATE_EMAIL) && mb_strlen($e) <= 190;
}

function clean_url(string $u): string
{
    $u = trim($u);
    if ($u === '') {
        return '';
    }
    if (!preg_match('~^https?://~i', $u)) {
        $u = 'https://' . $u;
    }
    $u = preg_replace('~^http://~i', 'https://', $u) ?? $u;
    if (!filter_var($u, FILTER_VALIDATE_URL)) {
        return '';
    }
    return mb_substr($u, 0, 255);
}

/* ---------------- Hız sınırı ---------------- */

function rate_limit(string $key, int $max, int $windowSec, string $message = 'Çok fazla deneme yaptınız. Lütfen biraz sonra tekrar deneyin.'): void
{
    $now = time();
    $k = mb_substr($key, 0, 120);
    $row = q1('SELECT n, reset_at FROM ' . t('ratelimit') . ' WHERE k = ?', [$k]);
    if (!$row || (int) $row['reset_at'] <= $now) {
        q('REPLACE INTO ' . t('ratelimit') . ' (k, n, reset_at) VALUES (?, 1, ?)', [$k, $now + $windowSec]);
        return;
    }
    if ((int) $row['n'] >= $max) {
        fail('rate_limited', $message, 429);
    }
    q('UPDATE ' . t('ratelimit') . ' SET n = n + 1 WHERE k = ?', [$k]);
}

/* ---------------- Denetim kaydı ---------------- */

function audit(string $action, string $detail = '', string $program = ''): void
{
    try {
        $u = current_user();
        q('INSERT INTO ' . t('audit') . ' (user_id, program_id, action, detail, created_at) VALUES (?, ?, ?, ?, ?)',
            [$u['id'] ?? null, $program, $action, mb_substr($detail, 0, 500), now_sql()]);
    } catch (Throwable $e) {
        error_log('[etd] audit: ' . $e->getMessage());
    }
}

/* ---------------- JSON veri temizleme ---------------- */

/** İstemciden gelen serbest JSON veriyi sınırlar: derinlik, anahtar sayısı, metin uzunluğu. */
function clean_data($v, int $depth = 0)
{
    if ($depth > 6) {
        return null;
    }
    if (is_array($v)) {
        $out = [];
        $i = 0;
        foreach ($v as $k => $x) {
            if (++$i > 300) {
                break;
            }
            $key = is_int($k) ? $k : mb_substr(preg_replace('/[^\p{L}\p{N}_\-]/u', '', (string) $k) ?? '', 0, 60);
            if ($key === '') {
                continue;
            }
            $out[$key] = clean_data($x, $depth + 1);
        }
        return $out;
    }
    if (is_string($v)) {
        return str_in($v, 20000);
    }
    if (is_bool($v) || is_int($v) || is_float($v) || $v === null) {
        return $v;
    }
    return null;
}
