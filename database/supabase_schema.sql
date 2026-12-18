-- Skema Database Sistem Akademik (SIAKAD) untuk Supabase (PostgreSQL)
-- Jalankan seluruh skrip ini di Supabase Dashboard -> SQL Editor.

CREATE TABLE IF NOT EXISTS public.bureaus (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.users (
    id BIGSERIAL PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(32) NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'bureau_admin', 'super_admin')),
    bureau_id BIGINT NULL REFERENCES public.bureaus(id) ON DELETE SET NULL,
    can_create BOOLEAN NOT NULL DEFAULT FALSE,
    can_update BOOLEAN NOT NULL DEFAULT FALSE,
    can_delete BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    nim_nidn VARCHAR(64) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.lecturers (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES public.bureaus(id) ON DELETE CASCADE,
    nidn VARCHAR(64) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NULL,
    expertise VARCHAR(180) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.classes (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES public.bureaus(id) ON DELETE CASCADE,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    semester VARCHAR(64) NOT NULL DEFAULT 'Ganjil 2026/2027',
    credits INTEGER NOT NULL DEFAULT 3,
    capacity INTEGER NOT NULL DEFAULT 40,
    description TEXT NOT NULL DEFAULT '',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.materials (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES public.bureaus(id) ON DELETE CASCADE,
    class_id BIGINT NOT NULL REFERENCES public.classes(id) ON DELETE CASCADE,
    title VARCHAR(200) NOT NULL,
    meeting_number INTEGER NOT NULL DEFAULT 1,
    summary TEXT NOT NULL DEFAULT '',
    resource_url TEXT NOT NULL DEFAULT '',
    published_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.zoom_meetings (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES public.bureaus(id) ON DELETE CASCADE,
    class_id BIGINT NULL REFERENCES public.classes(id) ON DELETE SET NULL,
    zoom_id VARCHAR(80) NOT NULL,
    topic VARCHAR(200) NOT NULL,
    start_time TIMESTAMPTZ NOT NULL,
    duration_minutes INTEGER NOT NULL DEFAULT 90,
    join_url TEXT NOT NULL,
    start_url TEXT NOT NULL DEFAULT '',
    passcode VARCHAR(32) NOT NULL DEFAULT '',
    source VARCHAR(32) NOT NULL DEFAULT 'manual' CHECK (source IN ('zoom_api', 'manual')),
    status VARCHAR(32) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled', 'live', 'ended')),
    created_by BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.schedules (
    id BIGSERIAL PRIMARY KEY,
    bureau_id BIGINT NOT NULL REFERENCES public.bureaus(id) ON DELETE CASCADE,
    class_id BIGINT NOT NULL REFERENCES public.classes(id) ON DELETE CASCADE,
    lecturer_id BIGINT NOT NULL REFERENCES public.lecturers(id) ON DELETE CASCADE,
    day_of_week VARCHAR(24) NOT NULL,
    start_time VARCHAR(16) NOT NULL,
    end_time VARCHAR(16) NOT NULL,
    room VARCHAR(120) NOT NULL DEFAULT 'Ruang Akademik',
    delivery_mode VARCHAR(24) NOT NULL DEFAULT 'hybrid' CHECK (delivery_mode IN ('offline', 'online', 'hybrid')),
    zoom_meeting_id BIGINT NULL REFERENCES public.zoom_meetings(id) ON DELETE SET NULL,
    notes TEXT NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.enrollments (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    class_id BIGINT NOT NULL REFERENCES public.classes(id) ON DELETE CASCADE,
    enrolled_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, class_id)
);

CREATE TABLE IF NOT EXISTS public.admin_logs (
    id BIGSERIAL PRIMARY KEY,
    admin_id BIGINT NULL REFERENCES public.users(id) ON DELETE SET NULL,
    admin_name VARCHAR(150) NOT NULL,
    admin_role VARCHAR(32) NOT NULL,
    bureau_id BIGINT NULL REFERENCES public.bureaus(id) ON DELETE SET NULL,
    action VARCHAR(48) NOT NULL,
    entity_type VARCHAR(64) NOT NULL,
    entity_id VARCHAR(64) NULL,
    description TEXT NOT NULL,
    before_data TEXT NULL,
    after_data TEXT NULL,
    ip_address VARCHAR(64) NOT NULL DEFAULT '',
    user_agent VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS public.app_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL DEFAULT '',
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_users_role_bureau ON public.users (role, bureau_id);
CREATE INDEX IF NOT EXISTS idx_users_bureau ON public.users (bureau_id);
CREATE INDEX IF NOT EXISTS idx_lecturers_bureau ON public.lecturers (bureau_id);
CREATE INDEX IF NOT EXISTS idx_classes_bureau ON public.classes (bureau_id);
CREATE INDEX IF NOT EXISTS idx_materials_class ON public.materials (class_id, bureau_id);
CREATE INDEX IF NOT EXISTS idx_materials_bureau ON public.materials (bureau_id);
CREATE INDEX IF NOT EXISTS idx_materials_published_by ON public.materials (published_by);
CREATE INDEX IF NOT EXISTS idx_zoom_bureau ON public.zoom_meetings (bureau_id, start_time);
CREATE INDEX IF NOT EXISTS idx_zoom_class_created_by ON public.zoom_meetings (class_id, created_by);
CREATE INDEX IF NOT EXISTS idx_zoom_created_by ON public.zoom_meetings (created_by);
CREATE INDEX IF NOT EXISTS idx_schedules_bureau_day ON public.schedules (bureau_id, day_of_week);
CREATE INDEX IF NOT EXISTS idx_schedules_refs ON public.schedules (class_id, lecturer_id, zoom_meeting_id);
CREATE INDEX IF NOT EXISTS idx_schedules_lecturer ON public.schedules (lecturer_id);
CREATE INDEX IF NOT EXISTS idx_schedules_zoom ON public.schedules (zoom_meeting_id);
CREATE INDEX IF NOT EXISTS idx_enrollments_class ON public.enrollments (class_id);
CREATE INDEX IF NOT EXISTS idx_admin_logs_created ON public.admin_logs (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_admin_logs_bureau ON public.admin_logs (bureau_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_admin_logs_admin ON public.admin_logs (admin_id);

-- Lock down Data API roles; backend PHP connects via postgres server connection.
ALTER TABLE public.bureaus ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.lecturers ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.classes ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.materials ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.zoom_meetings ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.schedules ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.enrollments ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.admin_logs ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.app_settings ENABLE ROW LEVEL SECURITY;

REVOKE ALL ON public.bureaus, public.users, public.lecturers, public.classes, public.materials, public.zoom_meetings, public.schedules, public.enrollments, public.admin_logs, public.app_settings FROM anon, authenticated;

-- Data awal (seed)
INSERT INTO public.bureaus (code, name, description) VALUES
('BIRO-TI', 'Biro Akademik Teknologi', 'Pengelolaan kelas, dosen, dan materi bidang teknologi informasi.'),
('BIRO-UM', 'Biro Akademik Umum', 'Pengelolaan kelas umum, pengantar akademik, dan mata kuliah dasar.')
ON CONFLICT (code) DO NOTHING;

INSERT INTO public.users (full_name, email, password_hash, role, bureau_id, can_create, can_update, can_delete, is_active, nim_nidn) VALUES
('Super Admin Sistem', 'superadmin@siakad.local', '$2y$12$U3tCWT5lwDfPAX5b8HTN5utfxlx1E4s7cDvV6Cu45U41fTPTkFzLW', 'super_admin', NULL, TRUE, TRUE, TRUE, TRUE, 'ADM-001'),
('Admin Biro Teknologi', 'biro.ti@siakad.local', '$2y$12$U3tCWT5lwDfPAX5b8HTN5utfxlx1E4s7cDvV6Cu45U41fTPTkFzLW', 'bureau_admin', (SELECT id FROM public.bureaus WHERE code = 'BIRO-TI'), TRUE, TRUE, FALSE, TRUE, 'ADM-TI-01'),
('Peserta Akademik Demo', 'user@siakad.local', '$2y$12$kJKl6IR/HLe6u9IcSiRB3uAp9wxKtljdd20rJQuaZCt.26dYhFoMG', 'user', NULL, FALSE, FALSE, FALSE, TRUE, 'USR-2026-01')
ON CONFLICT (email) DO NOTHING;

INSERT INTO public.lecturers (bureau_id, nidn, full_name, email, expertise, phone, is_active) VALUES
((SELECT id FROM public.bureaus WHERE code = 'BIRO-TI'), '0412088901', 'Dr. Rahmat Hidayat, M.Kom.', 'rahmat.hidayat@siakad.local', 'Arsitektur Perangkat Lunak & Mobile', '08120000101', TRUE),
((SELECT id FROM public.bureaus WHERE code = 'BIRO-UM'), '0418059102', 'Siti Nurhaliza, M.Pd.', 'siti.nurhaliza@siakad.local', 'Metodologi Riset & Komunikasi Ilmiah', '08120000102', TRUE)
ON CONFLICT (nidn) DO NOTHING;

INSERT INTO public.classes (bureau_id, code, name, semester, credits, capacity, description, is_active) VALUES
((SELECT id FROM public.bureaus WHERE code = 'BIRO-TI'), 'IF-301', 'Pengembangan Aplikasi Mobile Flutter', 'Ganjil 2026/2027', 3, 45, 'Integrasi REST API PHP modern dengan antarmuka mobile Flutter.', TRUE),
((SELECT id FROM public.bureaus WHERE code = 'BIRO-UM'), 'UM-102', 'Literasi Digital & Etika Akademik', 'Ganjil 2026/2027', 2, 60, 'Dasar penulisan ilmiah, kolaborasi daring, dan manajemen referensi.', TRUE)
ON CONFLICT (code) DO NOTHING;

INSERT INTO public.zoom_meetings (bureau_id, class_id, zoom_id, topic, start_time, duration_minutes, join_url, start_url, passcode, source, status, created_by)
SELECT
    (SELECT id FROM public.bureaus WHERE code = 'BIRO-TI'),
    (SELECT id FROM public.classes WHERE code = 'IF-301'),
    '89012345678',
    'Sesi Sinkron: Arsitektur API Flutter',
    NOW() + INTERVAL '1 day',
    90,
    'https://zoom.us/j/89012345678',
    '',
    'SIAKAD26',
    'manual',
    'scheduled',
    (SELECT id FROM public.users WHERE email = 'superadmin@siakad.local')
WHERE NOT EXISTS (SELECT 1 FROM public.zoom_meetings WHERE zoom_id = '89012345678');

INSERT INTO public.schedules (bureau_id, class_id, lecturer_id, day_of_week, start_time, end_time, room, delivery_mode, zoom_meeting_id, notes)
SELECT
    (SELECT id FROM public.bureaus WHERE code = 'BIRO-TI'),
    (SELECT id FROM public.classes WHERE code = 'IF-301'),
    (SELECT id FROM public.lecturers WHERE nidn = '0412088901'),
    'Senin',
    '08:30',
    '10:10',
    'Lab Terpadu 2 / Zoom',
    'hybrid',
    (SELECT id FROM public.zoom_meetings WHERE zoom_id = '89012345678' LIMIT 1),
    'Bawa laptop dan token API lokal.'
WHERE NOT EXISTS (
    SELECT 1 FROM public.schedules WHERE class_id = (SELECT id FROM public.classes WHERE code = 'IF-301') AND day_of_week = 'Senin'
);

INSERT INTO public.schedules (bureau_id, class_id, lecturer_id, day_of_week, start_time, end_time, room, delivery_mode, zoom_meeting_id, notes)
SELECT
    (SELECT id FROM public.bureaus WHERE code = 'BIRO-UM'),
    (SELECT id FROM public.classes WHERE code = 'UM-102'),
    (SELECT id FROM public.lecturers WHERE nidn = '0418059102'),
    'Rabu',
    '10:30',
    '12:10',
    'Ruang Seminar B',
    'offline',
    NULL,
    'Pertemuan tatap muka di ruang kelas.'
WHERE NOT EXISTS (
    SELECT 1 FROM public.schedules WHERE class_id = (SELECT id FROM public.classes WHERE code = 'UM-102') AND day_of_week = 'Rabu'
);

INSERT INTO public.materials (bureau_id, class_id, title, meeting_number, summary, resource_url, published_by)
SELECT
    (SELECT id FROM public.bureaus WHERE code = 'BIRO-TI'),
    (SELECT id FROM public.classes WHERE code = 'IF-301'),
    'Modul 1: Kontrak Belajar & Struktur REST API JSON',
    1,
    'Pengenalan endpoint autentikasi Bearer JWT dan format respons API untuk Flutter.',
    'https://docs.flutter.dev/cookbook/networking/fetch-data',
    (SELECT id FROM public.users WHERE email = 'superadmin@siakad.local')
WHERE NOT EXISTS (
    SELECT 1 FROM public.materials WHERE class_id = (SELECT id FROM public.classes WHERE code = 'IF-301') AND meeting_number = 1
);

INSERT INTO public.materials (bureau_id, class_id, title, meeting_number, summary, resource_url, published_by)
SELECT
    (SELECT id FROM public.bureaus WHERE code = 'BIRO-UM'),
    (SELECT id FROM public.classes WHERE code = 'UM-102'),
    'Modul 1: Kerangka Penulisan Karya Ilmiah',
    1,
    'Panduan struktur abstrak, sitasi, dan tinjauan pustaka.',
    'https://scholar.google.com/',
    (SELECT id FROM public.users WHERE email = 'superadmin@siakad.local')
WHERE NOT EXISTS (
    SELECT 1 FROM public.materials WHERE class_id = (SELECT id FROM public.classes WHERE code = 'UM-102') AND meeting_number = 1
);

INSERT INTO public.enrollments (user_id, class_id)
SELECT
    (SELECT id FROM public.users WHERE email = 'user@siakad.local'),
    (SELECT id FROM public.classes WHERE code = 'IF-301')
ON CONFLICT (user_id, class_id) DO NOTHING;

INSERT INTO public.app_settings (setting_key, setting_value) VALUES
('institution_name', 'Institusi Akademik [Atur di Pengaturan]'),
('institution_tagline', 'Portal Akademik Terpadu untuk Kelas, Materi, Jadwal Dosen, dan Kelas Zoom')
ON CONFLICT (setting_key) DO NOTHING;
