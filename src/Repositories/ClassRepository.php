<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ClassRepository
{
    public function all(?int $bureauId = null, bool $activeOnly = false): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT c.*, b.name AS bureau_name, b.code AS bureau_code,
                    (SELECT COUNT(*) FROM materials m WHERE m.class_id = c.id) AS material_count,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = c.id) AS enrolled_count
                FROM classes c
                JOIN bureaus b ON b.id = c.bureau_id';

        $where = [];
        $params = [];
        if ($bureauId !== null) {
            $where[] = 'c.bureau_id = ?';
            $params[] = $bureauId;
        }
        if ($activeOnly) {
            $where[] = 'c.is_active = ' . Database::trueLiteral();
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.code ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT c.*, b.name AS bureau_name, b.code AS bureau_code
             FROM classes c
             JOIN bureaus b ON b.id = c.bureau_id
             WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO classes (bureau_id, code, name, semester, credits, capacity, description, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            strtoupper(trim((string) $data['code'])),
            trim((string) $data['name']),
            trim((string) ($data['semester'] ?? 'Ganjil 2026/2027')),
            max(1, (int) ($data['credits'] ?? 3)),
            max(1, (int) ($data['capacity'] ?? 40)),
            trim((string) ($data['description'] ?? '')),
            Database::boolParam((bool) ($data['is_active'] ?? true)),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE classes
             SET bureau_id = ?, code = ?, name = ?, semester = ?, credits = ?, capacity = ?, description = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            strtoupper(trim((string) $data['code'])),
            trim((string) $data['name']),
            trim((string) ($data['semester'] ?? 'Ganjil 2026/2027')),
            max(1, (int) ($data['credits'] ?? 3)),
            max(1, (int) ($data['capacity'] ?? 40)),
            trim((string) ($data['description'] ?? '')),
            Database::boolParam((bool) ($data['is_active'] ?? true)),
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM classes WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function enrolledClassIds(int $userId): array
    {
        $stmt = Database::connection()->prepare('SELECT class_id FROM enrollments WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_map(static fn($r) => (int) $r['class_id'], $stmt->fetchAll());
    }

    public function toggleEnrollment(int $userId, int $classId): bool
    {
        $pdo = Database::connection();
        $check = $pdo->prepare('SELECT id FROM enrollments WHERE user_id = ? AND class_id = ?');
        $check->execute([$userId, $classId]);
        $existing = $check->fetch();

        if ($existing) {
            $del = $pdo->prepare('DELETE FROM enrollments WHERE id = ?');
            $del->execute([(int) $existing['id']]);
            return false;
        }

        $ins = $pdo->prepare('INSERT INTO enrollments (user_id, class_id) VALUES (?, ?)');
        $ins->execute([$userId, $classId]);
        return true;
    }
}
