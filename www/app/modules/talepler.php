<?php
/* Destek talepleri ve mentor eşleştirme iş akışı: açık → eşleşti → çözüldü. */
defined('ETD_APP') || exit;

function req_load(string $p, string $id): array
{
    $r = doc_get($p, 'requests', $id);
    if (!$r) {
        fail('not_found', 'Talep bulunamadı.', 404);
    }
    return $r;
}

function req_link(string $p, string $id): string
{
    return '#/' . $p . '/talepler/' . $id;
}

/** Konu ve kademesi uyan onaylı mentorlar (yeni talep bildirimi için). */
function req_matching_mentors(string $p, array $data): array
{
    $out = [];
    $all = [];
    foreach (qall('SELECT m.user_id, m.profile FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id
                   WHERE m.program_id = ? AND m.mentor = \'approved\' AND m.removed = 0 AND u.status = \'active\'', [$p]) as $m) {
        $prof = json_decode($m['profile'], true) ?: [];
        $all[] = (int) $m['user_id'];
        if (in_array($data['topic'] ?? '', $prof['expertise'] ?? [], true)) {
            $out[] = (int) $m['user_id'];
        }
    }
    return $out ?: $all;
}

function req_set(array $ctx, array $r, array $changes, string $auditAction): array
{
    $data = array_merge($r['data'], $changes);
    $doc = doc_write($ctx['p'], 'requests', $r['id'], $r['owner_id'], $data);
    audit($auditAction, 'requests/' . $r['id'], $ctx['p']);
    return ['doc' => $doc];
}

return [
    'collections' => [
        'requests' => [
            'create' => 'member',
            'edit' => function (array $ctx, ?array $existing): bool {
                return $existing && ($existing['owner_id'] === $ctx['user']['id'] || $ctx['member']['is_admin']);
            },
            'delete' => function (array $ctx, ?array $existing): bool {
                if ($ctx['member']['is_admin']) {
                    return true;
                }
                return $existing && $existing['owner_id'] === $ctx['user']['id'] && ($existing['data']['status'] ?? '') === 'acik';
            },
            'fields' => [
                'title' => ['str', 160, true],
                'topic' => ['str', 40, true],
                'level' => ['str', 30, true],
                'area' => ['str', 80],
                'body' => ['text', 8000, true],
            ],
            'defaults' => ['status' => 'acik', 'mentor' => 0, 'claimedAt' => 0, 'solvedAt' => 0],
            'after' => function (array $ctx, string $op, array $doc): void {
                if ($op !== 'create') {
                    return;
                }
                $d = $doc['data'];
                notify(req_matching_mentors($ctx['p'], $d), $ctx['p'], 'request',
                    'Yeni destek talebi: ' . mb_substr($d['title'], 0, 90),
                    $ctx['user']['name'] . ' · ' . mb_substr($d['body'], 0, 120), req_link($ctx['p'], $doc['id']), true);
            },
        ],
    ],
    'actions' => [
        'request/claim' => function (): array {
            $p = arg('p', 32, true);
            $ctx = doc_ctx($p);
            if (!$ctx['member']['is_mentor']) {
                fail('forbidden', 'Talepleri yalnızca onaylı mentorlar üstlenebilir.', 403);
            }
            $r = req_load($p, arg('id', 40, true));
            if (($r['data']['status'] ?? '') !== 'acik') {
                fail('state', 'Bu talep artık açık değil; başka bir mentor üstlenmiş olabilir.', 409);
            }
            if ($r['owner_id'] === $ctx['user']['id']) {
                fail('state', 'Kendi talebinizi üstlenemezsiniz.', 409);
            }
            $out = req_set($ctx, $r, ['status' => 'eslesti', 'mentor' => $ctx['user']['id'], 'claimedAt' => now_ms()], 'request.claim');
            notify([(int) $r['owner_id']], $p, 'claim', $ctx['user']['name'] . ' talebinizi üstlendi',
                mb_substr($r['data']['title'], 0, 140), req_link($p, $r['id']), true);
            return $out;
        },
        'request/assign' => function (): array {
            $p = arg('p', 32, true);
            $ctx = doc_ctx($p);
            if (!$ctx['member']['is_admin']) {
                fail('forbidden', 'Mentor atamayı yalnızca yöneticiler yapabilir.', 403);
            }
            $r = req_load($p, arg('id', 40, true));
            $mentor = arg_int('mentor');
            $mm = membership($mentor, $p);
            if (!$mm || $mm['mentor'] !== 'approved') {
                fail('mentor', 'Seçilen kişi onaylı bir mentor değil.');
            }
            if (!in_array($r['data']['status'] ?? '', ['acik', 'eslesti'], true)) {
                fail('state', 'Çözülmüş talebe mentor atanamaz.', 409);
            }
            $out = req_set($ctx, $r, ['status' => 'eslesti', 'mentor' => $mentor, 'claimedAt' => now_ms()], 'request.assign');
            $t = mb_substr($r['data']['title'], 0, 140);
            notify([$mentor], $p, 'assign', 'Size bir destek talebi atandı', $t, req_link($p, $r['id']), true);
            notify([(int) $r['owner_id']], $p, 'claim', 'Talebinize mentor atandı', $t, req_link($p, $r['id']), true);
            return $out;
        },
        'request/solve' => function (): array {
            $p = arg('p', 32, true);
            $ctx = doc_ctx($p);
            $r = req_load($p, arg('id', 40, true));
            $uid = $ctx['user']['id'];
            if (!($ctx['member']['is_admin'] || $r['owner_id'] === $uid || (int) ($r['data']['mentor'] ?? 0) === $uid)) {
                fail('forbidden', 'Bu talebi kapatma yetkiniz yok.', 403);
            }
            if (($r['data']['status'] ?? '') !== 'eslesti') {
                fail('state', 'Yalnızca mentorla eşleşmiş talepler çözüldü olarak işaretlenebilir.', 409);
            }
            $out = req_set($ctx, $r, ['status' => 'cozuldu', 'solvedAt' => now_ms()], 'request.solve');
            notify([(int) $r['owner_id'], (int) $r['data']['mentor']], $p, 'solve', 'Talep çözüldü olarak işaretlendi',
                mb_substr($r['data']['title'], 0, 140), req_link($p, $r['id']));
            return $out;
        },
        'request/release' => function (): array {
            $p = arg('p', 32, true);
            $ctx = doc_ctx($p);
            $r = req_load($p, arg('id', 40, true));
            if (!($ctx['member']['is_admin'] || (int) ($r['data']['mentor'] ?? 0) === $ctx['user']['id'])) {
                fail('forbidden', 'Bu talebi yalnızca üstlenen mentor bırakabilir.', 403);
            }
            if (($r['data']['status'] ?? '') !== 'eslesti') {
                fail('state', 'Talep eşleşmiş durumda değil.', 409);
            }
            $out = req_set($ctx, $r, ['status' => 'acik', 'mentor' => 0, 'claimedAt' => 0], 'request.release');
            notify([(int) $r['owner_id']], $p, 'release', 'Talebiniz yeniden açık havuzda',
                'Mentor talebi bıraktı; başka bir mentor üstlenebilir.', req_link($p, $r['id']));
            notify(req_matching_mentors($p, $r['data']), $p, 'request', 'Mentor bekleyen talep: ' . mb_substr($r['data']['title'], 0, 90),
                '', req_link($p, $r['id']));
            return $out;
        },
        'request/reopen' => function (): array {
            $p = arg('p', 32, true);
            $ctx = doc_ctx($p);
            $r = req_load($p, arg('id', 40, true));
            if (!($ctx['member']['is_admin'] || $r['owner_id'] === $ctx['user']['id'])) {
                fail('forbidden', 'Bu talebi yalnızca sahibi yeniden açabilir.', 403);
            }
            if (($r['data']['status'] ?? '') !== 'cozuldu') {
                fail('state', 'Talep zaten açık.', 409);
            }
            $hasMentor = (int) ($r['data']['mentor'] ?? 0) > 0;
            $out = req_set($ctx, $r, ['status' => $hasMentor ? 'eslesti' : 'acik', 'solvedAt' => 0], 'request.reopen');
            if ($hasMentor) {
                notify([(int) $r['data']['mentor']], $p, 'reopen', 'Talep yeniden açıldı', mb_substr($r['data']['title'], 0, 140), req_link($p, $r['id']), true);
            }
            return $out;
        },
    ],
];
