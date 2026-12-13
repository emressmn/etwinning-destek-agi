<?php
/* İçerik bölümleri: iyi örnekler, Web 2.0 araçları, kalite etiketi öz değerlendirmesi ve yöneticinin açtığı özel bölümler. */
defined('ETD_APP') || exit;

return [
    'collections' => [
        // İyi örnekler: her üye paylaşır
        'posts' => [
            'create' => 'member',
            'edit' => 'owner_or_admin',
            'delete' => 'owner_or_admin',
            'fields' => [
                'title' => ['str', 200, true],
                'level' => ['str', 30],
                'area' => ['str', 80],
                'body' => ['text', 10000, true],
                'link' => ['url'],
            ],
        ],
        // Web 2.0 araç kataloğu: yöneticiler düzenler
        'tools' => [
            'create' => 'admin',
            'edit' => 'admin',
            'delete' => 'admin',
            'fields' => [
                'name' => ['str', 100, true],
                'use' => ['text', 1000, true],
                'products' => ['list', 20],
                'levels' => ['list', 10],
                'link' => ['url'],
                'cost' => ['str', 60],
                'tip' => ['text', 600],
            ],
        ],
        // Kalite etiketi öz değerlendirmesi: yalnızca sahibi görür
        'kalite' => [
            'private' => true,
            'create' => 'self',
            'edit' => 'owner',
            'delete' => 'owner',
            'fields' => [
                'project' => ['str', 200],
                'scores' => ['json'],
                'checks' => ['json'],
            ],
        ],
        // Yöneticinin açtığı özel bölümlerin içerikleri
        'items' => [
            'create' => function (array $ctx, ?array $existing, array $data): bool {
                if ($ctx['member']['is_admin']) {
                    return true;
                }
                $sid = str_in($data['section'] ?? '', 40);
                foreach (program_cfg($ctx['p'])['sections'] ?? [] as $s) {
                    if (($s['id'] ?? '') === $sid) {
                        return ($s['posting'] ?? 'admin') === 'all';
                    }
                }
                return false;
            },
            'edit' => 'owner_or_admin',
            'delete' => 'owner_or_admin',
            'fields' => [
                'section' => ['str', 40, true],
                'title' => ['str', 200, true],
                'level' => ['str', 30],
                'body' => ['text', 20000, true],
                'link' => ['url'],
                'date' => ['date'],
            ],
        ],
    ],
];
