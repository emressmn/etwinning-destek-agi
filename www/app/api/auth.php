<?php
/* Hesap işlemleri: kayıt, giriş, çıkış, şifre sıfırlama, e-posta doğrulama, hesap ayarları ve silme. */
defined('ETD_APP') || exit;

function site_public(): array
{
    $progs = [];
    foreach (qall('SELECT id, name, active, sort, config FROM ' . t('programs') . ' ORDER BY sort, name') as $r) {
        $c = json_decode($r['config'], true) ?: [];
        $progs[] = [
            'id' => $r['id'], 'name' => $r['name'], 'active' => (bool) $r['active'],
            'short' => $c['short'] ?? $r['name'], 'tagline' => $c['tagline'] ?? '', 'colors' => $c['colors'] ?? new stdClass(),
            'logo' => $c['logo'] ?? '', 'logoTitle' => $c['logoTitle'] ?? '', 'logoNote' => $c['logoNote'] ?? '',
        ];
    }
    return [
        'name' => (string) setting('site_name', 'Destek Ağı'),
        'registration' => (string) setting('registration', 'approval'),
        'emailVerify' => (bool) setting('email_verify', false),
        'privacy' => (string) setting('privacy_text', ''),
        'contact' => (string) setting('contact_email', ''),
        'credit' => (string) setting('credit', ''),
        'logos' => function_exists('available_logos') ? available_logos() : [],
        'programs' => $progs,
        'version' => ETD_VERSION,
    ];
}

function memberships_of(int $uid, bool $isSuper): array
{
    $rows = qall('SELECT m.program_id, m.role, m.mentor FROM ' . t('members') . ' m JOIN ' . t('programs') . ' p ON p.id = m.program_id
                  WHERE m.user_id = ? AND m.removed = 0 ORDER BY p.sort, p.name', [$uid]);
    $out = array_map(fn ($r) => [
        'program' => $r['program_id'],
        'role' => ($r['role'] === 'admin' || $isSuper) ? 'admin' : 'member',
        'mentor' => $r['mentor'],
    ], $rows);
    // Site yöneticisi kapalı programlar dahil hepsine erişir (açmadan önce ayarlayabilsin)
    if ($isSuper) {
        $have = array_column($out, 'program');
        foreach (qall('SELECT id FROM ' . t('programs') . ' ORDER BY sort, name') as $p) {
            if (!in_array($p['id'], $have, true)) {
                $out[] = ['program' => $p['id'], 'role' => 'admin', 'mentor' => 'none'];
            }
        }
    }
    return $out;
}

function password_ok(string $pw): void
{
    if (mb_strlen($pw) < 8) {
        fail('weak_password', 'Şifre en az 8 karakter olmalı.');
    }
    if (mb_strlen($pw) > 200) {
        fail('weak_password', 'Şifre çok uzun.');
    }
}

function send_verify_mail(array $u): void
{
    $tok = create_token((int) $u['id'], 'verify', 86400 * 3);
    $url = base_url() . '/api.php?r=auth/verify&t=' . $tok;
    queue_mail($u['email'], 'E-posta adresinizi doğrulayın', mail_template('E-posta adresinizi doğrulayın',
        '<p>Merhaba ' . htmlspecialchars($u['name'], ENT_QUOTES) . ',</p><p>Kaydınızı tamamlamak için aşağıdaki düğmeye basın. Bağlantı 3 gün geçerlidir.</p>',
        'E-postamı doğrula', $url));
}

return [
    'auth/me' => function (): array {
        $u = current_user();
        $vapid = setting('vapid');
        return [
            'csrf' => csrf_token(),
            'site' => site_public(),
            'user' => $u ? public_user($u) : null,
            'memberships' => $u ? memberships_of($u['id'], (bool) $u['is_super']) : [],
            'vapid' => $vapid['public'] ?? null,
            'mailProblem' => ($u && $u['is_super']) ? mail_problem() : '',
        ];
    },

    'auth/register' => function (): array {
        rate_limit('register:' . client_ip(), 8, 3600);
        $name = arg('name', 120, true, 'Ad soyad');
        $email = mb_strtolower(arg('email', 190, true, 'E-posta'));
        $school = arg('school', 190, true, 'Okul');
        $pw = (string) (body()['password'] ?? '');
        $program = arg('program', 32, true, 'Program');
        if (!valid_email($email)) {
            fail('email', 'Geçerli bir e-posta adresi yazın.');
        }
        password_ok($pw);
        if (empty(body()['consent'])) {
            fail('consent', 'Devam etmek için aydınlatma metnini onaylamanız gerekir.');
        }
        $prog = program_row($program);
        if (!$prog || !$prog['active']) {
            fail('program', 'Seçilen program kayda açık değil.');
        }
        if (qval('SELECT id FROM ' . t('users') . ' WHERE email = ?', [$email])) {
            fail('exists', 'Bu e-posta adresiyle zaten bir hesap var. Giriş yapmayı ya da şifrenizi sıfırlamayı deneyin.', 409);
        }
        $open = setting('registration', 'approval') === 'open';
        $verify = (bool) setting('email_verify', false);
        $status = ($open && !$verify) ? 'active' : 'pending';
        q('INSERT INTO ' . t('users') . ' (email, name, school, pass_hash, status, consent_at, created_at, rev) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$email, $name, $school, password_hash($pw, PASSWORD_DEFAULT), $status, now_sql(), now_sql(), next_rev()]);
        $uid = (int) db()->lastInsertId();
        q('INSERT INTO ' . t('members') . ' (user_id, program_id, role, mentor, profile, joined_at, rev) VALUES (?, ?, \'member\', \'none\', \'{}\', ?, ?)',
            [$uid, $program, now_sql(), next_rev()]);
        $u = q1('SELECT * FROM ' . t('users') . ' WHERE id = ?', [$uid]);
        if ($verify) {
            send_verify_mail($u);
        }
        if (!$open) {
            notify(program_admin_ids($program), $program, 'signup', 'Yeni kayıt onay bekliyor: ' . $name, $school . ' · ' . $email,
                '#/' . $program . '/yonetim', true);
        }
        audit('user.register', $email, $program);
        if ($status === 'active') {
            start_session($uid, true);
            return ['status' => 'active'];
        }
        return ['status' => $verify ? 'verify' : 'approval'];
    },

    'auth/login' => function (): array {
        $email = mb_strtolower(arg('email', 190, true, 'E-posta'));
        $pw = (string) (body()['password'] ?? '');
        rate_limit('login_ip:' . client_ip(), 30, 900);
        rate_limit('login:' . $email, 10, 900, 'Bu hesap için çok fazla hatalı deneme yapıldı. 15 dakika sonra tekrar deneyin.');
        $u = q1('SELECT * FROM ' . t('users') . ' WHERE email = ?', [$email]);
        if (!$u || !password_verify($pw, $u['pass_hash'])) {
            fail('credentials', 'E-posta ya da şifre hatalı.', 401);
        }
        if ($u['status'] === 'pending') {
            if (setting('email_verify', false) && !$u['email_verified']) {
                fail('verify', 'E-posta adresiniz henüz doğrulanmadı. Gelen kutunuzdaki bağlantıya tıklayın.', 403);
            }
            fail('pending', 'Hesabınız yönetici onayı bekliyor. Onaylandığında e-posta ile haber verilecek.', 403);
        }
        if ($u['status'] !== 'active') {
            fail('disabled', 'Hesabınız kapatılmış. Yöneticinizle iletişime geçin.', 403);
        }
        if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) {
            q('UPDATE ' . t('users') . ' SET pass_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        }
        start_session((int) $u['id'], !empty(body()['remember']));
        q('DELETE FROM ' . t('ratelimit') . ' WHERE k = ?', ['login:' . $email]);
        return ['ok' => true];
    },

    'auth/logout' => function (): array {
        end_session();
        return ['ok' => true];
    },

    'auth/forgot' => function (): array {
        rate_limit('forgot:' . client_ip(), 6, 3600);
        $email = mb_strtolower(arg('email', 190, true, 'E-posta'));
        $u = q1('SELECT * FROM ' . t('users') . ' WHERE email = ? AND status <> \'disabled\'', [$email]);
        if ($u) {
            q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ? AND kind = \'reset\'', [$u['id']]);
            $tok = create_token((int) $u['id'], 'reset', 3600 * 2);
            $url = base_url() . '/#/sifre-yenile/' . $tok;
            queue_mail($u['email'], 'Şifre yenileme', mail_template('Şifrenizi yenileyin',
                '<p>Merhaba ' . htmlspecialchars($u['name'], ENT_QUOTES) . ',</p><p>Şifre yenileme isteği aldık. Bu isteği siz yapmadıysanız e-postayı yok sayın. Bağlantı 2 saat geçerlidir.</p>',
                'Yeni şifre belirle', $url));
        }
        return ['ok' => true, 'mail' => mail_problem() === ''];
    },

    'auth/reset' => function (): array {
        rate_limit('reset:' . client_ip(), 20, 3600);
        $pw = (string) (body()['password'] ?? '');
        password_ok($pw);
        $uid = consume_token(arg('token', 64, true), 'reset');
        if (!$uid) {
            fail('token', 'Bağlantının süresi dolmuş ya da daha önce kullanılmış. Yeni bir bağlantı isteyin.');
        }
        q('UPDATE ' . t('users') . ' SET pass_hash = ?, email_verified = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $uid]);
        q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ? AND kind = \'session\'', [$uid]);
        $u = q1('SELECT status FROM ' . t('users') . ' WHERE id = ?', [$uid]);
        if ($u && $u['status'] === 'active') {
            start_session($uid, true);
            return ['status' => 'active'];
        }
        return ['status' => $u['status'] ?? 'pending'];
    },

    // E-postadaki bağlantıdan açılır; sonuç sayfasına yönlendirir
    'auth/verify' => function (): void {
        $uid = consume_token(str_in($_GET['t'] ?? '', 64), 'verify');
        $state = 'gecersiz';
        if ($uid) {
            q('UPDATE ' . t('users') . ' SET email_verified = 1 WHERE id = ?', [$uid]);
            if (setting('registration', 'approval') === 'open') {
                q('UPDATE ' . t('users') . ' SET status = \'active\' WHERE id = ? AND status = \'pending\'', [$uid]);
                $state = 'tamam';
            } else {
                $state = 'onay';
            }
        }
        header('Location: ' . base_url() . '/#/dogrulama/' . $state, true, 302);
        exit;
    },

    'auth/resend-verify' => function (): array {
        rate_limit('resend:' . client_ip(), 5, 3600);
        $email = mb_strtolower(arg('email', 190, true, 'E-posta'));
        $u = q1('SELECT * FROM ' . t('users') . ' WHERE email = ? AND email_verified = 0 AND status = \'pending\'', [$email]);
        if ($u) {
            q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ? AND kind = \'verify\'', [$u['id']]);
            send_verify_mail($u);
        }
        return ['ok' => true];
    },

    'auth/account' => function (): array {
        $u = require_user();
        $name = arg('name', 120, true, 'Ad soyad');
        $school = arg('school', 190, true, 'Okul');
        $notify = !empty(body()['notifyEmail']);
        q('UPDATE ' . t('users') . ' SET name = ?, school = ?, notify_email = ? WHERE id = ?', [$name, $school, $notify ? 1 : 0, $u['id']]);
        bump_user_everywhere($u['id']);
        $GLOBALS['etd_user'] = null;
        return ['user' => public_user(q1('SELECT * FROM ' . t('users') . ' WHERE id = ?', [$u['id']]))];
    },

    'auth/password' => function (): array {
        $u = require_user();
        rate_limit('pwchange:' . $u['id'], 10, 3600);
        $cur = (string) (body()['current'] ?? '');
        $new = (string) (body()['password'] ?? '');
        if (!password_verify($cur, $u['pass_hash'])) {
            fail('credentials', 'Mevcut şifreniz hatalı.');
        }
        password_ok($new);
        q('UPDATE ' . t('users') . ' SET pass_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        // Diğer cihazlardaki oturumları kapat, bu cihazda yeni oturum aç
        q('DELETE FROM ' . t('tokens') . ' WHERE user_id = ? AND kind = \'session\'', [$u['id']]);
        start_session($u['id'], true);
        return ['ok' => true];
    },

    'auth/delete' => function (): array {
        $u = require_user();
        if (!password_verify((string) (body()['password'] ?? ''), $u['pass_hash'])) {
            fail('credentials', 'Şifreniz hatalı.');
        }
        if ($u['is_super'] && (int) qval('SELECT COUNT(*) FROM ' . t('users') . ' WHERE is_super = 1 AND status = \'active\'') <= 1) {
            fail('last_admin', 'Sitenin tek yöneticisi olduğunuz için hesabınızı silemezsiniz. Önce başka birini site yöneticisi yapın.');
        }
        $uid = $u['id'];
        q('UPDATE ' . t('users') . ' SET email = ?, name = \'Silinmiş kullanıcı\', school = \'\', pass_hash = \'\', status = \'disabled\', is_super = 0, notify_email = 0 WHERE id = ?',
            ['silindi-' . $uid . '@invalid', $uid]);
        q('UPDATE ' . t('members') . ' SET profile = \'{}\', mentor = \'none\', role = \'member\', rev = ? WHERE user_id = ?', [next_rev(), $uid]);
        foreach (['tokens', 'push_subs', 'notifications'] as $tb) {
            q('DELETE FROM ' . t($tb) . ' WHERE user_id = ?', [$uid]);
        }
        q('UPDATE ' . t('docs') . ' SET deleted = 1, data = \'{}\', rev = ? WHERE coll = \'kalite\' AND owner_id = ?', [next_rev(), $uid]);
        audit('user.delete', (string) $uid);
        end_session();
        return ['ok' => true];
    },
];
