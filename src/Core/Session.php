<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const COOKIE_NAME = 'siakad_session';
    private const FLASH_COOKIE = 'siakad_flash';
    private static ?array $data = null;
    private static ?array $flashRead = null;

    private static function load(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $raw = $_COOKIE[self::COOKIE_NAME] ?? '';
        if ($raw === '' || !str_contains($raw, '.')) {
            self::$data = ['csrf' => bin2hex(random_bytes(16))];
            self::persist();
            return self::$data;
        }

        [$payloadB64, $sigB64] = explode('.', $raw, 2);
        $expected = self::sign($payloadB64);
        if (!hash_equals($expected, $sigB64)) {
            self::$data = ['csrf' => bin2hex(random_bytes(16))];
            self::persist();
            return self::$data;
        }

        $decoded = json_decode(self::b64Decode($payloadB64), true);
        if (!is_array($decoded) || (($decoded['exp'] ?? 0) < time())) {
            self::$data = ['csrf' => bin2hex(random_bytes(16))];
            self::persist();
            return self::$data;
        }

        self::$data = $decoded;
        return self::$data;
    }

    private static function persist(): void
    {
        $payload = self::$data ?? [];
        $payload['exp'] = time() + 86400 * 7;
        $encoded = self::b64Encode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $sig = self::sign($encoded);
        $value = $encoded . '.' . $sig;

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(self::COOKIE_NAME, $value, [
            'expires' => time() + 86400 * 7,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $data = self::load();
        return $data[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::load();
        self::$data[$key] = $value;
        self::persist();
    }

    public static function forget(string $key): void
    {
        self::load();
        unset(self::$data[$key]);
        self::persist();
    }

    public static function csrfToken(): string
    {
        $token = (string) self::get('csrf', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(16));
            self::set('csrf', $token);
        }
        return $token;
    }

    public static function verifyCsrf(?string $token): bool
    {
        $stored = self::csrfToken();
        return is_string($token) && $token !== '' && hash_equals($stored, $token);
    }

    public static function flash(string $type, string $message): void
    {
        $payload = self::b64Encode(json_encode(['type' => $type, 'message' => $message], JSON_UNESCAPED_UNICODE));
        $sig = self::sign($payload);
        setcookie(self::FLASH_COOKIE, $payload . '.' . $sig, [
            'expires' => time() + 120,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function pullFlash(): ?array
    {
        if (self::$flashRead !== null) {
            return self::$flashRead;
        }

        $raw = $_COOKIE[self::FLASH_COOKIE] ?? '';
        if ($raw === '' || !str_contains($raw, '.')) {
            return null;
        }

        setcookie(self::FLASH_COOKIE, '', ['expires' => time() - 3600, 'path' => '/']);
        unset($_COOKIE[self::FLASH_COOKIE]);

        [$payload, $sig] = explode('.', $raw, 2);
        if (!hash_equals(self::sign($payload), $sig)) {
            return null;
        }

        $decoded = json_decode(self::b64Decode($payload), true);
        if (!is_array($decoded)) {
            return null;
        }

        self::$flashRead = $decoded;
        return $decoded;
    }

    private static function sign(string $data): string
    {
        return self::b64Encode(hash_hmac('sha256', $data, Config::appSecret(), true));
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
