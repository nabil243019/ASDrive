<?php

namespace Tests\Unit;

use App\Services\WebPush\WebPushCrypto as C;
use PHPUnit\Framework\TestCase;

class WebPushCryptoTest extends TestCase
{
    /** Vektor uji Lampiran A RFC 8291. */
    public function test_enkripsi_cocok_dengan_vektor_rfc_8291(): void
    {
        $as = ['private' => C::b64uDecode('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw'), 'public' => C::b64uDecode('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8')];
        $body = C::encrypt(
            'When I grow up, I want to be a watermelon',
            C::b64uDecode('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4'),
            C::b64uDecode('BTBZMqHH6r4Tts7J_aSIgg'),
            $as,
            C::b64uDecode('DGv6ra1nlYgDCS1FRnbzlw'),
        );

        $this->assertSame(
            'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A'
            .'_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN',
            C::b64uEncode($body)
        );
    }

    /** Sisi penerima (peramban) ditiru untuk membuktikan hasil enkripsi dapat didekripsi. */
    public function test_enkripsi_acak_dapat_didekripsi_oleh_penerima(): void
    {
        $ua = C::generateKeyPair();
        $auth = random_bytes(16);
        $plain = json_encode(['title' => 'Permintaan baru', 'body' => 'Budi mengajukan Avanza — ✓']);

        $body = C::encrypt($plain, $ua['public'], $auth);

        $salt = substr($body, 0, 16);
        $this->assertSame(4096, unpack('N', substr($body, 16, 4))[1]);
        $this->assertSame(65, ord($body[20]));
        $asPub = substr($body, 21, 65);
        $cipher = substr($body, 86, -16);
        $tag = substr($body, -16);

        $ref = new \ReflectionClass(C::class);
        $priv = $ref->getMethod('privateKey');
        $priv->setAccessible(true);
        $pub = $ref->getMethod('publicKey');
        $pub->setAccessible(true);
        $secret = openssl_pkey_derive($pub->invoke(null, $asPub), $priv->invoke(null, $ua['private'], $ua['public']), 32);
        $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\0".$ua['public'].$asPub, $auth);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $out = openssl_decrypt($cipher, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        $this->assertSame($plain."\x02", $out);
    }

    public function test_jwt_vapid_dapat_diverifikasi_dengan_kunci_publik(): void
    {
        $k = C::generateKeyPair();
        $jwt = C::vapidJwt('https://push.example.test', 'mailto:admin@example.test', $k['private'], $k['public'], 2000000000);
        [$h, $c, $sig] = explode('.', $jwt);

        $this->assertSame('{"typ":"JWT","alg":"ES256"}', C::b64uDecode($h));
        $claims = json_decode(C::b64uDecode($c), true);
        $this->assertSame('https://push.example.test', $claims['aud']);
        $this->assertSame(64, strlen(C::b64uDecode($sig)));

        // Ubah r||s kembali ke DER lalu verifikasi dengan openssl.
        $raw = C::b64uDecode($sig);
        $int = function (string $b) {
            $b = ltrim($b, "\0");
            if ($b === '' || ord($b[0]) & 0x80) {
                $b = "\0".$b;
            }

            return "\x02".chr(strlen($b)).$b;
        };
        $seq = $int(substr($raw, 0, 32)).$int(substr($raw, 32));
        $der = "\x30".chr(strlen($seq)).$seq;

        $ref = new \ReflectionMethod(C::class, 'publicKey');
        $ref->setAccessible(true);
        $this->assertSame(1, openssl_verify($h.'.'.$c, $der, $ref->invoke(null, $k['public']), OPENSSL_ALGO_SHA256));
    }

    public function test_muatan_terlalu_besar_dan_kunci_salah_ditolak(): void
    {
        $ua = C::generateKeyPair();
        $this->expectException(\RuntimeException::class);
        C::encrypt(str_repeat('x', 4000), $ua['public'], random_bytes(16));
    }

    public function test_kunci_langganan_tidak_valid_ditolak(): void
    {
        $this->expectException(\RuntimeException::class);
        C::encrypt('x', 'bukan-kunci', random_bytes(16));
    }
}
