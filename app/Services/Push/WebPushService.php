<?php

namespace App\Services\Push;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class WebPushService
{
    private Client $http;
    private string $publicKey;
    private string $privateKey;
    private string $subject;

    public function __construct(string $publicKey, string $privateKey, string $subject)
    {
        $this->publicKey = trim($publicKey);
        $this->privateKey = trim($privateKey);
        $this->subject = trim($subject);
        $this->http = new Client([
            'timeout' => 15,
            'http_errors' => false,
        ]);
    }

    /**
     * Envía una notificación Web Push (RFC 8291 aes128gcm + RFC 8292 VAPID).
     *
     * @return array{success: bool, status: int, expired: bool, error: ?string}
     */
    public function send(
        string $endpoint,
        string $userPublicKeyBase64Url,
        string $userAuthTokenBase64Url,
        string $payload
    ): array {
        try {
            $body = $this->encryptPayload($payload, $userPublicKeyBase64Url, $userAuthTokenBase64Url);
            $jwt = $this->createVapidJwt($endpoint);

            $response = $this->http->post($endpoint, [
                'headers' => [
                    'Authorization' => 'vapid t=' . $jwt . ', k=' . $this->publicKey,
                    'Content-Encoding' => 'aes128gcm',
                    'Content-Type' => 'application/octet-stream',
                    'TTL' => '3600',
                    'Urgency' => 'high',
                ],
                'body' => $body,
            ]);

            $status = $response->getStatusCode();
            $success = $status >= 200 && $status < 300;
            $expired = in_array($status, [404, 410], true);

            return [
                'success' => $success,
                'status' => $status,
                'expired' => $expired,
                'error' => $success ? null : ('HTTP ' . $status . ': ' . (string) $response->getBody()),
            ];
        } catch (\Throwable $e) {
            Log::warning('WebPushService send error: ' . $e->getMessage());
            return [
                'success' => false,
                'status' => 0,
                'expired' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function createVapidJwt(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        $audience = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
        if (!empty($parts['port'])) {
            $audience .= ':' . $parts['port'];
        }

        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = $this->base64UrlEncode(json_encode([
            'aud' => $audience,
            'exp' => time() + 43200,
            'sub' => $this->subject,
        ]));

        $signingInput = $header . '.' . $claims;
        $pem = $this->buildVapidPrivatePem();

        $derSignature = '';
        if (!openssl_sign($signingInput, $derSignature, $pem, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('No se pudo firmar el JWT VAPID con OpenSSL.');
        }

        $rawSignature = $this->derSignatureToRaw($derSignature);
        return $signingInput . '.' . $this->base64UrlEncode($rawSignature);
    }

    private function encryptPayload(string $payload, string $userPublicKeyB64, string $userAuthB64): string
    {
        $uaPub = $this->base64UrlDecode($userPublicKeyB64);
        $authSecret = $this->base64UrlDecode($userAuthB64);

        if (strlen($uaPub) !== 65 || strlen($authSecret) < 16) {
            throw new \InvalidArgumentException('Claves de suscripción del navegador no válidas.');
        }

        $localKey = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if (!$localKey) {
            throw new \RuntimeException('No se pudo generar la clave efímera ECDH.');
        }

        $details = openssl_pkey_get_details($localKey);
        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $localPub = "\x04" . $x . $y;

        $uaPubPem = $this->publicKeyToPem($uaPub);
        $sharedSecret = openssl_pkey_derive($uaPubPem, $localKey, 32);
        if ($sharedSecret === false) {
            throw new \RuntimeException('Error calculando el secreto compartido ECDH.');
        }
        $sharedSecret = str_pad($sharedSecret, 32, "\x00", STR_PAD_LEFT);

        $salt = random_bytes(16);

        $infoKey = "WebPush: info\x00" . $uaPub . $localPub;
        $ikm = hash_hkdf('sha256', $sharedSecret, 32, $infoKey, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        $tag = '';
        $ciphertext = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ciphertext === false) {
            throw new \RuntimeException('Error cifrando el payload con AES-128-GCM.');
        }

        $recordSize = pack('N', 4096);
        $keyIdLen = chr(strlen($localPub));

        return $salt . $recordSize . $keyIdLen . $localPub . $ciphertext . $tag;
    }

    private function buildVapidPrivatePem(): string
    {
        $priv = str_pad($this->base64UrlDecode($this->privateKey), 32, "\x00", STR_PAD_LEFT);
        $pub = $this->base64UrlDecode($this->publicKey);

        if (strlen($priv) !== 32 || strlen($pub) !== 65) {
            throw new \RuntimeException('Formato de claves VAPID inválido.');
        }

        $ver = "\x02\x01\x01";
        $privPart = "\x04\x20" . $priv;
        $oidPart = "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $pubPart = "\xa1\x44\x03\x42\x00" . $pub;

        $body = $ver . $privPart . $oidPart . $pubPart;
        $der = "\x30" . chr(strlen($body)) . $body;

        return "-----BEGIN EC PRIVATE KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END EC PRIVATE KEY-----\n";
    }

    private function publicKeyToPem(string $rawUncompressedKey): string
    {
        $algId = "\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
        $bitString = "\x03\x42\x00" . $rawUncompressedKey;
        $der = "\x30\x59" . $algId . $bitString;

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function derSignatureToRaw(string $der): string
    {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            throw new \RuntimeException('Firma DER inválida.');
        }
        $offset++; // longitud total

        if (ord($der[$offset++]) !== 0x02) {
            throw new \RuntimeException('Componente R inválido en firma DER.');
        }
        $rLen = ord($der[$offset++]);
        $r = substr($der, $offset, $rLen);
        $offset += $rLen;

        if (ord($der[$offset++]) !== 0x02) {
            throw new \RuntimeException('Componente S inválido en firma DER.');
        }
        $sLen = ord($der[$offset++]);
        $s = substr($der, $offset, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return substr($r, -32) . substr($s, -32);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
