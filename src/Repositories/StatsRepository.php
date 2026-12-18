<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class StatsRepository
{
    /**
     * Fetches all dashboard/overview counts in a single database round-trip.
     *
     * @return array{bureaus: int, classes: int, schedules: int, materials: int, lecturers: int, zooms: int}
     */
    public function counts(?int $bureauId = null, bool $activeClassesOnly = false): array
    {
        $pdo = Database::connection();
        $params = [];

        $classConditions = [];
        if ($bureauId !== null) {
            $classConditions[] = 'bureau_id = ?';
            $params[] = $bureauId;
        }
        if ($activeClassesOnly) {
            $classConditions[] = 'is_active = ' . Database::trueLiteral();
        }
        $classWhere = $classConditions !== [] ? ' WHERE ' . implode(' AND ', $classConditions) : '';

        $bureauWhere = $bureauId !== null ? ' WHERE bureau_id = ?' : '';
        if ($bureauId !== null) {
            // Four subqueries below share the same bureau_id filter parameter.
            $params[] = $bureauId;
            $params[] = $bureauId;
            $params[] = $bureauId;
            $params[] = $bureauId;
        }

        $sql = "SELECT
            (SELECT COUNT(*) FROM bureaus) AS bureaus,
            (SELECT COUNT(*) FROM classes{$classWhere}) AS classes,
            (SELECT COUNT(*) FROM schedules{$bureauWhere}) AS schedules,
            (SELECT COUNT(*) FROM materials{$bureauWhere}) AS materials,
            (SELECT COUNT(*) FROM lecturers{$bureauWhere}) AS lecturers,
            (SELECT COUNT(*) FROM zoom_meetings{$bureauWhere}) AS zooms";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'bureaus' => (int) ($row['bureaus'] ?? 0),
            'classes' => (int) ($row['classes'] ?? 0),
            'schedules' => (int) ($row['schedules'] ?? 0),
            'materials' => (int) ($row['materials'] ?? 0),
            'lecturers' => (int) ($row['lecturers'] ?? 0),
            'zooms' => (int) ($row['zooms'] ?? 0),
        ];
    }
}
