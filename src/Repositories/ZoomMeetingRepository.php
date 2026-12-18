<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ZoomMeetingRepository
{
    public function all(?int $bureauId = null): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT z.*, c.code AS class_code, c.name AS class_name, b.name AS bureau_name, u.full_name AS creator_name
                FROM zoom_meetings z
                LEFT JOIN classes c ON c.id = z.class_id
                JOIN bureaus b ON b.id = z.bureau_id
                LEFT JOIN users u ON u.id = z.created_by';
        $params = [];
        if ($bureauId !== null) {
            $sql .= ' WHERE z.bureau_id = ?';
            $params[] = $bureauId;
        }
        $sql .= ' ORDER BY z.start_time DESC, z.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM zoom_meetings WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByZoomId(string $zoomId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM zoom_meetings WHERE zoom_id = ?');
        $stmt->execute([$zoomId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO zoom_meetings (bureau_id, class_id, zoom_id, topic, start_time, duration_minutes, join_url, start_url, passcode, source, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            !empty($data['class_id']) ? (int) $data['class_id'] : null,
            trim((string) $data['zoom_id']),
            trim((string) $data['topic']),
            trim((string) $data['start_time']),
            max(15, (int) ($data['duration_minutes'] ?? 90)),
            trim((string) $data['join_url']),
            trim((string) ($data['start_url'] ?? '')),
            trim((string) ($data['passcode'] ?? '')),
            (string) ($data['source'] ?? 'manual'),
            (string) ($data['status'] ?? 'scheduled'),
            !empty($data['created_by']) ? (int) $data['created_by'] : null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function updateStatus(int $id, string $status): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE zoom_meetings SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([$status, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM zoom_meetings WHERE id = ?');
        $stmt->execute([$id]);
    }
}
