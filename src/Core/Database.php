<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $databaseUrl = Env::get('DATABASE_URL');
        $dbConnection = Env::get('DB_CONNECTION', $databaseUrl !== '' ? 'pgsql' : 'sqlite');

        if ($dbConnection === 'pgsql' || $databaseUrl !== '') {
            self::$pdo = self::connectPostgres($databaseUrl);
            self::$driver = 'pgsql';
            return self::$pdo;
        }

        self::$pdo = self::connectSqlite();
        self::$driver = 'sqlite';
        return self::$pdo;
    }

    public static function driver(): string
    {
        self::connection();
        return self::$driver;
    }

    public static function isPostgres(): bool
    {
        return self::driver() === 'pgsql';
    }

    /**
     * Normalizes boolean parameters for PDO across PostgreSQL and SQLite.
     */
    public static function boolParam(bool $value): int|string
    {
        if (self::isPostgres()) {
            return $value ? 'true' : 'false';
        }
        return $value ? 1 : 0;
    }

    public static function trueLiteral(): string
    {
        return self::isPostgres() ? 'TRUE' : '1';
    }

    public static function falseLiteral(): string
    {
        return self::isPostgres() ? 'FALSE' : '0';
    }

    private static function connectPostgres(string $databaseUrl): PDO
    {
        if ($databaseUrl !== '') {
            $parts = parse_url($databaseUrl);
            if ($parts === false || !isset($parts['host'])) {
                throw new RuntimeException('Format DATABASE_URL tidak valid.');
            }
            $host = $parts['host'];
            $port = (string) ($parts['port'] ?? 5432);
            $dbname = ltrim($parts['path'] ?? '/postgres', '/');
            $user = rawurldecode($parts['user'] ?? '');
            $pass = rawurldecode($parts['pass'] ?? '');
            parse_str($parts['query'] ?? '', $query);
            $sslmode = (string) ($query['sslmode'] ?? Env::get('DB_SSLMODE', 'require'));
        } else {
            $host = Env::get('DB_HOST');
            $port = Env::get('DB_PORT', '6543');
            $dbname = Env::get('DB_NAME', 'postgres');
            $user = Env::get('DB_USER');
            $pass = Env::get('DB_PASS');
            $sslmode = Env::get('DB_SSLMODE', 'require');
        }

        $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => true,
                PDO::ATTR_PERSISTENT => true,
                PDO::ATTR_TIMEOUT => 8,
            ]);
            return $pdo;
        } catch (PDOException $e) {
            throw new RuntimeException('Koneksi ke Supabase PostgreSQL gagal: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function connectSqlite(): PDO
    {
        $relative = Env::get('SQLITE_PATH', 'storage/database.sqlite');
        $path = str_starts_with($relative, '/') ? $relative : Config::basePath($relative);
        $dir = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $isNew = !is_file($path) || filesize($path) === 0;

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');

        if ($isNew) {
            self::initializeSqliteSchema($pdo);
        }

        return $pdo;
    }

    private static function initializeSqliteSchema(PDO $pdo): void
    {
        $schemaPath = Config::basePath('database/sqlite_schema.sql');
        if (is_file($schemaPath)) {
            $sql = file_get_contents($schemaPath);
            if ($sql !== false) {
                $pdo->exec($sql);
            }
        }

        $count = (int) $pdo->query('SELECT COUNT(*) FROM bureaus')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $pdo->exec("INSERT INTO bureaus (code, name, description) VALUES
            ('BIRO-TI', 'Biro Akademik Teknologi', 'Pengelolaan kelas, dosen, dan materi bidang teknologi informasi.'),
            ('BIRO-UM', 'Biro Akademik Umum', 'Pengelolaan kelas umum, pengantar akademik, dan mata kuliah dasar.')");

        $adminPass = password_hash('Admin123!', PASSWORD_BCRYPT);
        $userPass = password_hash('User123!', PASSWORD_BCRYPT);

        $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role, bureau_id, can_create, can_update, can_delete, is_active, nim_nidn) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(['Super Admin Sistem', 'superadmin@siakad.local', $adminPass, 'super_admin', null, 1, 1, 1, 1, 'ADM-001']);
        $stmt->execute(['Admin Biro Teknologi', 'biro.ti@siakad.local', $adminPass, 'bureau_admin', 1, 1, 1, 0, 1, 'ADM-TI-01']);
        $stmt->execute(['Peserta Akademik Demo', 'user@siakad.local', $userPass, 'user', null, 0, 0, 0, 1, 'USR-2026-01']);

        $pdo->exec("INSERT INTO lecturers (bureau_id, nidn, full_name, email, expertise, phone, is_active) VALUES
            (1, '0412088901', 'Dr. Rahmat Hidayat, M.Kom.', 'rahmat.hidayat@siakad.local', 'Arsitektur Perangkat Lunak & Mobile', '08120000101', 1),
            (2, '0418059102', 'Siti Nurhaliza, M.Pd.', 'siti.nurhaliza@siakad.local', 'Metodologi Riset & Komunikasi Ilmiah', '08120000102', 1)");

        $pdo->exec("INSERT INTO classes (bureau_id, code, name, semester, credits, capacity, description, is_active) VALUES
            (1, 'IF-301', 'Pengembangan Aplikasi Mobile Flutter', 'Ganjil 2026/2027', 3, 45, 'Integrasi REST API PHP modern dengan antarmuka mobile Flutter.', 1),
            (2, 'UM-102', 'Literasi Digital & Etika Akademik', 'Ganjil 2026/2027', 2, 60, 'Dasar penulisan ilmiah, kolaborasi daring, dan manajemen referensi.', 1)");

        $tomorrow = date('Y-m-d H:i:s', strtotime('+1 day 09:00'));
        $zoomStmt = $pdo->prepare('INSERT INTO zoom_meetings (bureau_id, class_id, zoom_id, topic, start_time, duration_minutes, join_url, start_url, passcode, source, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $zoomStmt->execute([1, 1, '89012345678', 'Sesi Sinkron: Arsitektur API Flutter', $tomorrow, 90, 'https://zoom.us/j/89012345678', '', 'SIAKAD26', 'manual', 'scheduled', 1]);

        $pdo->exec("INSERT INTO schedules (bureau_id, class_id, lecturer_id, day_of_week, start_time, end_time, room, delivery_mode, zoom_meeting_id, notes) VALUES
            (1, 1, 1, 'Senin', '08:30', '10:10', 'Lab Terpadu 2 / Zoom', 'hybrid', 1, 'Bawa laptop dan token API lokal.'),
            (2, 2, 2, 'Rabu', '10:30', '12:10', 'Ruang Seminar B', 'offline', NULL, 'Pertemuan tatap muka di ruang kelas.')");

        $pdo->exec("INSERT INTO materials (bureau_id, class_id, title, meeting_number, summary, resource_url, published_by) VALUES
            (1, 1, 'Modul 1: Kontrak Belajar & Struktur REST API JSON', 1, 'Pengenalan endpoint autentikasi Bearer JWT dan format respons API untuk Flutter.', 'https://docs.flutter.dev/cookbook/networking/fetch-data', 1),
            (2, 2, 'Modul 1: Kerangka Penulisan Karya Ilmiah', 1, 'Panduan struktur abstrak, sitasi, dan tinjauan pustaka.', 'https://scholar.google.com/', 1)");

        $pdo->exec('INSERT INTO enrollments (user_id, class_id) VALUES (3, 1)');

        $pdo->exec("INSERT INTO app_settings (setting_key, setting_value) VALUES
            ('institution_name', 'Institusi Akademik [Atur di Pengaturan]'),
            ('institution_tagline', 'Portal Akademik Terpadu untuk Kelas, Materi, Jadwal Dosen, dan Kelas Zoom')");
    }
}
