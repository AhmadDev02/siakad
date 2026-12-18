<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    public static function appName(): string
    {
        return Env::get('APP_NAME', 'SIAKAD');
    }

    public static function institutionName(): string
    {
        return Env::get('APP_INSTITUTION', 'Institusi Akademik [Atur di Pengaturan]');
    }

    public static function appEnv(): string
    {
        return Env::get('APP_ENV', 'local');
    }

    public static function isLocal(): bool
    {
        return self::appEnv() === 'local';
    }

    public static function appSecret(): string
    {
        return Env::get('APP_SECRET', 'siakad-local-dev-secret-change-in-production-2026');
    }

    public static function basePath(string $sub = ''): string
    {
        $root = dirname(__DIR__, 2);
        return $sub === '' ? $root : $root . '/' . ltrim($sub, '/');
    }
}
