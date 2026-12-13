<?php
/* Duyurular ve etkinlikler: yalnızca yöneticiler ekler, herkes yorum yazar. */
defined('ETD_APP') || exit;

return [
    'collections' => [
        'announcements' => [
            'create' => 'admin',
            'edit' => 'admin',
            'delete' => 'admin',
            'fields' => [
                'kind' => ['enum', ['duyuru', 'etkinlik']],
                'title' => ['str', 200, true],
                'body' => ['text', 20000, true],
                'date' => ['date'],
                'time' => ['str', 10],
                'place' => ['str', 300],
                'link' => ['url'],
                'pinned' => ['bool'],
                'notify' => ['bool'],
            ],
            'after' => function (array $ctx, string $op, array $doc): void {
                if ($op !== 'create' || empty($doc['data']['notify'])) {
                    return;
                }
                $d = $doc['data'];
                $label = ($d['kind'] ?? '') === 'etkinlik' ? 'Yeni etkinlik' : 'Yeni duyuru';
                notify(program_member_ids($ctx['p']), $ctx['p'], 'announcement', $label . ': ' . mb_substr($d['title'], 0, 100),
                    mb_substr(preg_replace('/\s+/u', ' ', $d['body']) ?? '', 0, 160), '#/' . $ctx['p'] . '/duyurular', true);
            },
        ],
    ],
];
