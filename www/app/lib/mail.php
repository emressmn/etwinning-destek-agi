<?php
/* E-posta gönderimi: sunucunun mail() işlevi ya da SMTP. Gönderim yanıttan sonra yapılır. */
defined('ETD_APP') || exit;

function mail_settings(): array
{
    $m = setting('mail', []);
    return [
        'driver' => $m['driver'] ?? 'mail',
        'from' => $m['from'] ?? ((string) setting('contact_email', '') ?: ('bildirim@' . preg_replace('/^www\./', '', (string) parse_url(base_url(), PHP_URL_HOST)))),
        'from_name' => $m['from_name'] ?? (string) setting('site_name', 'Destek Ağı'),
        'host' => $m['host'] ?? '',
        'port' => (int) ($m['port'] ?? 587),
        'secure' => $m['secure'] ?? 'tls',
        'user' => $m['user'] ?? '',
        'pass' => $m['pass'] ?? '',
    ];
}

/** E-posta gönderimi kullanıma hazır mı? Hazır değilse kısa nedenini döndürür. */
function mail_problem(): string
{
    $s = mail_settings();
    if ($s['driver'] === 'smtp' && ($s['host'] === '' || $s['user'] === '' || $s['pass'] === '')) {
        return str_contains($s['host'], 'gmail') ? 'Gmail uygulama şifresi girilmedi.' : 'SMTP bilgileri eksik.';
    }
    return '';
}

/** E-postayı kuyruğa ekler; yanıt gönderildikten sonra iletilir. */
function queue_mail(string $to, string $subject, string $html): void
{
    if (!valid_email($to)) {
        return;
    }
    q('INSERT INTO ' . t('mail_queue') . ' (to_email, subject, body, created_at) VALUES (?, ?, ?, ?)', [$to, $subject, $html, now_ms()]);
    if (empty($GLOBALS['etd_mail_deferred'])) {
        $GLOBALS['etd_mail_deferred'] = true;
        defer('process_mail_queue');
    }
}

function process_mail_queue(int $limit = 40): void
{
    if (mail_problem() !== '') {
        // Ayarlar tamamlanana dek bekletilir; eskiyenler (bağlantıların süresi geçmiş olur) silinir
        q('DELETE FROM ' . t('mail_queue') . ' WHERE created_at < ?', [now_ms() - 86400000]);
        return;
    }
    $rows = qall('SELECT * FROM ' . t('mail_queue') . ' WHERE tries < 3 ORDER BY id LIMIT ' . (int) $limit);
    foreach ($rows as $r) {
        $ok = false;
        try {
            $ok = send_mail_now($r['to_email'], $r['subject'], $r['body']);
        } catch (Throwable $e) {
            error_log('[etd] mail: ' . $e->getMessage());
        }
        if ($ok) {
            q('DELETE FROM ' . t('mail_queue') . ' WHERE id = ?', [$r['id']]);
        } else {
            q('UPDATE ' . t('mail_queue') . ' SET tries = tries + 1 WHERE id = ?', [$r['id']]);
        }
    }
    q('DELETE FROM ' . t('mail_queue') . ' WHERE tries >= 3 AND created_at < ?', [now_ms() - 86400000 * 7]);
}

function mail_header_encode(string $s): string
{
    return '=?UTF-8?B?' . base64_encode($s) . '?=';
}

function send_mail_now(string $to, string $subject, string $html): bool
{
    $s = mail_settings();
    $text = trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</p>~i', "\n", $html) ?? ''), ENT_QUOTES, 'UTF-8'));
    $boundary = 'etd' . bin2hex(random_bytes(8));
    $headers = [
        'MIME-Version: 1.0',
        'From: ' . mail_header_encode($s['from_name']) . ' <' . $s['from'] . '>',
        'Reply-To: ' . $s['from'],
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'X-Mailer: ETD/' . ETD_VERSION,
    ];
    $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text))
        . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html))
        . "--$boundary--\r\n";

    if ($s['driver'] === 'smtp' && $s['host'] !== '') {
        return smtp_send($s, $to, mail_header_encode($subject), $headers, $body);
    }
    return @mail($to, mail_header_encode($subject), $body, implode("\r\n", $headers), '-f' . $s['from']);
}

/** Basit SMTP istemcisi (SSL/STARTTLS + AUTH LOGIN). */
function smtp_send(array $s, string $to, string $subject, array $headers, string $body): bool
{
    $host = ($s['secure'] === 'ssl' ? 'ssl://' : '') . $s['host'];
    $fp = @stream_socket_client($host . ':' . $s['port'], $errno, $errstr, 15);
    if (!$fp) {
        throw new RuntimeException("SMTP bağlantısı kurulamadı: $errstr");
    }
    stream_set_timeout($fp, 15);
    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function (string $c, array $okCodes) use ($fp, $read): string {
        fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int) substr($r, 0, 3), $okCodes, true)) {
            throw new RuntimeException('SMTP hatası: ' . trim($r));
        }
        return $r;
    };
    $greet = $read();
    if ((int) substr($greet, 0, 3) !== 220) {
        throw new RuntimeException('SMTP karşılaması alınamadı.');
    }
    $ehloHost = (string) parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
    $cmd('EHLO ' . $ehloHost, [250]);
    if ($s['secure'] === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('TLS başlatılamadı.');
        }
        $cmd('EHLO ' . $ehloHost, [250]);
    }
    if ($s['user'] !== '') {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($s['user']), [334]);
        $cmd(base64_encode($s['pass']), [235]);
    }
    $cmd('MAIL FROM:<' . $s['from'] . '>', [250]);
    $cmd('RCPT TO:<' . $to . '>', [250, 251]);
    $cmd('DATA', [354]);
    $msg = 'To: <' . $to . ">\r\nSubject: " . $subject . "\r\nDate: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . $ehloHost . ">\r\n"
        . implode("\r\n", $headers) . "\r\n\r\n" . $body;
    $msg = preg_replace('/^\./m', '..', $msg) ?? $msg;
    fwrite($fp, $msg . "\r\n.\r\n");
    $r = $read();
    if ((int) substr($r, 0, 3) !== 250) {
        throw new RuntimeException('SMTP gönderimi reddedildi: ' . trim($r));
    }
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return true;
}

/** Tüm e-postalar için ortak, sade şablon. */
function mail_template(string $title, string $paragraphsHtml, ?string $buttonText = null, ?string $buttonUrl = null): string
{
    $site = htmlspecialchars((string) setting('site_name', 'Destek Ağı'), ENT_QUOTES);
    $btn = '';
    if ($buttonText && $buttonUrl) {
        $btn = '<p style="margin:28px 0"><a href="' . htmlspecialchars($buttonUrl, ENT_QUOTES) . '" style="background:#2c286c;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:600;display:inline-block">'
            . htmlspecialchars($buttonText, ENT_QUOTES) . '</a></p><p style="color:#566181;font-size:13px">Düğme çalışmazsa bu adresi tarayıcınıza yapıştırın:<br>'
            . htmlspecialchars($buttonUrl, ENT_QUOTES) . '</p>';
    }
    return '<!doctype html><html><body style="margin:0;background:#f3f6fc;font-family:Arial,Helvetica,sans-serif;color:#111a33">'
        . '<div style="max-width:560px;margin:0 auto;padding:24px 16px"><div style="background:#2c286c;color:#fff;border-radius:14px 14px 0 0;padding:18px 24px;font-size:18px;font-weight:700">' . $site . '</div>'
        . '<div style="background:#fff;border-radius:0 0 14px 14px;padding:24px;font-size:15px;line-height:1.55"><h2 style="margin:0 0 12px;font-size:20px">' . htmlspecialchars($title, ENT_QUOTES) . '</h2>'
        . $paragraphsHtml . $btn . '</div><p style="color:#8a93ad;font-size:12px;text-align:center;margin-top:14px">Bu e-posta ' . $site . ' tarafından otomatik gönderildi.</p></div></body></html>';
}
