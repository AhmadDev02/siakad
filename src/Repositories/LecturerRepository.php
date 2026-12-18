<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class LecturerRepository
{
    public function all(?int $bureauId = null): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT l.*, b.name AS bureau_name, b.code AS bureau_code
                FROM lecturers l
                JOIN bureaus b ON b.id = l.bureau_id';
        $params = [];
        if ($bureauId !== null) {
            $sql .= ' WHERE l.bureau_id = ?';
            $params[] = $bureauId;
        }
        $sql .= ' ORDER BY l.full_name ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.*, b.name AS bureau_name
             FROM lecturers l
             JOIN bureaus b ON b.id = l.bureau_id
             WHERE l.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO lecturers (bureau_id, nidn, full_name, email, expertise, phone, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            trim((string) $data['nidn']),
            trim((string) $data['full_name']),
            trim((string) ($data['email'] ?? '')) ?: null,
            trim((string) ($data['expertise'] ?? '')),
            trim((string) ($data['phone'] ?? '')),
            Database::boolParam((bool) ($data['is_active'] ?? true)),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE lecturers
             SET bureau_id = ?, nidn = ?, full_name = ?, email = ?, expertise = ?, phone = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            trim((string) $data['nidn']),
            trim((string) $data['full_name']),
            trim((string) ($data['email'] ?? '')) ?: null,
            trim((string) ($data['expertise'] ?? '')),
            trim((string) ($data['phone'] ?? '')),
            Database::boolParam((bool) ($data['is_active'] ?? true)),
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM lecturers WHERE id = ?');
        $stmt->execute([$id]);
    }
}
