<?php
/* Ortak okul rehberi: yabancı ve Türkiye'den okullar. Tüm programlar ortak kullanır; arama sunucuda yapılır. */
defined('ETD_APP') || exit;

function partner_out(array $r): array
{
    return [
        'id' => (int) $r['id'],
        'name' => $r['name'],
        'type' => $r['type'],
        'country' => $r['country'],
        'city' => $r['city'],
        'level' => $r['level'],
        'areas' => $r['areas'] === '' ? [] : array_map('trim', explode(',', $r['areas'])),
        'web' => $r['web'],
        'email' => $r['email'],
        'lang' => $r['lang'],
        'note' => (string) $r['note'],
        'addedBy' => (int) $r['added_by'],
        'createdAt' => strtotime($r['created_at']) * 1000,
    ];
}

function partner_clean(array $in, array $defaults = []): ?array
{
    $levels = ['anaokulu', 'ilkokul', 'ortaokul', 'lise', ''];
    $name = str_in($in['name'] ?? '', 255);
    if ($name === '') {
        return null;
    }
    $areas = $in['areas'] ?? '';
    if (is_array($areas)) {
        $areas = implode(', ', array_map(fn ($a) => str_in($a, 60), array_slice($areas, 0, 10)));
    }
    $country = str_in($in['country'] ?? '', 80) ?: str_in($defaults['country'] ?? '', 80);
    $level = str_in($in['level'] ?? '', 20) ?: str_in($defaults['level'] ?? '', 20);
    $email = mb_strtolower(str_in($in['email'] ?? '', 190));
    return [
        'name' => $name,
        'type' => in_array($in['type'] ?? '', ['yabanci', 'yerli'], true) ? $in['type'] : (preg_match('/^(türkiye|turkey|tr)$/iu', $country) ? 'yerli' : 'yabanci'),
        'country' => $country,
        'city' => str_in($in['city'] ?? '', 120),
        'level' => in_array($level, $levels, true) ? $level : '',
        'areas' => str_in((string) $areas, 255),
        'web' => clean_url(str_in($in['web'] ?? '', 255)),
        'email' => valid_email($email) ? $email : '',
        'lang' => str_in($in['lang'] ?? '', 60),
        'note' => str_in($in['note'] ?? '', 2000),
    ];
}

return [
    'actions' => [
        'partners/search' => function (): array {
            $p = arg('p', 32, true);
            require_member($p);
            $where = ['1 = 1'];
            $params = [];
            $qv = arg('q', 100);
            if ($qv !== '') {
                $where[] = '(name LIKE ? OR city LIKE ? OR areas LIKE ? OR email LIKE ? OR note LIKE ?)';
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $qv) . '%';
                array_push($params, $like, $like, $like, $like, $like);
            }
            foreach (['country' => 80, 'type' => 10, 'level' => 20] as $f => $len) {
                $v = arg($f, $len);
                if ($v !== '') {
                    $where[] = "$f = ?";
                    $params[] = $v;
                }
            }
            $per = max(10, min(100, arg_int('per', 40)));
            $page = max(1, arg_int('page', 1));
            $sqlWhere = implode(' AND ', $where);
            $total = (int) qval('SELECT COUNT(*) FROM ' . t('partners') . " WHERE $sqlWhere", $params);
            $rows = qall('SELECT * FROM ' . t('partners') . " WHERE $sqlWhere ORDER BY name LIMIT $per OFFSET " . (($page - 1) * $per), $params);
            return ['total' => $total, 'page' => $page, 'per' => $per, 'rows' => array_map('partner_out', $rows)];
        },
        'partners/countries' => function (): array {
            require_member(arg('p', 32, true));
            $rows = qall('SELECT country, COUNT(*) AS n FROM ' . t('partners') . ' GROUP BY country ORDER BY n DESC LIMIT 40');
            return [
                'countries' => array_map(fn ($r) => ['country' => $r['country'] ?: 'Belirtilmedi', 'value' => $r['country'], 'n' => (int) $r['n']], $rows),
                'total' => (int) qval('SELECT COUNT(*) FROM ' . t('partners')),
            ];
        },
        'partners/add' => function (): array {
            $p = arg('p', 32, true);
            $m = require_member($p);
            rate_limit('partner_add:' . $m['user_id'], 60, 3600);
            $row = partner_clean(body()['partner'] ?? []);
            if (!$row) {
                fail('missing', 'Okul adı boş bırakılamaz.');
            }
            if ($row['email'] !== '' && qval('SELECT id FROM ' . t('partners') . ' WHERE email = ?', [$row['email']])) {
                fail('duplicate', 'Bu e-posta adresiyle kayıtlı bir okul zaten var.', 409);
            }
            q('INSERT INTO ' . t('partners') . ' (name, type, country, city, level, areas, web, email, lang, note, added_by, created_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $row['name'], $row['type'], $row['country'], $row['city'], $row['level'], $row['areas'], $row['web'], $row['email'],
                $row['lang'], $row['note'], $m['user_id'], now_sql(),
            ]);
            return ['partner' => partner_out(q1('SELECT * FROM ' . t('partners') . ' WHERE id = ?', [(int) db()->lastInsertId()]))];
        },
        'partners/delete' => function (): array {
            $p = arg('p', 32, true);
            $m = require_member($p);
            $id = arg_int('id');
            $row = q1('SELECT * FROM ' . t('partners') . ' WHERE id = ?', [$id]);
            if (!$row) {
                return ['ok' => true];
            }
            if (!$m['is_admin'] && (int) $row['added_by'] !== (int) $m['user_id']) {
                fail('forbidden', 'Bu kaydı yalnızca ekleyen kişi ya da yönetici silebilir.', 403);
            }
            q('DELETE FROM ' . t('partners') . ' WHERE id = ?', [$id]);
            audit('partner.delete', $row['name'], $p);
            return ['ok' => true];
        },
        'partners/import' => function (): array {
            $p = arg('p', 32, true);
            $m = require_admin($p);
            $rows = body()['rows'] ?? [];
            if (!is_array($rows) || !$rows) {
                fail('missing', 'Aktarılacak satır yok.');
            }
            if (count($rows) > 2000) {
                fail('too_many', 'Tek seferde en fazla 2.000 satır aktarılabilir.');
            }
            $defaults = ['country' => arg('country', 80), 'level' => arg('level', 20)];
            $existing = array_flip(array_column(qall('SELECT email FROM ' . t('partners') . " WHERE email <> ''"), 'email'));
            $added = 0;
            $skipped = 0;
            $now = now_sql();
            db()->beginTransaction();
            try {
                $st = db()->prepare('INSERT INTO ' . t('partners') . ' (name, type, country, city, level, areas, web, email, lang, note, added_by, created_at)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'\', ?, ?)');
                foreach ($rows as $in) {
                    $row = is_array($in) ? partner_clean($in, $defaults) : null;
                    if (!$row) {
                        $skipped++;
                        continue;
                    }
                    if ($row['email'] !== '') {
                        if (isset($existing[$row['email']])) {
                            $skipped++;
                            continue;
                        }
                        $existing[$row['email']] = true;
                    }
                    $st->execute([$row['name'], $row['type'], $row['country'], $row['city'], $row['level'], $row['areas'], $row['web'],
                        $row['email'], $row['lang'], $m['user_id'], $now]);
                    $added++;
                }
                db()->commit();
            } catch (Throwable $e) {
                db()->rollBack();
                throw $e;
            }
            audit('partner.import', "$added eklendi, $skipped atlandı", $p);
            return ['added' => $added, 'skipped' => $skipped];
        },
    ],
];
