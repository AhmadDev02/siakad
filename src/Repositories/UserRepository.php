<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT u.*, b.name AS bureau_name, b.code AS bureau_code
             FROM users u
             LEFT JOIN bureaus b ON b.id = u.bureau_id
             WHERE u.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT u.*, b.name AS bureau_name, b.code AS bureau_code
             FROM users u
             LEFT JOIN bureaus b ON b.id = u.bureau_id
             WHERE LOWER(u.email) = LOWER(?)'
        );
        $stmt->execute([trim($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listAdmins(): array
    {
        return Database::connection()->query(
            "SELECT u.id, u.full_name, u.email, u.role, u.bureau_id, u.can_create, u.can_update, u.can_delete, u.is_active, u.nim_nidn, u.created_at,
                    b.name AS bureau_name, b.code AS bureau_code
             FROM users u
             LEFT JOIN bureaus b ON b.id = u.bureau_id
             WHERE u.role IN ('super_admin', 'bureau_admin')
             ORDER BY CASE WHEN u.role = 'super_admin' THEN 0 ELSE 1 END, u.id ASC"
        )->fetchAll();
    }

    public function listAllUsers(): array
    {
        return Database::connection()->query(
            'SELECT u.id, u.full_name, u.email, u.role, u.bureau_id, u.can_create, u.can_update, u.can_delete, u.is_active, u.nim_nidn, u.created_at,
                    b.name AS bureau_name
             FROM users u
             LEFT JOIN bureaus b ON b.id = u.bureau_id
             ORDER BY u.id DESC'
        )->fetchAll();
    }

    public function createUser(array $data): int
    {
        $pdo = Database::connection();
        $role = (string) ($data['role'] ?? 'user');
        $isSuper = $role === 'super_admin';

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, bureau_id, can_create, can_update, can_delete, is_active, nim_nidn)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string) $data['full_name']),
            strtolower(trim((string) $data['email'])),
            password_hash((string) $data['password'], PASSWORD_BCRYPT),
            $role,
            $role === 'bureau_admin' && !empty($data['bureau_id']) ? (int) $data['bureau_id'] : null,
            Database::boolParam($isSuper || (bool) ($data['can_create'] ?? false)),
            Database::boolParam($isSuper || (bool) ($data['can_update'] ?? false)),
            Database::boolParam($isSuper || (bool) ($data['can_delete'] ?? false)),
            Database::boolParam((bool) ($data['is_active'] ?? true)),
            trim((string) ($data['nim_nidn'] ?? '')) ?: null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function updatePermissions(int $userId, array $data): void
    {
        $role = (string) $data['role'];
        $isSuper = $role === 'super_admin';
        $isBureau = $role === 'bureau_admin';

        $stmt = Database::connection()->prepare(
            'UPDATE users
             SET role = ?, bureau_id = ?, can_create = ?, can_update = ?, can_delete = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            $role,
            $isBureau && !empty($data['bureau_id']) ? (int) $data['bureau_id'] : null,
            Database::boolParam($isSuper || ($isBureau && (bool) ($data['can_create'] ?? false))),
            Database::boolParam($isSuper || ($isBureau && (bool) ($data['can_update'] ?? false))),
            Database::boolParam($isSuper || ($isBureau && (bool) ($data['can_delete'] ?? false))),
            Database::boolParam((bool) ($data['is_active'] ?? true)),
            $userId,
        ]);
    }
}
