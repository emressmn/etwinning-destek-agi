<?php
/* Yönetim: üyeler ve onaylar, program ayarları, site ayarları, programlar, istatistik, yedek. */
defined('ETD_APP') || exit;

function member_admin_row(array $r): array
{
    return [
        'id' => (int) $r['id'], 'name' => $r['name'], 'email' => $r['email'], 'school' => $r['school'], 'status' => $r['status'],
        'isSuper' => (bool) $r['is_super'], 'emailVerified' => (bool) $r['email_verified'],
        'role' => ($r['role'] === 'admin' || $r['is_super']) ? 'admin' : 'member', 'mentor' => $r['mentor'],
        'profile' => json_decode($r['profile'], true) ?: new stdClass(),
        'lastLogin' => $r['last_login'] ? strtotime($r['last_login']) * 1000 : 0,
        'createdAt' => strtotime($r['created_at']) * 1000,
    ];
}

/** assets/brand klasöründeki logolar (ad-logo.png ve ad-logo-dark.png çifti). */
function available_logos(): array
{
    $out = [];
    foreach (glob(ETD_WWW . '/assets/brand/*-logo.png') ?: [] as $f) {
        $id = substr(basename($f), 0, -9);
        if (preg_match('/^[a-z0-9\-]{1,40}$/', $id) && is_file(ETD_WWW . '/assets/brand/' . $id . '-logo-dark.png')) {
            $out[] = $id;
        }
    }
    return $out;
}

function clean_color(string $c, string $fallback): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : $fallback;
}

/** Program ayarlarından yöneticinin değiştirebileceği alanları süzer. */
function clean_program_config(array $in, array $cur): array
{
    $out = $cur;
    if (isset($in['short'])) {
        $out['short'] = str_in($in['short'], 40);
    }
    if (isset($in['tagline'])) {
        $out['tagline'] = str_in($in['tagline'], 200);
    }
    if (isset($in['welcome'])) {
        $out['welcome'] = str_in($in['welcome'], 1000);
    }
    if (isset($in['logo'])) {
        $logo = (string) $in['logo'];
        $out['logo'] = in_array($logo, available_logos(), true) ? $logo : '';
    }
    if (isset($in['logoTitle'])) {
        $out['logoTitle'] = str_in($in['logoTitle'], 60);
    }
    if (isset($in['logoNote'])) {
        $out['logoNote'] = str_in($in['logoNote'], 400);
    }
    if (isset($in['colors']) && is_array($in['colors'])) {
        $out['colors'] = [
            'brand' => clean_color((string) ($in['colors']['brand'] ?? ''), $cur['colors']['brand'] ?? '#2c286c'),
            'accent' => clean_color((string) ($in['colors']['accent'] ?? ''), $cur['colors']['accent'] ?? '#f3ce4c'),
        ];
    }
    $levelIds = array_column($cur['levels'] ?? [], 'id');
    if (isset($in['activeLevels']) && is_array($in['activeLevels'])) {
        $al = array_values(array_intersect($levelIds, array_map('strval', $in['activeLevels'])));
        if (!$al) {
            fail('levels', 'En az bir kademe açık kalmalı.');
        }
        $out['activeLevels'] = $al;
    }
    if (isset($in['topics']) && is_array($in['topics'])) {
        $topics = [];
        foreach (array_slice($in['topics'], 0, 30) as $tp) {
            $name = str_in($tp['name'] ?? '', 80);
            $id = preg_replace('/[^a-z0-9_\-]/', '', strtolower(str_in($tp['id'] ?? '', 40))) ?: substr(md5($name), 0, 8);
            if ($name !== '') {
                $topics[] = ['id' => $id, 'name' => $name];
            }
        }
        if (!$topics) {
            fail('topics', 'En az bir talep konusu olmalı.');
        }
        $out['topics'] = $topics;
    }
    foreach (['areas' => 40, 'products' => 20] as $k => $max) {
        if (isset($in[$k]) && is_array($in[$k])) {
            $out[$k] = array_values(array_filter(array_map(fn ($x) => str_in($x, 80), array_slice($in[$k], 0, $max)), fn ($x) => $x !== ''));
        }
    }
    if (isset($in['modules']) && is_array($in['modules'])) {
        $hidden = $cur['modules']['hidden'] ?? [];
        $out['modules'] = [
            'disabled' => array_values(array_diff(array_map(fn ($x) => str_in($x, 40), (array) ($in['modules']['disabled'] ?? [])), [''])),
            'order' => array_values(array_map(fn ($x) => str_in($x, 40), array_slice((array) ($in['modules']['order'] ?? []), 0, 60))),
            'hidden' => $hidden,
        ];
    }
    if (isset($in['sections']) && is_array($in['sections'])) {
        $secs = [];
        foreach (array_slice($in['sections'], 0, 20) as $s) {
            $title = str_in($s['title'] ?? '', 80);
            $id = preg_replace('/[^A-Za-z0-9_\-]/', '', str_in($s['id'] ?? '', 40)) ?: new_id();
            if ($title !== '') {
                $secs[] = ['id' => $id, 'title' => $title, 'desc' => str_in($s['desc'] ?? '', 400), 'posting' => ($s['posting'] ?? '') === 'all' ? 'all' : 'admin'];
            }
        }
        $out['sections'] = $secs;
    }
    if (isset($in['rehber']) && is_array($in['rehber'])) {
        $pairs = function ($arr, int $max, int $len): array {
            $o = [];
            foreach (array_slice(is_array($arr) ? $arr : [], 0, $max) as $x) {
                $a = str_in($x[0] ?? '', 160);
                $b = str_in($x[1] ?? '', $len);
                if ($a !== '') {
                    $o[] = [$a, $b];
                }
            }
            return $o;
        };
        $links = [];
        foreach (array_slice((array) ($in['rehber']['links'] ?? []), 0, 12) as $l) {
            $u = clean_url(str_in($l['url'] ?? '', 255));
            $tl = str_in($l['title'] ?? '', 120);
            if ($u !== '' && $tl !== '') {
                $links[] = ['title' => $tl, 'url' => $u];
            }
        }
        $out['rehber'] = ['steps' => $pairs($in['rehber']['steps'] ?? [], 20, 600), 'faq' => $pairs($in['rehber']['faq'] ?? [], 20, 1200), 'links' => $links];
    }
    return $out;
}

function program_presets(): array
{
    $out = [];
    foreach (glob(dirname(__DIR__) . '/presets/*.php') ?: [] as $f) {
        $p = require $f;
        $out[basename($f, '.php')] = $p;
    }
    return $out;
}

/** Şablondan yeni program oluşturur ve başlangıç içeriğini ekler. */
function create_program_from_preset(string $id, string $name, string $template, bool $active, ?int $ownerId): void
{
    $presets = program_presets();
    $preset = $presets[$template] ?? $presets['etwinning'];
    $cfg = $preset['config'];
    $cfg['short'] = $cfg['short'] ?? $name;
    q('INSERT INTO ' . t('programs') . ' (id, name, active, sort, config, rev, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [
        $id, $name, $active ? 1 : 0, (int) qval('SELECT COALESCE(MAX(sort), 0) + 10 FROM ' . t('programs')),
        json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), next_rev(), now_sql(),
    ]);
    foreach ($preset['docs'] ?? [] as $d) {
        doc_write($id, $d['coll'], $d['id'] ?? new_id(), $ownerId, $d['data']);
    }
}

return [
    'admin/members' => function (): array {
        $p = arg('p', 32, true);
        require_admin($p);
        $rows = qall('SELECT u.id, u.name, u.email, u.school, u.status, u.is_super, u.email_verified, u.last_login, u.created_at,
                             m.role, m.mentor, m.profile
                      FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id
                      WHERE m.program_id = ? AND m.removed = 0 AND u.email NOT LIKE \'silindi-%@invalid\'
                      ORDER BY (u.status = \'pending\') DESC, (m.mentor = \'pending\') DESC, u.name', [$p]);
        return ['members' => array_map('member_admin_row', $rows)];
    },

    'admin/member' => function (): array {
        $p = arg('p', 32, true);
        $admin = require_admin($p);
        $me = current_user();
        $uid = arg_int('user');
        $op = arg('op', 30, true);
        $u = q1('SELECT * FROM ' . t('users') . ' WHERE id = ?', [$uid]);
        $m = membership($uid, $p);
        if (!$u || !$m || $m['removed']) {
            fail('not_found', 'Kullanıcı bu programda bulunamadı.', 404);
        }
        if ($uid === $me['id'] && in_array($op, ['disable', 'remove_admin', 'remove', 'reject_user'], true)) {
            fail('self', 'Bu işlemi kendi hesabınıza uygulayamazsınız.');
        }
        if ($u['is_super'] && !$me['is_super'] && in_array($op, ['disable', 'remove_admin', 'remove'], true)) {
            fail('forbidden', 'Site yöneticisinin yetkileri değiştirilemez.', 403);
        }
        $result = ['ok' => true];
        $link = '#/' . $p . '/pano';
        switch ($op) {
            case 'approve_user':
                q('UPDATE ' . t('users') . ' SET status = \'active\' WHERE id = ?', [$uid]);
                bump_user_everywhere($uid);
                queue_mail($u['email'], 'Hesabınız onaylandı', mail_template('Hesabınız onaylandı',
                    '<p>Merhaba ' . htmlspecialchars($u['name'], ENT_QUOTES) . ',</p><p>Kaydınız onaylandı. Artık giriş yapabilirsiniz.</p>', 'Giriş yap', base_url() . '/#/giris'));
                break;
            case 'reject_user':
                if ($u['status'] !== 'pending') {
                    fail('state', 'Yalnızca onay bekleyen kayıtlar reddedilebilir.');
                }
                q('DELETE FROM ' . t('members') . ' WHERE user_id = ?', [$uid]);
                q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ?', [$uid]);
                q('DELETE FROM ' . t('users') . ' WHERE id = ?', [$uid]);
                break;
            case 'disable':
                q('UPDATE ' . t('users') . ' SET status = \'disabled\' WHERE id = ?', [$uid]);
                q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ? AND kind = \'session\'', [$uid]);
                bump_user_everywhere($uid);
                break;
            case 'enable':
                q('UPDATE ' . t('users') . ' SET status = \'active\' WHERE id = ?', [$uid]);
                bump_user_everywhere($uid);
                break;
            case 'make_admin':
                q('UPDATE ' . t('members') . ' SET role = \'admin\' WHERE user_id = ? AND program_id = ?', [$uid, $p]);
                bump_member($uid, $p);
                notify([$uid], $p, 'role', 'Size yönetici yetkisi verildi', '', '#/' . $p . '/yonetim');
                break;
            case 'remove_admin':
                q('UPDATE ' . t('members') . ' SET role = \'member\' WHERE user_id = ? AND program_id = ?', [$uid, $p]);
                bump_member($uid, $p);
                break;
            case 'approve_mentor':
                q('UPDATE ' . t('members') . ' SET mentor = \'approved\' WHERE user_id = ? AND program_id = ?', [$uid, $p]);
                bump_member($uid, $p);
                notify([$uid], $p, 'mentor', 'Mentorluk başvurunuz onaylandı', 'Artık açık talepleri üstlenebilirsiniz.', '#/' . $p . '/talepler', true);
                break;
            case 'reject_mentor':
            case 'remove_mentor':
                q('UPDATE ' . t('members') . ' SET mentor = \'none\' WHERE user_id = ? AND program_id = ?', [$uid, $p]);
                bump_member($uid, $p);
                if ($op === 'reject_mentor') {
                    notify([$uid], $p, 'mentor', 'Mentorluk başvurunuz şimdilik onaylanmadı', 'Ayrıntı için yöneticinizle görüşebilirsiniz.', $link);
                }
                break;
            case 'remove':
                q('UPDATE ' . t('members') . ' SET removed = 1, role = \'member\', mentor = \'none\' WHERE user_id = ? AND program_id = ?', [$uid, $p]);
                bump_member($uid, $p);
                break;
            case 'reset_link':
                q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ? AND kind = \'reset\'', [$uid]);
                $tok = create_token($uid, 'reset', 86400);
                $result['link'] = base_url() . '/#/sifre-yenile/' . $tok;
                break;
            case 'make_super':
            case 'remove_super':
                if (!$me['is_super']) {
                    fail('forbidden', 'Bu işlemi yalnızca site yöneticisi yapabilir.', 403);
                }
                if ($op === 'remove_super' && (int) qval('SELECT COUNT(*) FROM ' . t('users') . ' WHERE is_super = 1') <= 1) {
                    fail('last_admin', 'Sitede en az bir site yöneticisi kalmalı.');
                }
                q('UPDATE ' . t('users') . ' SET is_super = ? WHERE id = ?', [$op === 'make_super' ? 1 : 0, $uid]);
                bump_user_everywhere($uid);
                break;
            default:
                fail('op', 'Bilinmeyen işlem.');
        }
        audit('member.' . $op, (string) $uid, $p);
        return $result;
    },

    'admin/program' => function (): array {
        $p = arg('p', 32, true);
        require_admin($p);
        $in = body()['config'] ?? [];
        if (!is_array($in)) {
            fail('bad', 'Geçersiz ayar.');
        }
        $prog = program_row($p);
        $cfg = clean_program_config($in, $prog['config']);
        $name = isset(body()['name']) ? arg('name', 120, true, 'Program adı') : $prog['name'];
        q('UPDATE ' . t('programs') . ' SET name = ?, config = ?, rev = ?, updated_at = ? WHERE id = ?',
            [$name, json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), next_rev(), now_sql(), $p]);
        audit('program.config', implode(',', array_keys($in)), $p);
        return ['program' => ['id' => $p, 'name' => $name, 'active' => (bool) $prog['active'], 'config' => $cfg]];
    },

    'admin/stats' => function (): array {
        $p = arg('p', 32, true);
        require_admin($p);
        $req = [];
        foreach (qall('SELECT data FROM ' . t('docs') . ' WHERE program_id = ? AND coll = \'requests\' AND deleted = 0', [$p]) as $r) {
            $s = json_decode($r['data'], true)['status'] ?? 'acik';
            $req[$s] = ($req[$s] ?? 0) + 1;
        }
        return [
            'members' => (int) qval('SELECT COUNT(*) FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id WHERE m.program_id = ? AND m.removed = 0 AND u.status = \'active\'', [$p]),
            'pending' => (int) qval('SELECT COUNT(*) FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id WHERE m.program_id = ? AND u.status = \'pending\'', [$p]),
            'mentors' => (int) qval('SELECT COUNT(*) FROM ' . t('members') . ' WHERE program_id = ? AND removed = 0 AND mentor = \'approved\'', [$p]),
            'requests' => $req,
            'partners' => (int) qval('SELECT COUNT(*) FROM ' . t('partners')),
            'pushDevices' => (int) qval('SELECT COUNT(*) FROM ' . t('push_subs')),
            'mailQueue' => (int) qval('SELECT COUNT(*) FROM ' . t('mail_queue') . ' WHERE tries >= 1'),
        ];
    },

    'admin/settings' => function (): array {
        require_super();
        $mail = mail_settings();
        if (!empty(body()['save'])) {
            $b = body();
            setting_set('site_name', arg('site_name', 120, true, 'Site adı'));
            $url = clean_url(arg('site_url', 255));
            setting_set('site_url', $url !== '' ? rtrim($url, '/') : base_url());
            setting_set('registration', ($b['registration'] ?? '') === 'open' ? 'open' : 'approval');
            setting_set('email_verify', !empty($b['email_verify']));
            setting_set('privacy_text', str_in($b['privacy_text'] ?? '', 30000));
            $contact = mb_strtolower(str_in($b['contact_email'] ?? '', 190));
            setting_set('contact_email', valid_email($contact) ? $contact : '');
            if (array_key_exists('credit', $b)) {
                setting_set('credit', str_in($b['credit'] ?? '', 120));
            }
            $mi = is_array($b['mail'] ?? null) ? $b['mail'] : [];
            $from = mb_strtolower(str_in($mi['from'] ?? '', 190));
            $newMail = [
                'driver' => ($mi['driver'] ?? '') === 'smtp' ? 'smtp' : 'mail',
                'from' => valid_email($from) ? $from : $mail['from'],
                'from_name' => str_in($mi['from_name'] ?? '', 120) ?: $mail['from_name'],
                'host' => str_in($mi['host'] ?? '', 190),
                'port' => max(1, min(65535, (int) ($mi['port'] ?? 587))),
                'secure' => in_array($mi['secure'] ?? '', ['tls', 'ssl', 'none'], true) ? $mi['secure'] : 'tls',
                'user' => str_in($mi['user'] ?? '', 190),
                // Gmail uygulama şifresi boşluklu gösterilir (abcd efgh ...); boşluklar atılır
                'pass' => ($mi['pass'] ?? '') !== '' ? (str_contains((string) ($mi['host'] ?? ''), 'gmail') ? str_replace(' ', '', (string) $mi['pass']) : (string) $mi['pass']) : $mail['pass'],
            ];
            setting_set('mail', $newMail);
            audit('site.settings');
            $mail = mail_settings();
        }
        return [
            'site_name' => setting('site_name', ''), 'site_url' => setting('site_url', base_url()),
            'registration' => setting('registration', 'approval'), 'email_verify' => (bool) setting('email_verify', false),
            'privacy_text' => setting('privacy_text', ''), 'contact_email' => setting('contact_email', ''), 'credit' => setting('credit', ''),
            'mail' => array_merge($mail, ['pass' => '', 'hasPass' => $mail['pass'] !== '']), 'mailProblem' => mail_problem(),
            'php' => PHP_VERSION, 'version' => ETD_VERSION,
        ];
    },

    'admin/test-mail' => function (): array {
        $u = require_super();
        try {
            $ok = send_mail_now($u['email'], 'Deneme e-postası', mail_template('E-posta ayarları çalışıyor', '<p>Bu bir deneme e-postasıdır.</p>'));
        } catch (Throwable $e) {
            fail('mail', 'E-posta gönderilemedi: ' . $e->getMessage());
        }
        if (!$ok) {
            fail('mail', 'Sunucu e-postayı kabul etmedi. SMTP ayarlarını kullanmayı deneyin.');
        }
        return ['ok' => true, 'to' => $u['email']];
    },

    'admin/programs' => function (): array {
        require_super();
        $rows = qall('SELECT p.id, p.name, p.active, p.sort, (SELECT COUNT(*) FROM ' . t('members') . ' m WHERE m.program_id = p.id) AS members
                      FROM ' . t('programs') . ' p ORDER BY p.sort, p.name');
        $presets = [];
        foreach (program_presets() as $k => $pr) {
            $presets[] = ['id' => $k, 'name' => $pr['name']];
        }
        return ['programs' => array_map(fn ($r) => ['id' => $r['id'], 'name' => $r['name'], 'active' => (bool) $r['active'], 'sort' => (int) $r['sort'], 'members' => (int) $r['members']], $rows),
            'presets' => $presets];
    },

    'admin/program-create' => function (): array {
        $u = require_super();
        $id = strtolower(arg('id', 32, true, 'Program kısa adı'));
        if (!preg_match('/^[a-z][a-z0-9\-]{1,31}$/', $id)) {
            fail('id', 'Kısa ad yalnızca küçük harf, rakam ve tire içerebilir (ör. erasmus).');
        }
        if (program_row($id)) {
            fail('exists', 'Bu kısa adla bir program zaten var.', 409);
        }
        create_program_from_preset($id, arg('name', 120, true, 'Program adı'), arg('template', 32) ?: 'etwinning', !empty(body()['active']), $u['id']);
        q('INSERT IGNORE INTO ' . t('members') . ' (user_id, program_id, role, mentor, profile, joined_at, rev) VALUES (?, ?, \'admin\', \'none\', \'{}\', ?, ?)',
            [$u['id'], $id, now_sql(), next_rev()]);
        audit('program.create', $id);
        return ['ok' => true, 'id' => $id];
    },

    'admin/program-state' => function (): array {
        require_super();
        $id = arg('id', 32, true);
        if (!program_row($id)) {
            fail('not_found', 'Program bulunamadı.', 404);
        }
        q('UPDATE ' . t('programs') . ' SET active = ?, sort = ?, rev = ?, updated_at = ? WHERE id = ?',
            [!empty(body()['active']) ? 1 : 0, arg_int('sort'), next_rev(), now_sql(), $id]);
        audit('program.state', $id . ':' . (!empty(body()['active']) ? 'on' : 'off'));
        return ['ok' => true];
    },

    'admin/audit' => function (): array {
        require_super();
        $rows = qall('SELECT a.*, u.name FROM ' . t('audit') . ' a LEFT JOIN ' . t('users') . ' u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 200');
        return ['items' => array_map(fn ($r) => ['at' => strtotime($r['created_at']) * 1000, 'who' => $r['name'] ?? '', 'program' => $r['program_id'],
            'action' => $r['action'], 'detail' => $r['detail']], $rows)];
    },

    // Yedek: indirme olarak döner (JSON değil, dosya)
    'admin/backup' => function (): void {
        require_super();
        $out = ['app' => 'etd', 'version' => ETD_VERSION, 'created' => date('c'), 'tables' => []];
        foreach (['settings', 'users', 'programs', 'members', 'docs', 'partners'] as $tb) {
            $rows = qall('SELECT * FROM ' . t($tb));
            if ($tb === 'settings') {
                // Gizli değerler yedeğe girmez: bildirim anahtarı, e-posta şifresi, depo erişim anahtarı
                $rows = array_values(array_filter($rows, fn ($r) => $r['k'] !== 'vapid'));
                foreach ($rows as &$r) {
                    if (in_array($r['k'], ['mail', 'update'], true)) {
                        $v = json_decode($r['v'], true) ?: [];
                        unset($v['pass'], $v['token']);
                        $r['v'] = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                }
                unset($r);
            }
            $out['tables'][$tb] = $rows;
        }
        audit('site.backup');
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="destek-agi-yedek-' . date('Y-m-d') . '.json"');
        header('Cache-Control: no-store');
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    },
];
