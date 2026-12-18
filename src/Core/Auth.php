<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepository;

final class Auth
{
    public static function webUser(): ?array
    {
        $uid = Session::get('user_id');
        if (!$uid) {
            return null;
        }

        $user = (new UserRepository())->findById((int) $uid);
        if (!$user || !(bool) $user['is_active'] || $user['role'] !== 'user') {
            return null;
        }

        return $user;
    }

    public static function webAdmin(): ?array
    {
        $aid = Session::get('admin_id');
        if (!$aid) {
            return null;
        }

        $admin = (new UserRepository())->findById((int) $aid);
        if (!$admin || !(bool) $admin['is_active'] || !in_array($admin['role'], ['super_admin', 'bureau_admin'], true)) {
            return null;
        }

        return $admin;
    }

    public static function apiUser(Request $request): ?array
    {
        $token = $request->bearerToken();
        if ($token === null) {
            return null;
        }

        $claims = Jwt::decode($token);
        if ($claims === null || empty($claims['sub'])) {
            return null;
        }

        $user = (new UserRepository())->findById((int) $claims['sub']);
        if (!$user || !(bool) $user['is_active']) {
            return null;
        }

        return $user;
    }

    public static function isSuperAdmin(array $admin): bool
    {
        return ($admin['role'] ?? '') === 'super_admin';
    }

    public static function isAdmin(array $user): bool
    {
        return in_array($user['role'] ?? '', ['super_admin', 'bureau_admin'], true);
    }

    public static function can(array $admin, string $action): bool
    {
        if (self::isSuperAdmin($admin)) {
            return true;
        }
        if (($admin['role'] ?? '') !== 'bureau_admin') {
            return false;
        }

        return match ($action) {
            'create' => (bool) ($admin['can_create'] ?? false),
            'update' => (bool) ($admin['can_update'] ?? false),
            'delete' => (bool) ($admin['can_delete'] ?? false),
            default => false,
        };
    }

    public static function canAccessBureau(array $admin, int $bureauId): bool
    {
        if (self::isSuperAdmin($admin)) {
            return true;
        }
        return (int) ($admin['bureau_id'] ?? 0) === $bureauId;
    }
}
