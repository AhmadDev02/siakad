<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class AuditLogRepository
{
    public function list(?int $bureauId = null, ?string $action = null, ?string $search = null, int $limit = 100): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT l.*, b.name AS bureau_name, b.code AS bureau_code
                FROM admin_logs l
                LEFT JOIN bureaus b ON b.id = l.bureau_id';

        $where = [];
        $params = [];

        if ($bureauId !== null) {
            $where[] = 'l.bureau_id = ?';
            $params[] = $bureauId;
        }
        if ($action !== null && $action !== '') {
            $where[] = 'l.action = ?';
            $params[] = strtoupper($action);
        }
        if ($search !== null && trim($search) !== '') {
            $q = '%' . trim($search) . '%';
            $where[] = '(LOWER(l.admin_name) LIKE LOWER(?) OR LOWER(l.description) LIKE LOWER(?) OR LOWER(l.entity_type) LIKE LOWER(?))';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY l.id DESC LIMIT ' . max(1, min(300, $limit));

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
