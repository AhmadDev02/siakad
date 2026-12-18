-- Skema Database Sistem Akademik (SIAKAD) untuk Supabase (PostgreSQL)
-- Jalankan seluruh skrip ini di Supabase Dashboard -> SQL Editor.

CREATE TABLE IF NOT EXISTS bureaus (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(32) NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'bureau_admin', 'super_admin')),
    bureau_id BIGINT NULL REFERENCES bureaus(id) ON DELETE SET NULL,
    can_create BOOLEAN NOT NULL DEFAULT FALSE,
    can_update BOOLEAN NOT NULL DEFAULT FALSE,
    can_delete BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    nim_nidn VARCHAR(64) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS lecturers (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES bureaus(id) ON DELETE CASCADE,
    nidn VARCHAR(64) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NULL,
    expertise VARCHAR(180) DEFAULT '',
    phone VARCHAR(40) DEFAULT '',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS classes (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES bureaus(id) ON DELETE CASCADE,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    semester VARCHAR(64) NOT NULL DEFAULT 'Ganjil 2026/2027',
    credits INTEGER NOT NULL DEFAULT 3,
    capacity INTEGER NOT NULL DEFAULT 40,
    description TEXT DEFAULT '',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS materials (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES bureaus(id) ON DELETE CASCADE,
    class_id BIGINT NOT NULL REFERENCES classes(id) ON DELETE CASCADE,
    title VARCHAR(200) NOT NULL,
    meeting_number INTEGER NOT NULL DEFAULT 1,
    summary TEXT DEFAULT '',
    resource_url TEXT DEFAULT '',
    published_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS zoom_meetings (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES bureaus(id) ON DELETE CASCADE,
    class_id BIGINT NULL REFERENCES classes(id) ON DELETE SET NULL,
    zoom_id VARCHAR(80) NOT NULL,
    topic VARCHAR(200) NOT NULL,
    start_time TIMESTAMPTZ NOT NULL,
    duration_minutes INTEGER NOT NULL DEFAULT 90,
    join_url TEXT NOT NULL,
    start_url TEXT DEFAULT '',
    passcode VARCHAR(32) DEFAULT '',
    source VARCHAR(32) NOT NULL DEFAULT 'manual' CHECK (source IN ('zoom_api', 'manual')),
    status VARCHAR(32) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled', 'live', 'ended')),
    created_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS schedules (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES bureaus(id) ON DELETE CASCADE,
    class_id BIGINT NOT NULL REFERENCES classes(id) ON DELETE CASCADE,
    lecturer_id BIGINT NOT NULL REFERENCES lecturers(id) ON DELETE CASCADE,
    day_of_week VARCHAR(24) NOT NULL,
    start_time VARCHAR(16) NOT NULL,
    end_time VARCHAR(16) NOT NULL,
    room VARCHAR(120) NOT NULL DEFAULT 'Ruang Akademik',
    delivery_mode VARCHAR(24) NOT NULL DEFAULT 'hybrid' CHECK (delivery_mode IN ('offline', 'online', 'hybrid')),
    zoom_meeting_id BIGINT NULL REFERENCES zoom_meetings(id) ON DELETE SET NULL,
    notes TEXT DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS enrollments (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    class_id BIGINT NOT NULL REFERENCES classes(id) ON DELETE CASCADE,
    enrolled_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, class_id)
);

CREATE TABLE IF NOT EXISTS admin_logs (
    id BIGSERIAL PRIMARY KEY,
    admin_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    admin_name VARCHAR(150) NOT NULL,
    admin_role VARCHAR(32) NOT NULL,
    bureau_id BIGINT NULL REFERENCES bureaus(id) ON DELETE SET NULL,
    action VARCHAR(48) NOT NULL,
    entity_type VARCHAR(64) NOT NULL,
    entity_id VARCHAR(64) NULL,
    description TEXT NOT NULL,
    before_data TEXT NULL,
    after_data TEXT NULL,
    ip_address VARCHAR(64) DEFAULT '',
    user_agent VARCHAR(255) DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL DEFAULT '',
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_users_role_bureau ON users (role, bureau_id);
CREATE INDEX IF NOT EXISTS idx_classes_bureau ON classes (bureau_id);
CREATE INDEX IF NOT EXISTS idx_materials_class ON materials (class_id, bureau_id);
CREATE INDEX IF NOT EXISTS idx_schedules_bureau_day ON schedules (bureau_id, day_of_week);
CREATE INDEX IF NOT EXISTS idx_zoom_bureau ON zoom_meetings (bureau_id, start_time);
CREATE INDEX IF NOT EXISTS idx_admin_logs_created ON admin_logs (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_admin_logs_bureau ON admin_logs (bureau_id, created_at DESC);

-- Data awal (seed)
INSERT INTO bureaus (code, name, description) VALUES
('BIRO-TI', 'Biro Akademik Teknologi', 'Pengelolaan kelas, dosen, dan materi bidang teknologi informasi.'),
('BIRO-UM', 'Biro Akademik Umum', 'Pengelolaan kelas umum, pengantar akademik, dan mata kuliah dasar.')
ON CONFLICT (code) DO NOTHING;

INSERT INTO users (full_name, email, password_hash, role, bureau_id, can_create, can_update, can_delete, is_active, nim_nidn) VALUES
('Super Admin Sistem', 'superadmin@siakad.local', '$2y$12$U3tCWT5lwDfPAX5b8HTN5utfxlx1E4s7cDvV6Cu45U41fTPTkFzLW', 'super_admin', NULL, TRUE, TRUE, TRUE, TRUE, 'ADM-001'),
('Admin Biro Teknologi', 'biro.ti@siakad.local', '$2y$12$U3tCWT5lwDfPAX5b8HTN5utfxlx1E4s7cDvV6Cu45U41fTPTkFzLW', 'bureau_admin', 1, TRUE, TRUE, FALSE, TRUE, 'ADM-TI-01'),
('Peserta Akademik Demo', 'user@siakad.local', '$2y$12$kJKl6IR/HLe6u9IcSiRB3uAp9wxKtljdd20rJQuaZCt.26dYhFoMG', 'user', NULL, FALSE, FALSE, FALSE, TRUE, 'USR-2026-01')
ON CONFLICT (email) DO NOTHING;

INSERT INTO lecturers (bureau_id, nidn, full_name, email, expertise, phone, is_active) VALUES
(1, '0412088901', 'Dr. Rahmat Hidayat, M.Kom.', 'rahmat.hidayat@siakad.local', 'Arsitektur Perangkat Lunak & Mobile', '08120000101', TRUE),
(2, '0418059102', 'Siti Nurhaliza, M.Pd.', 'siti.nurhaliza@siakad.local', 'Metodologi Riset & Komunikasi Ilmiah', '08120000102', TRUE)
ON CONFLICT (nidn) DO NOTHING;

INSERT INTO classes (bureau_id, code, name, semester, credits, capacity, description, is_active) VALUES
(1, 'IF-301', 'Pengembangan Aplikasi Mobile Flutter', 'Ganjil 2026/2027', 3, 45, 'Integrasi REST API PHP modern dengan antarmuka mobile Flutter.', TRUE),
(2, 'UM-102', 'Literasi Digital & Etika Akademik', 'Ganjil 2026/2027', 2, 60, 'Dasar penulisan ilmiah, kolaborasi daring, dan manajemen referensi.', TRUE)
ON CONFLICT (code) DO NOTHING;

INSERT INTO zoom_meetings (bureau_id, class_id, zoom_id, topic, start_time, duration_minutes, join_url, start_url, passcode, source, status, created_by)
SELECT 1, 1, '89012345678', 'Sesi Sinkron: Arsitektur API Flutter', NOW() + INTERVAL '1 day', 90, 'https://zoom.us/j/89012345678', '', 'SIAKAD26', 'manual', 'scheduled', 1
WHERE NOT EXISTS (SELECT 1 FROM zoom_meetings WHERE zoom_id = '89012345678');

INSERT INTO schedules (bureau_id, class_id, lecturer_id, day_of_week, start_time, end_time, room, delivery_mode, zoom_meeting_id, notes)
SELECT 1, 1, 1, 'Senin', '08:30', '10:10', 'Lab Terpadu 2 / Zoom', 'hybrid', 1, 'Bawa laptop dan token API lokal.'
WHERE NOT EXISTS (SELECT 1 FROM schedules WHERE class_id = 1 AND day_of_week = 'Senin');

INSERT INTO schedules (bureau_id, class_id, lecturer_id, day_of_week, start_time, end_time, room, delivery_mode, zoom_meeting_id, notes)
SELECT 2, 2, 2, 'Rabu', '10:30', '12:10', 'Ruang Seminar B', 'offline', NULL, 'Pertemuan tatap muka di ruang kelas.'
WHERE NOT EXISTS (SELECT 1 FROM schedules WHERE class_id = 2 AND day_of_week = 'Rabu');

INSERT INTO materials (bureau_id, class_id, title, meeting_number, summary, resource_url, published_by)
SELECT 1, 1, 'Modul 1: Kontrak Belajar & Struktur REST API JSON', 1, 'Pengenalan endpoint autentikasi Bearer JWT dan format respons API untuk Flutter.', 'https://docs.flutter.dev/cookbook/networking/fetch-data', 1
WHERE NOT EXISTS (SELECT 1 FROM materials WHERE class_id = 1 AND meeting_number = 1);

INSERT INTO materials (bureau_id, class_id, title, meeting_number, summary, resource_url, published_by)
SELECT 2, 2, 'Modul 1: Kerangka Penulisan Karya Ilmiah', 1, 'Panduan struktur abstrak, sitasi, dan tinjauan pustaka.', 'https://scholar.google.com/', 1
WHERE NOT EXISTS (SELECT 1 FROM materials WHERE class_id = 2 AND meeting_number = 1);

INSERT INTO enrollments (user_id, class_id)
SELECT 3, 1
WHERE NOT EXISTS (SELECT 1 FROM enrollments WHERE user_id = 3 AND class_id = 1);

INSERT INTO app_settings (setting_key, setting_value) VALUES
('institution_name', 'Institusi Akademik [Atur di Pengaturan]'),
('institution_tagline', 'Portal Akademik Terpadu untuk Kelas, Materi, Jadwal Dosen, dan Kelas Zoom')
ON CONFLICT (setting_key) DO NOTHING;
