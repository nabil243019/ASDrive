<?php

namespace App\Services\WebPush;

use RuntimeException;

/**
 * Enkripsi Web Push (RFC 8291, aes128gcm / RFC 8188) dan tanda tangan VAPID (RFC 8292, ES256)
 * memakai ekstensi openssl bawaan PHP — tanpa paket tambahan.
 * Diuji terhadap vektor uji Lampiran A RFC 8291 (lihat tests/Unit/WebPushCryptoTest.php).
 */
final class WebPushCrypto
{
    private const SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';
    private const PRIV_PREFIX = '30770201010420';
    private const PRIV_MID = 'a00a06082a8648ce3d030107a144034200';

    public static function b64uEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function b64uDecode(string $s): string
    {
        $r = base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4), true);
        if ($r === false) {
            throw new RuntimeException('Base64url tidak valid.');
        }

        return $r;
    }

    /** @return array{private: string, public: string}  d (32 byte) dan titik tak terkompresi (65 byte) */
    public static function generateKeyPair(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (! $key) {
            throw new RuntimeException('Gagal membuat kunci EC (openssl).');
        }
        $ec = openssl_pkey_get_details($key)['ec'];

        return [
            'private' => str_pad($ec['d'], 32, "\0", STR_PAD_LEFT),
            'public' => "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT),
        ];
    }

    /** @return \OpenSSLAsymmetricKey */
    private static function privateKey(string $d, string $publicPoint)
    {
        $pem = self::pem('EC PRIVATE KEY', hex2bin(self::PRIV_PREFIX).$d.hex2bin(self::PRIV_MID).$publicPoint);
        $k = openssl_pkey_get_private($pem);
        if (! $k) {
            throw new RuntimeException('Kunci privat EC tidak valid.');
        }

        return $k;
    }

    private static function publicKey(string $point)
    {
        $k = openssl_pkey_get_public(self::pem('PUBLIC KEY', hex2bin(self::SPKI_PREFIX).$point));
        if (! $k) {
            throw new RuntimeException('Kunci publik penerima tidak valid.');
        }

        return $k;
    }

    private static function pem(string $label, string $der): string
    {
        return "-----BEGIN {$label}-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END {$label}-----\n";
    }

    /**
     * Enkripsi payload untuk satu langganan.
     *
     * @param  string  $uaPublic  p256dh (65 byte)
     * @param  string  $authSecret  16 byte
     * @param  array{private: string, public: string}|null  $asKeys  hanya untuk pengujian (kunci server tetap)
     * @param  string|null  $salt  hanya untuk pengujian
     * @return string badan HTTP (header RFC 8188 + ciphertext)
     */
    public static function encrypt(string $plaintext, string $uaPublic, string $authSecret, ?array $asKeys = null, ?string $salt = null): string
    {
        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || strlen($authSecret) < 16) {
            throw new RuntimeException('Kunci langganan tidak valid.');
        }
        if (strlen($plaintext) > 3993) { // 4096 - 86 (header) - 17 (pad+tag)
            throw new RuntimeException('Muatan notifikasi terlalu besar.');
        }

        $as = $asKeys ?? self::generateKeyPair();
        $salt ??= random_bytes(16);

        $secret = openssl_pkey_derive(self::publicKey($uaPublic), self::privateKey($as['private'], $as['public']), 32);
        if ($secret === false) {
            throw new RuntimeException('Gagal menurunkan rahasia ECDH.');
        }

        $keyInfo = "WebPush: info\0".$uaPublic.$as['public'];
        $ikm = hash_hkdf('sha256', $secret, 32, $keyInfo, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $tag = '';
        $cipher = openssl_encrypt($plaintext."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('Enkripsi AES-GCM gagal.');
        }

        return $salt.pack('N', 4096).chr(65).$as['public'].$cipher.$tag;
    }

    /** JWT VAPID ber-tanda-tangan ES256. */
    public static function vapidJwt(string $audience, string $subject, string $privateD, string $publicPoint, ?int $exp = null): string
    {
        $head = self::b64uEncode('{"typ":"JWT","alg":"ES256"}');
        $claims = self::b64uEncode(json_encode(['aud' => $audience, 'exp' => $exp ?? time() + 12 * 3600, 'sub' => $subject], JSON_UNESCAPED_SLASHES));
        $input = $head.'.'.$claims;

        if (! openssl_sign($input, $der, self::privateKey($privateD, $publicPoint), OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Penandatanganan VAPID gagal.');
        }

        return $input.'.'.self::b64uEncode(self::derToRaw($der));
    }

    /** ECDSA DER (SEQUENCE{INTEGER r, INTEGER s}) -> r||s 64 byte. */
    public static function derToRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7F;
        }
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            if (ord($der[$pos]) !== 0x02) {
                throw new RuntimeException('Format tanda tangan DER tidak dikenali.');
            }
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $pos += 2 + $len;
            $parts[] = str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
        }

        return $parts[0].$parts[1];
    }
}
