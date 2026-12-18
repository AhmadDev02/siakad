<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SettingsRepository
{
    public function allMap(): array
    {
        $pdo = Database::connection();
        $rows = $pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
        return $map;
    }

    public function set(string $key, string $value): void
    {
        $pdo = Database::connection();
        if (Database::isPostgres()) {
            $stmt = $pdo->prepare(
                'INSERT INTO app_settings (setting_key, setting_value, updated_at)
                 VALUES (?, ?, NOW())
                 ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = NOW()'
            );
            $stmt->execute([$key, $value]);
            return;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO app_settings (setting_key, setting_value, updated_at)
             VALUES (?, ?, datetime('now'))
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = datetime('now')"
        );
        $stmt->execute([$key, $value]);
    }
}
