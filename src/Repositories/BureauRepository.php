<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class BureauRepository
{
    public function all(): array
    {
        return Database::connection()
            ->query('SELECT * FROM bureaus ORDER BY id ASC')
            ->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM bureaus WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO bureaus (code, name, description) VALUES (?, ?, ?)');
        $stmt->execute([
            strtoupper(trim((string) $data['code'])),
            trim((string) $data['name']),
            trim((string) ($data['description'] ?? '')),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare('UPDATE bureaus SET code = ?, name = ?, description = ? WHERE id = ?');
        $stmt->execute([
            strtoupper(trim((string) $data['code'])),
            trim((string) $data['name']),
            trim((string) ($data['description'] ?? '')),
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM bureaus WHERE id = ?');
        $stmt->execute([$id]);
    }
}
