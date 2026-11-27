<?php
// api/helpers/jwt.php - Standalone JWT Encoder & Decoder (HMAC SHA-256)

class JWT {
    private static string $secretKey = 'ibikosgoro1957_super_secret_jwt_key_2026_mpsi';
    private static int $expiryHours = 72;

    public static function setSecret(string $secret): void {
        if ($secret !== '') {
            self::$secretKey = $secret;
        }
    }

    public static function setExpiryHours(int $hours): void {
        if ($hours > 0) {
            self::$expiryHours = $hours;
        }
    }

    private static function base64UrlEncode(string $data): string {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    private static function base64UrlDecode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
    }

    public static function encode(array $payload, ?int $expiryHours = null): string {
        $ttl = $expiryHours ?? self::$expiryHours;
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload['iat'] = time();
        $payload['exp'] = time() + ($ttl * 3600);
        $payloadJson = json_encode($payload);

        $base64Header = self::base64UrlEncode($header);
        $base64Payload = self::base64UrlEncode($payloadJson);

        $signature = hash_hmac('sha256', "$base64Header.$base64Payload", self::$secretKey, true);
        $base64Signature = self::base64UrlEncode($signature);

        return "$base64Header.$base64Payload.$base64Signature";
    }

    public static function decode(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$base64Header, $base64Payload, $base64Signature] = $parts;

        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "$base64Header.$base64Payload", self::$secretKey, true));
        if (!hash_equals($expectedSig, $base64Signature)) {
            return null; // Invalid signature
        }

        $payload = json_decode(self::base64UrlDecode($base64Payload), true);
        if (!$payload || !isset($payload['exp'])) {
            return null;
        }

        if (time() > $payload['exp']) {
            return null; // Expired token
        }

        return $payload;
    }
}

