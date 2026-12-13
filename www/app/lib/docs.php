<?php
/*
 * Modül sistemi ve doküman deposu.
 *
 * Her modül app/modules/ klasöründe bir dosyadır ve şunu döndürür:
 *   ['collections' => [ad => kural], 'actions' => [rota => işlev]]
 * Yeni bir bölüm eklemek için bu klasöre dosya koymak yeterlidir; tablo oluşturmak gerekmez.
 *
 * Koleksiyon kuralı anahtarları:
 *   create/edit/delete : 'member' | 'admin' | 'owner' | 'owner_or_admin' | 'self' | 'none' | callable(ctx, eski, yeni): bool
 *   private            : true ise yalnızca sahibi okur
 *   fields             : [alan => [tür, uzunluk, zorunlu]]  tür: str|text|bool|int|date|url|list|json|enum
 *   defaults           : oluşturulurken eklenecek sunucu alanları
 *   after              : callable(ctx, işlem, doküman) — bildirim gibi yan işler
 */
defined('ETD_APP') || exit;

function etd_modules(): array
{
    static $mods = null;
    if ($mods === null) {
        $mods = ['collections' => [], 'actions' => []];
        $files = glob(dirname(__DIR__) . '/modules/*.php') ?: [];
        sort($files);
        foreach ($files as $f) {
            $m = require $f;
            if (!is_array($m)) {
                continue;
            }
            $mods['collections'] += $m['collections'] ?? [];
            $mods['actions'] += $m['actions'] ?? [];
        }
    }
    return $mods;
}

function coll_rule(string $coll): array
{
    $r = etd_modules()['collections'][$coll] ?? null;
    if ($r === null) {
        fail('unknown_collection', 'Bilinmeyen veri türü: ' . $coll, 404);
    }
    return $r;
}

function private_colls(): array
{
    $out = [];
    foreach (etd_modules()['collections'] as $name => $r) {
        if (!empty($r['private'])) {
            $out[] = $name;
        }
    }
    return $out;
}

function new_id(): string
{
    return base_convert((string) now_ms(), 10, 36) . substr(bin2hex(random_bytes(5)), 0, 7);
}

function valid_id(string $id): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_\-]{1,40}$/', $id);
}

function doc_get(string $p, string $coll, string $id): ?array
{
    $r = q1('SELECT * FROM ' . t('docs') . ' WHERE program_id = ? AND coll = ? AND id = ? AND deleted = 0', [$p, $coll, $id]);
    if ($r) {
        $r['data'] = json_decode($r['data'], true) ?: [];
        $r['owner_id'] = $r['owner_id'] === null ? null : (int) $r['owner_id'];
    }
    return $r;
}

/** Dokümanı yazar (ekleme ya da değiştirme) ve istemciye dönecek biçimi verir. */
function doc_write(string $p, string $coll, string $id, ?int $owner, array $data): array
{
    $now = now_ms();
    $rev = next_rev();
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (strlen($json) > 200000) {
        fail('too_large', 'İçerik çok uzun.');
    }
    q('INSERT INTO ' . t('docs') . ' (program_id, coll, id, owner_id, data, deleted, created_at, updated_at, rev)
       VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)
       ON DUPLICATE KEY UPDATE data = VALUES(data), deleted = 0, updated_at = VALUES(updated_at), rev = VALUES(rev)',
        [$p, $coll, $id, $owner, $json, $now, $now, $rev]);
    return doc_out(q1('SELECT * FROM ' . t('docs') . ' WHERE program_id = ? AND coll = ? AND id = ?', [$p, $coll, $id]));
}

function doc_delete(string $p, string $coll, string $id): void
{
    q('UPDATE ' . t('docs') . ' SET deleted = 1, data = \'{}\', rev = ?, updated_at = ? WHERE program_id = ? AND coll = ? AND id = ?',
        [next_rev(), now_ms(), $p, $coll, $id]);
}

function doc_out(array $r): array
{
    $data = is_array($r['data']) ? $r['data'] : (json_decode($r['data'], true) ?: []);
    return [
        'coll' => $r['coll'],
        'id' => $r['id'],
        'deleted' => (bool) $r['deleted'],
        'rev' => (int) $r['rev'],
        'data' => $r['deleted'] ? null : array_merge($data, [
            'author' => $r['owner_id'] === null ? 0 : (int) $r['owner_id'],
            'createdAt' => (int) $r['created_at'],
            'updatedAt' => (int) $r['updated_at'],
        ]),
    ];
}

function rule_allows($rule, array $ctx, ?array $existing, array $data = []): bool
{
    if (is_callable($rule)) {
        return (bool) $rule($ctx, $existing, $data);
    }
    $isOwner = $existing && $existing['owner_id'] === $ctx['user']['id'];
    switch ($rule) {
        case 'member':
            return true;
        case 'admin':
            return $ctx['member']['is_admin'];
        case 'owner':
        case 'self':
            return $existing === null || $isOwner;
        case 'owner_or_admin':
            return $isOwner || $ctx['member']['is_admin'];
        default:
            return false;
    }
}

/** Alan listesine göre gelen veriyi süzer ve türlerine çevirir. */
function apply_fields(array $rule, array $in, ?array $base = null): array
{
    if (empty($rule['fields'])) {
        $clean = clean_data($in);
        return array_merge($base ?? [], is_array($clean) ? $clean : []);
    }
    $out = $base ?? [];
    foreach ($rule['fields'] as $name => $spec) {
        if (!array_key_exists($name, $in)) {
            continue;
        }
        $type = $spec[0];
        $len = $spec[1] ?? 1000;
        $v = $in[$name];
        switch ($type) {
            case 'str':
            case 'text':
                $v = str_in($v, (int) $len);
                break;
            case 'bool':
                $v = (bool) $v;
                break;
            case 'int':
                $v = is_numeric($v) ? (int) $v : 0;
                break;
            case 'date':
                $v = is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
                break;
            case 'url':
                $v = clean_url(str_in($v, 300));
                break;
            case 'list':
                $v = is_array($v) ? array_values(array_filter(array_map(fn ($x) => str_in($x, 80), array_slice($v, 0, (int) $len)), fn ($x) => $x !== '')) : [];
                break;
            case 'enum':
                $v = in_array($v, $spec[1], true) ? $v : ($spec[1][0] ?? '');
                break;
            case 'json':
                $v = clean_data($v);
                break;
            default:
                $v = null;
        }
        $out[$name] = $v;
    }
    foreach ($rule['fields'] as $name => $spec) {
        if (!empty($spec[2]) && (!isset($out[$name]) || $out[$name] === '' || $out[$name] === [])) {
            fail('missing', 'Lütfen zorunlu alanları doldurun.');
        }
    }
    return $out;
}

function doc_ctx(string $p): array
{
    return ['p' => $p, 'user' => require_user(), 'member' => require_member($p)];
}

/* ---------------- Uçlar ---------------- */

function api_sync(): array
{
    $p = arg('p', 32, true);
    $ctx = doc_ctx($p);
    $uid = $ctx['user']['id'];
    $since = max(0, arg_int('since'));
    $max = current_rev();
    $limit = 3000;

    $priv = private_colls();
    $params = [$p, $since];
    $privSql = '';
    if ($priv) {
        $privSql = ' AND (coll NOT IN (' . implode(',', array_fill(0, count($priv), '?')) . ') OR owner_id = ?)';
        $params = array_merge($params, $priv, [$uid]);
    }
    $delSql = $since === 0 ? ' AND deleted = 0' : '';
    $rows = qall('SELECT * FROM ' . t('docs') . ' WHERE program_id = ? AND rev > ?' . $privSql . $delSql . ' ORDER BY rev LIMIT ' . $limit, $params);
    $more = count($rows) === $limit;
    $upto = $more ? (int) end($rows)['rev'] : $max;

    $members = [];
    foreach (qall('SELECT m.user_id, m.role, m.mentor, m.profile, m.rev, m.removed, u.name, u.school, u.status, u.is_super
                   FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id
                   WHERE m.program_id = ? AND m.rev > ?', [$p, $since]) as $m) {
        $active = $m['status'] === 'active' && !(int) $m['removed'];
        if (!$active && $since === 0) {
            continue;
        }
        $members[] = [
            'id' => (int) $m['user_id'],
            'removed' => !$active,
            'name' => $active ? $m['name'] : '',
            'school' => $active ? $m['school'] : '',
            'role' => ($m['role'] === 'admin' || $m['is_super']) ? 'admin' : 'member',
            'mentor' => $m['mentor'],
            'profile' => $active ? (json_decode($m['profile'], true) ?: new stdClass()) : new stdClass(),
        ];
    }

    $prog = program_row($p);
    return [
        'rev' => $upto,
        'more' => $more,
        'docs' => array_map('doc_out', $rows),
        'members' => $members,
        'program' => ($since === 0 || (int) $prog['rev'] > $since) ? [
            'id' => $prog['id'], 'name' => $prog['name'], 'active' => (bool) $prog['active'], 'config' => $prog['config'] ?: new stdClass(),
        ] : null,
        'me' => ['role' => $ctx['member']['is_admin'] ? 'admin' : 'member', 'mentor' => $ctx['member']['mentor']],
        'unread' => (int) qval('SELECT COUNT(*) FROM ' . t('notifications') . ' WHERE user_id = ? AND read_at IS NULL', [$uid]),
        'time' => now_ms(),
        'v' => ETD_VERSION,
    ];
}

function api_doc_save(bool $patch = false): array
{
    $p = arg('p', 32, true);
    $coll = arg('coll', 40, true);
    $id = arg('id', 40);
    $data = body()['data'] ?? [];
    if (!is_array($data)) {
        fail('bad_data', 'Geçersiz içerik.');
    }
    $ctx = doc_ctx($p);
    $rule = coll_rule($coll);
    if ($id !== '' && !valid_id($id)) {
        fail('bad_id', 'Geçersiz kayıt kimliği.');
    }
    $existing = $id !== '' ? doc_get($p, $coll, $id) : null;

    if ($existing) {
        if (!rule_allows($rule['edit'] ?? 'owner_or_admin', $ctx, $existing, $data)) {
            fail('forbidden', 'Bu kaydı değiştirme yetkiniz yok.', 403);
        }
        $base = $existing['data'];
        $clean = apply_fields($rule, $data, $patch ? $base : array_intersect_key($base, $rule['defaults'] ?? []));
        // Sunucunun yönettiği alanlar korunur
        foreach (array_keys($rule['defaults'] ?? []) as $k) {
            $clean[$k] = $base[$k] ?? $rule['defaults'][$k];
        }
        $doc = doc_write($p, $coll, $id, $existing['owner_id'], $clean);
        $op = 'update';
    } else {
        if (($rule['create'] ?? 'member') === 'self') {
            $id = (string) $ctx['user']['id'];
            $existing = doc_get($p, $coll, $id);
            if ($existing) {
                return api_doc_save_existing($ctx, $rule, $p, $coll, $id, $existing, $data, $patch);
            }
        }
        if (!rule_allows($rule['create'] ?? 'member', $ctx, null, $data)) {
            fail('forbidden', 'Bu alana içerik ekleme yetkiniz yok.', 403);
        }
        $clean = apply_fields($rule, $data);
        foreach ($rule['defaults'] ?? [] as $k => $v) {
            $clean[$k] = $v;
        }
        $id = $id !== '' ? $id : new_id();
        $doc = doc_write($p, $coll, $id, $ctx['user']['id'], $clean);
        $op = 'create';
    }
    if (isset($rule['after'])) {
        $rule['after']($ctx, $op, $doc);
    }
    return ['doc' => $doc];
}

function api_doc_save_existing(array $ctx, array $rule, string $p, string $coll, string $id, array $existing, array $data, bool $patch): array
{
    $clean = apply_fields($rule, $data, $patch ? $existing['data'] : []);
    $doc = doc_write($p, $coll, $id, $existing['owner_id'], $clean);
    return ['doc' => $doc];
}

function api_doc_delete(): array
{
    $p = arg('p', 32, true);
    $coll = arg('coll', 40, true);
    $id = arg('id', 40, true);
    $ctx = doc_ctx($p);
    $rule = coll_rule($coll);
    $existing = doc_get($p, $coll, $id);
    if (!$existing) {
        return ['ok' => true];
    }
    if (!rule_allows($rule['delete'] ?? 'owner_or_admin', $ctx, $existing)) {
        fail('forbidden', 'Bu kaydı silme yetkiniz yok.', 403);
    }
    doc_delete($p, $coll, $id);
    if (isset($rule['after'])) {
        $rule['after']($ctx, 'delete', ['coll' => $coll, 'id' => $id, 'data' => $existing['data']]);
    }
    audit('doc.delete', "$coll/$id", $p);
    return ['ok' => true, 'rev' => current_rev()];
}
