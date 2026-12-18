<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class MaterialRepository
{
    public function all(?int $bureauId = null, ?int $classId = null): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT m.*, c.code AS class_code, c.name AS class_name, b.name AS bureau_name, u.full_name AS author_name
                FROM materials m
                JOIN classes c ON c.id = m.class_id
                JOIN bureaus b ON b.id = m.bureau_id
                LEFT JOIN users u ON u.id = m.published_by';

        $where = [];
        $params = [];
        if ($bureauId !== null) {
            $where[] = 'm.bureau_id = ?';
            $params[] = $bureauId;
        }
        if ($classId !== null) {
            $where[] = 'm.class_id = ?';
            $params[] = $classId;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.code ASC, m.meeting_number ASC, m.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT m.*, c.code AS class_code, c.name AS class_name, b.name AS bureau_name
             FROM materials m
             JOIN classes c ON c.id = m.class_id
             JOIN bureaus b ON b.id = m.bureau_id
             WHERE m.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO materials (bureau_id, class_id, title, meeting_number, summary, resource_url, published_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            (int) $data['class_id'],
            trim((string) $data['title']),
            max(1, (int) ($data['meeting_number'] ?? 1)),
            trim((string) ($data['summary'] ?? '')),
            trim((string) ($data['resource_url'] ?? '')),
            !empty($data['published_by']) ? (int) $data['published_by'] : null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE materials
             SET bureau_id = ?, class_id = ?, title = ?, meeting_number = ?, summary = ?, resource_url = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            (int) $data['class_id'],
            trim((string) $data['title']),
            max(1, (int) ($data['meeting_number'] ?? 1)),
            trim((string) ($data['summary'] ?? '')),
            trim((string) ($data['resource_url'] ?? '')),
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM materials WHERE id = ?');
        $stmt->execute([$id]);
    }
}
