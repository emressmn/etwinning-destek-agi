<?php
/* Program üyeliği, profil, mentorluk başvurusu, bildirimler ve anlık bildirim aboneliği. */
defined('ETD_APP') || exit;

return [
    'sync' => fn () => api_sync(),
    'doc/save' => fn () => api_doc_save(false),
    'doc/patch' => fn () => api_doc_save(true),
    'doc/delete' => fn () => api_doc_delete(),

    'member/join' => function (): array {
        $u = require_user();
        $p = arg('p', 32, true);
        $prog = program_row($p);
        if (!$prog || !$prog['active']) {
            fail('program', 'Bu program şu an katılıma açık değil.');
        }
        $m = membership($u['id'], $p);
        if (!$m) {
            q('INSERT INTO ' . t('members') . ' (user_id, program_id, role, mentor, profile, joined_at, rev) VALUES (?, ?, \'member\', \'none\', \'{}\', ?, ?)',
                [$u['id'], $p, now_sql(), next_rev()]);
        } elseif ($m['removed']) {
            fail('removed', 'Bu programdan çıkarıldınız. Yeniden katılmak için yöneticiye başvurun.', 403);
        }
        return ['ok' => true];
    },

    'member/profile' => function (): array {
        $p = arg('p', 32, true);
        $m = require_member($p);
        $u = current_user();
        $profile = [
            'levels' => arg_list('levels', 10, 30),
            'areas' => arg_list('areas', 20, 80),
            'expertise' => arg_list('expertise', 20, 40),
            'bio' => arg('bio', 1500),
        ];
        $mentor = $m['mentor'];
        $req = arg('mentor', 20);
        if ($req === 'apply' && $mentor === 'none') {
            $mentor = 'pending';
            notify(program_admin_ids($p), $p, 'mentor_apply', 'Mentorluk başvurusu: ' . $u['name'],
                ($u['school'] ?: '') . ' · ' . implode(', ', $profile['expertise']), '#/' . $p . '/yonetim', true);
        } elseif ($req === 'withdraw') {
            $mentor = 'none';
        }
        q('UPDATE ' . t('members') . ' SET profile = ?, mentor = ?, rev = ? WHERE user_id = ? AND program_id = ?',
            [json_encode($profile, JSON_UNESCAPED_UNICODE), $mentor, next_rev(), $m['user_id'], $p]);
        return ['ok' => true, 'mentor' => $mentor];
    },

    'notify/list' => function (): array {
        $u = require_user();
        $before = arg_int('before');
        $params = [$u['id']];
        $sql = 'SELECT * FROM ' . t('notifications') . ' WHERE user_id = ?';
        if ($before > 0) {
            $sql .= ' AND id < ?';
            $params[] = $before;
        }
        $rows = qall($sql . ' ORDER BY id DESC LIMIT 40', $params);
        return [
            'items' => array_map(fn ($r) => [
                'id' => (int) $r['id'], 'program' => $r['program_id'], 'kind' => $r['kind'], 'title' => $r['title'], 'body' => $r['body'],
                'link' => $r['link'], 'createdAt' => (int) $r['created_at'], 'read' => $r['read_at'] !== null,
            ], $rows),
            'unread' => (int) qval('SELECT COUNT(*) FROM ' . t('notifications') . ' WHERE user_id = ? AND read_at IS NULL', [$u['id']]),
        ];
    },

    'notify/read' => function (): array {
        $u = require_user();
        if (!empty(body()['all'])) {
            q('UPDATE ' . t('notifications') . ' SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [now_ms(), $u['id']]);
        } else {
            $ids = array_slice(array_map('intval', (array) (body()['ids'] ?? [])), 0, 200);
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                q('UPDATE ' . t('notifications') . " SET read_at = ? WHERE user_id = ? AND id IN ($in) AND read_at IS NULL",
                    array_merge([now_ms(), $u['id']], $ids));
            }
        }
        return ['unread' => (int) qval('SELECT COUNT(*) FROM ' . t('notifications') . ' WHERE user_id = ? AND read_at IS NULL', [$u['id']])];
    },

    'push/subscribe' => function (): array {
        $u = require_user();
        $sub = body()['subscription'] ?? [];
        $endpoint = str_in($sub['endpoint'] ?? '', 1000);
        $p256 = str_in($sub['keys']['p256dh'] ?? '', 200);
        $auth = str_in($sub['keys']['auth'] ?? '', 64);
        if (!preg_match('~^https://~', $endpoint) || strlen(b64u_dec($p256)) !== 65 || strlen(b64u_dec($auth)) !== 16) {
            fail('subscription', 'Bildirim aboneliği geçersiz.');
        }
        q('INSERT INTO ' . t('push_subs') . ' (user_id, endpoint_hash, endpoint, p256dh, auth, ua, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), p256dh = VALUES(p256dh), auth = VALUES(auth), ua = VALUES(ua), fails = 0',
            [$u['id'], hash('sha256', $endpoint), $endpoint, $p256, $auth, user_agent(), now_sql()]);
        return ['ok' => true];
    },

    'push/unsubscribe' => function (): array {
        $u = require_user();
        $endpoint = str_in(body()['endpoint'] ?? '', 1000);
        q('DELETE FROM ' . t('push_subs') . ' WHERE endpoint_hash = ? AND user_id = ?', [hash('sha256', $endpoint), $u['id']]);
        return ['ok' => true];
    },

    'push/test' => function (): array {
        $u = require_user();
        rate_limit('pushtest:' . $u['id'], 5, 600);
        $n = (int) qval('SELECT COUNT(*) FROM ' . t('push_subs') . ' WHERE user_id = ?', [$u['id']]);
        if (!$n) {
            fail('no_sub', 'Bu hesap için kayıtlı bildirim izni yok.');
        }
        queue_push($u['id'], ['title' => 'Bildirimler açık', 'body' => 'Bu cihaza bildirim gönderebiliyoruz.', 'url' => '/', 'tag' => 'test']);
        return ['devices' => $n];
    },
];
