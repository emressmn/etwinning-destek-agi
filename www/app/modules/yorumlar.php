<?php
/* Yorumlar ve yazışmalar: taleplerin, duyuruların, iyi örneklerin altındaki iletiler. */
defined('ETD_APP') || exit;

const REPLY_PARENTS = ['req' => 'requests', 'ann' => 'announcements', 'post' => 'posts', 'item' => 'items'];

function reply_parent(string $p, string $parent): ?array
{
    if (!preg_match('/^(req|ann|post|item):([A-Za-z0-9_\-]{1,40})$/', $parent, $m)) {
        return null;
    }
    $doc = doc_get($p, REPLY_PARENTS[$m[1]], $m[2]);
    return $doc ? ['type' => $m[1], 'doc' => $doc] : null;
}

return [
    'collections' => [
        'replies' => [
            'create' => function (array $ctx, ?array $existing, array $data): bool {
                $parent = reply_parent($ctx['p'], str_in($data['parent'] ?? '', 80));
                if (!$parent) {
                    fail('parent', 'Yanıt verilen içerik bulunamadı.', 404);
                }
                return true;
            },
            'edit' => 'owner',
            'delete' => 'owner_or_admin',
            'fields' => [
                'parent' => ['str', 80, true],
                'body' => ['text', 5000, true],
            ],
            'after' => function (array $ctx, string $op, array $doc): void {
                if ($op !== 'create') {
                    return;
                }
                $parent = reply_parent($ctx['p'], $doc['data']['parent']);
                if (!$parent) {
                    return;
                }
                $who = $ctx['user']['name'];
                $snippet = mb_substr($doc['data']['body'], 0, 140);
                $pd = $parent['doc'];
                $title = mb_substr((string) ($pd['data']['title'] ?? ''), 0, 80);
                if ($parent['type'] === 'req') {
                    $targets = [(int) $pd['owner_id'], (int) ($pd['data']['mentor'] ?? 0)];
                    // Talebe daha önce yazan herkes de haberdar olsun
                    foreach (qall('SELECT DISTINCT owner_id FROM ' . t('docs') . ' WHERE program_id = ? AND coll = \'replies\' AND deleted = 0 AND data LIKE ?',
                        [$ctx['p'], '%"parent":"' . $doc['data']['parent'] . '"%']) as $r) {
                        $targets[] = (int) $r['owner_id'];
                    }
                    notify($targets, $ctx['p'], 'reply', "$who yanıt yazdı: $title", $snippet, '#/' . $ctx['p'] . '/talepler/' . $pd['id'], true);
                } elseif ($parent['type'] === 'post') {
                    notify([(int) $pd['owner_id']], $ctx['p'], 'comment', "$who paylaşımınıza yorum yaptı", $snippet, '#/' . $ctx['p'] . '/ornekler');
                } elseif ($parent['type'] === 'ann') {
                    notify(program_admin_ids($ctx['p']), $ctx['p'], 'comment', "$who duyuruya yorum yaptı: $title", $snippet, '#/' . $ctx['p'] . '/duyurular');
                }
            },
        ],
    ],
];
