<?php
declare(strict_types=1);

namespace App\Core;

final class Jwt
{
    public static function encode(array $claims, int $ttlSeconds = 604800): string
    {
        $header = self::b64Encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $now = time();
        $claims['iat'] = $now;
        $claims['exp'] = $now + $ttlSeconds;

        $payload = self::b64Encode(json_encode($claims, JSON_UNESCAPED_UNICODE));
        $signature = self::b64Encode(hash_hmac('sha256', "{$header}.{$payload}", Config::appSecret(), true));

        return "{$header}.{$payload}.{$signature}";
    }

    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $sig] = $parts;
        $expected = self::b64Encode(hash_hmac('sha256', "{$header}.{$payload}", Config::appSecret(), true));

        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $claims = json_decode(self::b64Decode($payload), true);
        if (!is_array($claims)) {
            return null;
        }

        if (($claims['exp'] ?? 0) < time()) {
            return null;
        }

        return $claims;
    }

    private static function b64Encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64Decode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
