<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;

class WebPushService
{
    /**
     * Ensure VAPID ECDSA P-256 keypair exists in settings and return it.
     *
     * @return array{public_key: string, private_key_pem: string, subject: string}
     */
    public function ensureVapidKeys(): array
    {
        $publicKey = (string) Setting::getValue('vapid_public_key', '');
        $privateKeyPem = (string) Setting::getValue('vapid_private_key_pem', '');
        $subject = (string) Setting::getValue('vapid_subject', 'mailto:admin@sekolah.local');

        if ($publicKey !== '' && $privateKeyPem !== '') {
            return [
                'public_key' => $publicKey,
                'private_key_pem' => $privateKeyPem,
                'subject' => $subject,
            ];
        }

        $key = $this->generateEcKeyPair();
        if (! $key) {
            throw new \RuntimeException('Gagal membuat kunci VAPID ECDSA P-256.');
        }

        $details = openssl_pkey_get_details($key);
        $x = str_pad($details['ec']['x'] ?? '', 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'] ?? '', 32, "\x00", STR_PAD_LEFT);
        $publicKey = $this->base64UrlEncode("\x04".$x.$y);

        $exportedPem = '';
        openssl_pkey_export($key, $exportedPem, null, $this->openSslOptions());

        Setting::setValue('vapid_public_key', $publicKey);
        Setting::setValue('vapid_private_key_pem', $exportedPem);
        Setting::setValue('vapid_subject', $subject);

        return [
            'public_key' => $publicKey,
            'private_key_pem' => $exportedPem,
            'subject' => $subject,
        ];
    }

    public function publicKey(): string
    {
        return $this->ensureVapidKeys()['public_key'];
    }

    /**
     * Send a Web Push notification payload to all active subscriptions of a user.
     *
     * @param  array{title: string, body: string, url?: string, tag?: string}  $payload
     */
    public function sendToUser(User $user, array $payload): int
    {
        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $vapid = $this->ensureVapidKeys();
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $sent = 0;

        foreach ($subscriptions as $sub) {
            if ($this->sendToSubscription($sub, $jsonPayload, $vapid)) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * @param  array{public_key: string, private_key_pem: string, subject: string}  $vapid
     */
    public function sendToSubscription(PushSubscription $subscription, string $jsonPayload, array $vapid): bool
    {
        $encrypted = $this->encryptPayload(
            $jsonPayload,
            $subscription->public_key,
            $subscription->auth_token
        );

        if ($encrypted === null) {
            return false;
        }

        $authHeader = $this->buildVapidAuthorizationHeader(
            $subscription->endpoint,
            $vapid['public_key'],
            $vapid['private_key_pem'],
            $vapid['subject']
        );

        $response = Http::timeout(8)
            ->withHeaders([
                'Authorization' => $authHeader,
                'TTL' => '300',
                'Urgency' => 'high',
                'Content-Encoding' => 'aes128gcm',
            ])
            ->withBody($encrypted, 'application/octet-stream')
            ->post($subscription->endpoint);

        if (in_array($response->status(), [404, 410], true)) {
            $subscription->delete();

            return false;
        }

        return $response->successful();
    }

    /**
     * Encrypt a Web Push payload according to RFC 8291 (aes128gcm).
     */
    public function encryptPayload(string $payload, string $userPublicKeyB64, string $userAuthB64): ?string
    {
        $userPublicKey = $this->base64UrlDecode($userPublicKeyB64);
        $userAuth = $this->base64UrlDecode($userAuthB64);

        if (strlen($userPublicKey) !== 65 || strlen($userAuth) !== 16) {
            return null;
        }

        $localKey = $this->generateEcKeyPair();
        if (! $localKey) {
            return null;
        }

        $localDetails = openssl_pkey_get_details($localKey);
        $lx = str_pad($localDetails['ec']['x'] ?? '', 32, "\x00", STR_PAD_LEFT);
        $ly = str_pad($localDetails['ec']['y'] ?? '', 32, "\x00", STR_PAD_LEFT);
        $localPublicKey = "\x04".$lx.$ly;

        $peerPem = $this->rawPublicKeyToPem($userPublicKey);
        $peerKey = openssl_pkey_get_public($peerPem);
        if (! $peerKey) {
            return null;
        }

        $sharedSecret = openssl_pkey_derive($peerKey, $localKey, 32);
        if ($sharedSecret === false) {
            return null;
        }

        $salt = random_bytes(16);
        $ikm = hash_hkdf('sha256', $sharedSecret, 32, "WebPush: info\x00".$userPublicKey.$localPublicKey, $userAuth);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        $tag = '';
        $ciphertext = openssl_encrypt($payload."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($ciphertext === false) {
            return null;
        }

        return $salt.pack('N', 4096).chr(strlen($localPublicKey)).$localPublicKey.$ciphertext.$tag;
    }

    public function buildVapidAuthorizationHeader(
        string $endpoint,
        string $publicKeyB64,
        string $privateKeyPem,
        string $subject,
    ): string {
        $parsed = parse_url($endpoint);
        $aud = ($parsed['scheme'] ?? 'https').'://'.($parsed['host'] ?? '');
        if (! empty($parsed['port'])) {
            $aud .= ':'.$parsed['port'];
        }

        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_THROW_ON_ERROR));
        $claims = $this->base64UrlEncode(json_encode([
            'aud' => $aud,
            'exp' => time() + 43200,
            'sub' => $subject,
        ], JSON_THROW_ON_ERROR));

        $signingInput = $header.'.'.$claims;
        $privateKey = openssl_pkey_get_private($privateKeyPem);
        $derSignature = '';

        if ($privateKey) {
            openssl_sign($signingInput, $derSignature, $privateKey, OPENSSL_ALGO_SHA256);
        }

        $rawSignature = $this->derToRawSignature($derSignature);
        $jwt = $signingInput.'.'.$this->base64UrlEncode($rawSignature);

        return "vapid t={$jwt}, k={$publicKeyB64}";
    }

    private function generateEcKeyPair(): OpenSSLAsymmetricKey|false
    {
        return openssl_pkey_new(array_merge([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ], $this->openSslOptions()));
    }

    /**
     * @return array<string, string>
     */
    private function openSslOptions(): array
    {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'openssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return ['config' => $path];
            }
        }

        return [];
    }

    private function rawPublicKeyToPem(string $rawKey): string
    {
        $asn1Header = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
        $der = $asn1Header.$rawKey;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function derToRawSignature(string $der): string
    {
        if (strlen($der) < 8 || ord($der[0]) !== 0x30) {
            return str_repeat("\x00", 64);
        }

        $offset = 2;
        if (ord($der[1]) > 0x80) {
            $offset += ord($der[1]) - 0x80;
        }

        if (ord($der[$offset]) !== 0x02) {
            return str_repeat("\x00", 64);
        }
        $rLen = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLen);
        $offset += 2 + $rLen;

        if (ord($der[$offset]) !== 0x02) {
            return str_repeat("\x00", 64);
        }
        $sLen = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return substr($r, -32).substr($s, -32);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
