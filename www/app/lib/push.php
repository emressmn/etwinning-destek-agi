<?php
/* Web Push (RFC 8030, 8291, 8292): VAPID anahtarları, içerik şifreleme ve gönderim. Harici kütüphane gerektirmez. */
defined('ETD_APP') || exit;

const P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

/** Yeni VAPID anahtar çifti: [public (base64url, 65 bayt), private (PEM)] */
function vapid_generate(): array
{
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$key) {
        throw new RuntimeException('EC anahtarı üretilemedi: ' . openssl_error_string());
    }
    $d = openssl_pkey_get_details($key);
    $pub = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    openssl_pkey_export($key, $pem);
    return [b64u($pub), $pem];
}

function p256_public_from_raw(string $raw)
{
    $der = hex2bin(P256_SPKI_PREFIX) . $raw;
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    return openssl_pkey_get_public($pem);
}

/** DER ECDSA imzasını JOSE (r||s, 64 bayt) biçimine çevirir. */
function ecdsa_der_to_raw(string $der): string
{
    $pos = 2;
    if (ord($der[1]) & 0x80) {
        $pos += ord($der[1]) & 0x7f;
    }
    $out = '';
    for ($i = 0; $i < 2; $i++) {
        $pos++; // 0x02
        $len = ord($der[$pos++]);
        $int = substr($der, $pos, $len);
        $pos += $len;
        $int = ltrim($int, "\0");
        $out .= str_pad($int, 32, "\0", STR_PAD_LEFT);
    }
    return $out;
}

function vapid_jwt(string $endpoint, string $privPem, string $subject): string
{
    $p = parse_url($endpoint);
    $aud = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $header = b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $claims = b64u(json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => $subject], JSON_UNESCAPED_SLASHES));
    $input = $header . '.' . $claims;
    $key = openssl_pkey_get_private($privPem);
    if (!openssl_sign($input, $sigDer, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('VAPID imzası atılamadı.');
    }
    return $input . '.' . b64u(ecdsa_der_to_raw($sigDer));
}

function hkdf_expand_one(string $prk, string $info, int $len): string
{
    return substr(hash_hmac('sha256', $info . "\x01", $prk, true), 0, $len);
}

/**
 * aes128gcm içerik şifrelemesi (RFC 8291). $asKey verilirse (test için) o anahtar ve tuz kullanılır.
 * @return string şifreli gövde
 */
function webpush_encrypt(string $payload, string $uaPublicB64, string $authB64, $asKey = null, ?string $salt = null): string
{
    $uaPublic = b64u_dec($uaPublicB64);
    $auth = b64u_dec($authB64);
    if (strlen($uaPublic) !== 65 || strlen($auth) !== 16) {
        throw new InvalidArgumentException('Geçersiz abonelik anahtarı.');
    }
    $asKey = $asKey ?: openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $d = openssl_pkey_get_details($asKey);
    $asPublic = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    $peer = p256_public_from_raw($uaPublic);
    $ecdh = openssl_pkey_derive($peer, $asKey, 32);
    if ($ecdh === false) {
        throw new RuntimeException('ECDH başarısız.');
    }
    $ecdh = str_pad($ecdh, 32, "\0", STR_PAD_LEFT);
    $salt = $salt ?? random_bytes(16);

    $prkKey = hash_hmac('sha256', $ecdh, $auth, true);
    $ikm = hkdf_expand_one($prkKey, "WebPush: info\x00" . $uaPublic . $asPublic, 32);
    $prk = hash_hmac('sha256', $ikm, $salt, true);
    $cek = hkdf_expand_one($prk, "Content-Encoding: aes128gcm\x00", 16);
    $nonce = hkdf_expand_one($prk, "Content-Encoding: nonce\x00", 12);

    $tag = '';
    $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('Şifreleme başarısız.');
    }
    return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
}

/** Bir kullanıcıya bildirim gönderimini kuyruğa alır. */
function queue_push(int $userId, array $message): void
{
    q('INSERT INTO ' . t('push_queue') . ' (user_id, payload, created_at) VALUES (?, ?, ?)',
        [$userId, json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), now_ms()]);
    if (empty($GLOBALS['etd_push_deferred'])) {
        $GLOBALS['etd_push_deferred'] = true;
        defer('process_push_queue');
    }
}

function process_push_queue(int $limit = 300): void
{
    $vapid = setting('vapid');
    if (!$vapid || !function_exists('curl_multi_init')) {
        q('DELETE FROM ' . t('push_queue'));
        return;
    }
    $rows = qall('SELECT * FROM ' . t('push_queue') . ' ORDER BY id LIMIT ' . (int) $limit);
    if (!$rows) {
        return;
    }
    q('DELETE FROM ' . t('push_queue') . ' WHERE id <= ?', [end($rows)['id']]);
    $subject = 'mailto:' . (mail_settings()['from']);
    $jobs = [];
    foreach ($rows as $r) {
        foreach (qall('SELECT * FROM ' . t('push_subs') . ' WHERE user_id = ?', [$r['user_id']]) as $s) {
            $jobs[] = [$s, $r['payload']];
        }
    }
    foreach (array_chunk($jobs, 20) as $chunk) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($chunk as [$sub, $payload]) {
            try {
                $body = webpush_encrypt($payload, $sub['p256dh'], $sub['auth']);
                $jwt = vapid_jwt($sub['endpoint'], $vapid['private'], $subject);
            } catch (Throwable $e) {
                error_log('[etd] push encrypt: ' . $e->getMessage());
                continue;
            }
            $ch = curl_init($sub['endpoint']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/octet-stream',
                    'Content-Encoding: aes128gcm',
                    'TTL: 86400',
                    'Urgency: normal',
                    'Authorization: vapid t=' . $jwt . ', k=' . $vapid['public'],
                ],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[] = [$ch, $sub];
        }
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 1.0);
            }
        } while ($running && $status === CURLM_OK);
        foreach ($handles as [$ch, $sub]) {
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($code === 404 || $code === 410) {
                q('DELETE FROM ' . t('push_subs') . ' WHERE id = ?', [$sub['id']]);
            } elseif ($code >= 200 && $code < 300) {
                q('UPDATE ' . t('push_subs') . ' SET fails = 0 WHERE id = ?', [$sub['id']]);
            } else {
                q('UPDATE ' . t('push_subs') . ' SET fails = fails + 1 WHERE id = ?', [$sub['id']]);
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
    }
    q('DELETE FROM ' . t('push_subs') . ' WHERE fails >= 10');
}
