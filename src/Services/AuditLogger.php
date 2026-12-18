<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;

final class AuditLogger
{
    public static function log(
        array $admin,
        string $action,
        string $entityType,
        int|string|null $entityId,
        string $description,
        ?array $before = null,
        ?array $after = null,
        ?int $bureauId = null,
        ?Request $request = null,
    ): void {
        $pdo = Database::connection();
        $req = $request ?? new Request();

        $stmt = $pdo->prepare(
            'INSERT INTO admin_logs (admin_id, admin_name, admin_role, bureau_id, action, entity_type, entity_id, description, before_data, after_data, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            (int) ($admin['id'] ?? 0) ?: null,
            (string) ($admin['full_name'] ?? 'Sistem'),
            (string) ($admin['role'] ?? 'unknown'),
            $bureauId ?? (($admin['bureau_id'] ?? null) !== null ? (int) $admin['bureau_id'] : null),
            strtoupper($action),
            $entityType,
            $entityId !== null ? (string) $entityId : null,
            $description,
            $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            $req->ip(),
            $req->userAgent(),
        ]);
    }
}
