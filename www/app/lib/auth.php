<?php
/* Oturum, CSRF koruması, kullanıcı ve program üyeliği yardımcıları. */
defined('ETD_APP') || exit;

const ETD_SESSION_COOKIE = 'etd_s';
const ETD_CSRF_COOKIE = 'etd_csrf';

function set_cookie(string $name, string $value, int $expires, bool $httpOnly = true): void
{
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => $httpOnly,
        'samesite' => 'Lax',
    ]);
}

/** CSRF: çerezdeki değer, isteğin X-CSRF başlığıyla aynı olmalı (çift gönderim). */
function csrf_token(): string
{
    $t = (string) ($_COOKIE[ETD_CSRF_COOKIE] ?? '');
    if (!preg_match('/^[a-f0-9]{48}$/', $t)) {
        $t = rand_token(24);
        set_cookie(ETD_CSRF_COOKIE, $t, time() + 86400 * 365, false);
        $_COOKIE[ETD_CSRF_COOKIE] = $t;
    }
    return $t;
}

function require_csrf(): void
{
    $c = (string) ($_COOKIE[ETD_CSRF_COOKIE] ?? '');
    $h = (string) ($_SERVER['HTTP_X_CSRF'] ?? '');
    if ($c === '' || !hash_equals($c, $h)) {
        fail('csrf', 'Oturum doğrulanamadı. Sayfayı yenileyip tekrar deneyin.', 403);
    }
}

function token_hash(string $token): string
{
    return hash('sha256', $token);
}

function create_token(int $userId, string $kind, int $ttlSec): string
{
    $tok = rand_token(32);
    q('INSERT INTO ' . t('tokens') . ' (hash, user_id, kind, created_at, expires_at, ua) VALUES (?, ?, ?, ?, ?, ?)', [
        token_hash($tok), $userId, $kind, now_sql(), date('Y-m-d H:i:s', time() + $ttlSec), user_agent(),
    ]);
    return $tok;
}

/** Tek kullanımlık jetonu doğrular ve siler; kullanıcı kimliğini döndürür. */
function consume_token(string $tok, string $kind): ?int
{
    if (!preg_match('/^[a-f0-9]{64}$/', $tok)) {
        return null;
    }
    $h = token_hash($tok);
    $row = q1('SELECT user_id, expires_at FROM ' . t('tokens') . ' WHERE hash = ? AND kind = ?', [$h, $kind]);
    if (!$row) {
        return null;
    }
    q('DELETE FROM ' . t('tokens') . ' WHERE hash = ?', [$h]);
    if (strtotime($row['expires_at']) < time()) {
        return null;
    }
    return (int) $row['user_id'];
}

function start_session(int $userId, bool $remember): void
{
    $ttl = $remember ? 86400 * 120 : 86400 * 2;
    $tok = create_token($userId, 'session', $ttl);
    set_cookie(ETD_SESSION_COOKIE, $tok, $remember ? time() + $ttl : 0);
    $_COOKIE[ETD_SESSION_COOKIE] = $tok;
    q('UPDATE ' . t('users') . ' SET last_login = ? WHERE id = ?', [now_sql(), $userId]);
    $GLOBALS['etd_user'] = null;
    // Eski oturumları temizle
    q('DELETE FROM ' . t('tokens') . ' WHERE expires_at < ?', [now_sql()]);
}

function end_session(): void
{
    $tok = (string) ($_COOKIE[ETD_SESSION_COOKIE] ?? '');
    if ($tok !== '') {
        q('DELETE FROM ' . t('tokens') . ' WHERE hash = ?', [token_hash($tok)]);
    }
    set_cookie(ETD_SESSION_COOKIE, '', time() - 3600);
    unset($_COOKIE[ETD_SESSION_COOKIE]);
    $GLOBALS['etd_user'] = false;
}

/** Oturum açmış etkin kullanıcı ya da null. */
function current_user(): ?array
{
    if (array_key_exists('etd_user', $GLOBALS) && $GLOBALS['etd_user'] !== null) {
        return $GLOBALS['etd_user'] ?: null;
    }
    $GLOBALS['etd_user'] = false;
    $tok = (string) ($_COOKIE[ETD_SESSION_COOKIE] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $tok)) {
        return null;
    }
    $row = q1('SELECT u.*, k.expires_at AS tok_exp FROM ' . t('tokens') . ' k JOIN ' . t('users') . ' u ON u.id = k.user_id
               WHERE k.hash = ? AND k.kind = \'session\'', [token_hash($tok)]);
    if (!$row || strtotime($row['tok_exp']) < time() || $row['status'] !== 'active') {
        return null;
    }
    // Kayan süre: 30 günden az kaldıysa uzat
    if (strtotime($row['tok_exp']) - time() < 86400 * 30 && strtotime($row['tok_exp']) - time() > 86400 * 3) {
        q('UPDATE ' . t('tokens') . ' SET expires_at = ? WHERE hash = ?', [date('Y-m-d H:i:s', time() + 86400 * 120), token_hash($tok)]);
        set_cookie(ETD_SESSION_COOKIE, $tok, time() + 86400 * 120);
    }
    unset($row['tok_exp']);
    $row['id'] = (int) $row['id'];
    $row['is_super'] = (int) $row['is_super'];
    $GLOBALS['etd_user'] = $row;
    return $row;
}

function require_user(): array
{
    $u = current_user();
    if (!$u) {
        fail('auth', 'Oturumunuz kapanmış. Lütfen yeniden giriş yapın.', 401);
    }
    return $u;
}

function public_user(array $u): array
{
    return [
        'id' => (int) $u['id'],
        'name' => $u['name'],
        'email' => $u['email'],
        'school' => $u['school'],
        'isSuper' => (bool) $u['is_super'],
        'notifyEmail' => (bool) $u['notify_email'],
        'emailVerified' => (bool) $u['email_verified'],
    ];
}

/* ---------------- Programlar ve üyelik ---------------- */

function program_row(string $id): ?array
{
    static $cache = [];
    if (!array_key_exists($id, $cache)) {
        $r = q1('SELECT * FROM ' . t('programs') . ' WHERE id = ?', [$id]);
        if ($r) {
            $r['config'] = json_decode($r['config'], true) ?: [];
            $r['active'] = (int) $r['active'];
        }
        $cache[$id] = $r;
    }
    return $cache[$id];
}

function program_cfg(string $id): array
{
    return program_row($id)['config'] ?? [];
}

function membership(int $userId, string $program): ?array
{
    $m = q1('SELECT * FROM ' . t('members') . ' WHERE user_id = ? AND program_id = ?', [$userId, $program]);
    if ($m) {
        $m['profile'] = json_decode($m['profile'], true) ?: [];
        $m['removed'] = (int) $m['removed'];
    }
    return $m;
}

/** Programın etkin bir üyesi olmalı. Süper yönetici her programa yönetici olarak erişir. */
function require_member(string $program): array
{
    $u = require_user();
    $p = program_row($program);
    if (!$p) {
        fail('program', 'Program bulunamadı.', 404);
    }
    $m = membership($u['id'], $program);
    if ($m && $m['removed'] && $u['is_super']) {
        q('UPDATE ' . t('members') . ' SET removed = 0, role = \'admin\', rev = ? WHERE user_id = ? AND program_id = ?', [next_rev(), $u['id'], $program]);
        $m = membership($u['id'], $program);
    }
    if ($m && $m['removed']) {
        $m = null;
    }
    if (!$m && $u['is_super']) {
        q('INSERT INTO ' . t('members') . ' (user_id, program_id, role, mentor, profile, joined_at, rev) VALUES (?, ?, \'admin\', \'none\', \'{}\', ?, ?)',
            [$u['id'], $program, now_sql(), next_rev()]);
        $m = membership($u['id'], $program);
    }
    if (!$m) {
        fail('not_member', 'Bu programa üye değilsiniz.', 403);
    }
    if (!$p['active'] && $m['role'] !== 'admin' && !$u['is_super']) {
        fail('program_closed', 'Bu program şu an kapalı.', 403);
    }
    $m['is_admin'] = $m['role'] === 'admin' || $u['is_super'];
    $m['is_mentor'] = $m['mentor'] === 'approved';
    return $m;
}

function require_admin(string $program): array
{
    $m = require_member($program);
    if (!$m['is_admin']) {
        fail('forbidden', 'Bu işlem için yönetici yetkisi gerekir.', 403);
    }
    return $m;
}

function require_super(): array
{
    $u = require_user();
    if (!$u['is_super']) {
        fail('forbidden', 'Bu işlem için site yöneticisi yetkisi gerekir.', 403);
    }
    return $u;
}

function bump_member(int $userId, string $program): void
{
    q('UPDATE ' . t('members') . ' SET rev = ? WHERE user_id = ? AND program_id = ?', [next_rev(), $userId, $program]);
}

/** Kullanıcının tüm üyeliklerinin sürümünü artırır (ad/okul değişince istemciler güncellensin). */
function bump_user_everywhere(int $userId): void
{
    q('UPDATE ' . t('members') . ' SET rev = ? WHERE user_id = ?', [next_rev(), $userId]);
}

function program_admin_ids(string $program): array
{
    $ids = array_map('intval', array_column(qall(
        'SELECT m.user_id FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id
         WHERE m.program_id = ? AND m.role = \'admin\' AND m.removed = 0 AND u.status = \'active\'', [$program]), 'user_id'));
    $supers = array_map('intval', array_column(qall('SELECT id FROM ' . t('users') . ' WHERE is_super = 1 AND status = \'active\''), 'id'));
    return array_values(array_unique(array_merge($ids, $supers)));
}
