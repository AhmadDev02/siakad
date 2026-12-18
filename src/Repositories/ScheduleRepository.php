<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ScheduleRepository
{
    public function all(?int $bureauId = null, ?string $day = null, ?int $limit = null): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT s.*,
                    c.code AS class_code, c.name AS class_name, c.semester,
                    l.full_name AS lecturer_name, l.nidn AS lecturer_nidn,
                    b.name AS bureau_name, b.code AS bureau_code,
                    z.topic AS zoom_topic, z.join_url AS zoom_join_url, z.passcode AS zoom_passcode, z.status AS zoom_status
                FROM schedules s
                JOIN classes c ON c.id = s.class_id
                JOIN lecturers l ON l.id = s.lecturer_id
                JOIN bureaus b ON b.id = s.bureau_id
                LEFT JOIN zoom_meetings z ON z.id = s.zoom_meeting_id';

        $where = [];
        $params = [];
        if ($bureauId !== null) {
            $where[] = 's.bureau_id = ?';
            $params[] = $bureauId;
        }
        if ($day !== null && $day !== '') {
            $where[] = 's.day_of_week = ?';
            $params[] = $day;
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= " ORDER BY CASE s.day_of_week
            WHEN 'Senin' THEN 1
            WHEN 'Selasa' THEN 2
            WHEN 'Rabu' THEN 3
            WHEN 'Kamis' THEN 4
            WHEN 'Jumat' THEN 5
            WHEN 'Sabtu' THEN 6
            ELSE 7 END, s.start_time ASC";

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT s.*, c.code AS class_code, c.name AS class_name, l.full_name AS lecturer_name, b.name AS bureau_name
             FROM schedules s
             JOIN classes c ON c.id = s.class_id
             JOIN lecturers l ON l.id = s.lecturer_id
             JOIN bureaus b ON b.id = s.bureau_id
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO schedules (bureau_id, class_id, lecturer_id, day_of_week, start_time, end_time, room, delivery_mode, zoom_meeting_id, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            (int) $data['class_id'],
            (int) $data['lecturer_id'],
            trim((string) $data['day_of_week']),
            trim((string) $data['start_time']),
            trim((string) $data['end_time']),
            trim((string) ($data['room'] ?? 'Ruang Akademik')),
            (string) ($data['delivery_mode'] ?? 'hybrid'),
            !empty($data['zoom_meeting_id']) ? (int) $data['zoom_meeting_id'] : null,
            trim((string) ($data['notes'] ?? '')),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE schedules
             SET bureau_id = ?, class_id = ?, lecturer_id = ?, day_of_week = ?, start_time = ?, end_time = ?, room = ?, delivery_mode = ?, zoom_meeting_id = ?, notes = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['bureau_id'],
            (int) $data['class_id'],
            (int) $data['lecturer_id'],
            trim((string) $data['day_of_week']),
            trim((string) $data['start_time']),
            trim((string) $data['end_time']),
            trim((string) ($data['room'] ?? 'Ruang Akademik')),
            (string) ($data['delivery_mode'] ?? 'hybrid'),
            !empty($data['zoom_meeting_id']) ? (int) $data['zoom_meeting_id'] : null,
            trim((string) ($data['notes'] ?? '')),
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM schedules WHERE id = ?');
        $stmt->execute([$id]);
    }
}
