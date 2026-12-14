<?php
/* Veritabanı geçişleri. Anahtar: geçişin geldiği sürüm. Her adım yalnızca ekleme yapar ve
   tekrar çalıştırılabilir olmalıdır (önceki sürüme dönüldüğünde eski kod da çalışmaya devam eder). */
defined('ETD_APP') || exit;

/** Tabloda sütun var mı? (ALTER TABLE adımlarını tekrar çalıştırılabilir yazmak için) */
function column_exists(string $table, string $column): bool
{
    return (int) qval('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [t($table), $column]) > 0;
}

return [
    '1.1.0' => function (): void {
        // eTwinning programı eski varsayılan renkteyse logodaki renklere geçer ve logo eklenir
        $r = q1('SELECT config FROM ' . t('programs') . ' WHERE id = ?', ['etwinning']);
        if ($r) {
            $c = json_decode($r['config'], true) ?: [];
            if (($c['colors']['brand'] ?? '#0f3fb5') === '#0f3fb5') {
                $c['colors'] = ['brand' => '#2c286c', 'accent' => '#f3ce4c'];
            }
            if (!array_key_exists('logo', $c)) {
                $c['logo'] = 'etwinning';
                $c['logoTitle'] = 'Destek Ağı';
                $c['logoNote'] = 'eTwinning, Avrupa Komisyonu’nun Erasmus+ programı kapsamındaki bir girişimidir. Bu uygulama Yenimahalle İlçe MEM AR-GE ekibinin destek ağıdır; resmî eTwinning platformu değildir.';
            }
            q('UPDATE ' . t('programs') . ' SET config = ?, rev = ? WHERE id = ?',
                [json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), next_rev(), 'etwinning']);
        }
        if (setting('update') === null) {
            setting_set('update', update_defaults());
        }
        if ((string) setting('contact_email', '') === '') {
            setting_set('contact_email', 'erasmusprojectankara@gmail.com');
        }
    },
    '1.2.0' => function (): void {
        // Açıklama notu AR-GE ekibi olarak güncellenir (yönetici değiştirmediyse); tasarım satırı eklenir
        $r = q1('SELECT config FROM ' . t('programs') . ' WHERE id = ?', ['etwinning']);
        if ($r) {
            $c = json_decode($r['config'], true) ?: [];
            if (($c['logoNote'] ?? '') === 'eTwinning, Avrupa Komisyonu’nun Erasmus+ programı kapsamındaki bir girişimidir. Bu uygulama Yenimahalle İlçe MEM eTwinning ekibinin destek ağıdır; resmî eTwinning platformu değildir.') {
                $c['logoNote'] = 'eTwinning, Avrupa Komisyonu’nun Erasmus+ programı kapsamındaki bir girişimidir. Bu uygulama Yenimahalle İlçe MEM AR-GE ekibinin destek ağıdır; resmî eTwinning platformu değildir.';
                q('UPDATE ' . t('programs') . ' SET config = ?, rev = ? WHERE id = ?',
                    [json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), next_rev(), 'etwinning']);
            }
        }
        if (setting('credit') === null) {
            setting_set('credit', 'Designed by Emre Şişman');
        }
    },
    '1.2.4' => function (): void {
        // Tasarım satırı İngilizce kısa biçime geçer (yönetici değiştirmediyse)
        if ((string) setting('credit', '') === 'Tasarım: Emre Şişman') {
            setting_set('credit', 'Designed by Emre Şişman');
        }
    },
];
