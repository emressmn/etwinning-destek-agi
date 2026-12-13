<?php
/* Uygulama içi bildirim + anlık bildirim (push) + isteğe bağlı e-posta. */
defined('ETD_APP') || exit;

/**
 * @param int[] $userIds Bildirim alacak kullanıcılar (işlemi yapan kişi otomatik çıkarılır)
 * @param string $link Uygulama içi bağlantı, ör. "#/etwinning/talepler/abc"
 */
function notify(array $userIds, string $program, string $kind, string $title, string $body = '', string $link = '', bool $email = false): void
{
    $me = current_user()['id'] ?? 0;
    $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), fn ($id) => $id > 0 && $id !== $me)));
    if (!$ids) {
        return;
    }
    $title = mb_substr($title, 0, 200);
    $body = mb_substr($body, 0, 500);
    $now = now_ms();
    $short = (string) (program_cfg($program)['short'] ?? setting('site_name', ''));
    foreach ($ids as $uid) {
        q('INSERT INTO ' . t('notifications') . ' (user_id, program_id, kind, title, body, link, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$uid, $program, $kind, $title, $body, $link, $now]);
        queue_push($uid, ['title' => $title, 'body' => $body, 'url' => '/' . $link, 'tag' => $kind . ':' . $link, 'program' => $short]);
    }
    if ($email) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        foreach (qall('SELECT email, name FROM ' . t('users') . " WHERE id IN ($in) AND status = 'active' AND notify_email = 1", $ids) as $u) {
            $html = mail_template($title, '<p>Merhaba ' . htmlspecialchars($u['name'], ENT_QUOTES) . ',</p><p>' . nl2br(htmlspecialchars($body, ENT_QUOTES)) . '</p>',
                'Uygulamada aç', base_url() . '/' . $link);
            queue_mail($u['email'], $title, $html);
        }
    }
    // Eski bildirimleri temizle (kullanıcı başına son 200, en fazla 180 gün)
    if (random_int(1, 50) === 1) {
        q('DELETE FROM ' . t('notifications') . ' WHERE created_at < ?', [now_ms() - 86400000 * 180]);
    }
}

function program_member_ids(string $program): array
{
    return array_map('intval', array_column(qall(
        'SELECT m.user_id FROM ' . t('members') . ' m JOIN ' . t('users') . ' u ON u.id = m.user_id WHERE m.program_id = ? AND m.removed = 0 AND u.status = \'active\'',
        [$program]), 'user_id'));
}
