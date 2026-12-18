# SIAKAD - Sistem Akademik Modern (PHP 8.5 + Supabase + Vercel + Flutter API + Zoom)

Aplikasi sistem akademik berbasis **PHP 8.5**, siap dijalankan di **Vercel** (via `Dockerfile.vercel` container image), terhubung ke **Supabase PostgreSQL** (dengan SQLite otomatis untuk development lokal), dan dilengkapi **REST API v1** untuk aplikasi mobile **Flutter** serta integrasi **Zoom Server-to-Server OAuth**.

## Fitur Utama

1. **Halaman Welcome & Autentikasi Terpisah**:
   - Halaman utama (`/`) yang bersih dengan pratinjau jadwal langsung dari database.
   - Registrasi (`/register`) dan Login (`/login`) khusus untuk **User Umum** menuju Dashboard View (`/dashboard`).
   - Portal login tunggal `/admin` untuk **Super Admin** dan **Admin Biro**.
2. **RBAC Granular (Super Admin & Admin Biro)**:
   - **Super Admin**: kendali penuh lintas biro, pengaturan identitas institusi, pembuatan biro dan akun admin, serta pengaturan izin **Tambah / Ubah / Hapus** per admin.
   - **Admin Biro**: login di URL `/admin` yang sama, namun hanya bisa mengelola data milik bironya sendiri dan sesuai izin CRUD yang diberikan Super Admin.
3. **Manajemen Akademik**:
   - CRUD **Kelas**, **Materi Kuliah**, **Dosen**, **Jadwal Kelas & Dosen**, dan **Kelas Zoom**.
4. **Log Pengerjaan Admin (Audit Trail)**:
   - Setiap aktivitas login, create, update, delete, sinkronisasi Zoom, dan perubahan izin tercatat lengkap dengan data `before` & `after` JSON serta alamat IP.
5. **Zoom API Integration**:
   - Mendukung pembuatan meeting otomatis & sinkronisasi via **Zoom Server-to-Server OAuth**, lengkap dengan panduan pengambilan token di `/admin/zoom`.
6. **REST API v1 untuk Flutter**:
   - Dokumentasi endpoint lengkap tersedia di [docs/FLUTTER_API.md](docs/FLUTTER_API.md).

## Menjalankan Secara Lokal

1. Pastikan PHP 8.4/8.5 terpasang (`php -v`).
2. Jalankan server lokal:
   ```bash
   php -S 127.0.0.1:8080 -t public public/index.php
   ```
3. Buka `http://127.0.0.1:8080`. Database SQLite lokal (`storage/database.sqlite`) akan otomatis dibuat dan diisi data awal saat akses pertama.

Akun uji lokal default (saat `APP_ENV=local`):
- **Super Admin** (`/admin`): `superadmin@siakad.local` / `Admin123!`
- **Admin Biro TI** (`/admin`): `biro.ti@siakad.local` / `Admin123!`
- **User Umum** (`/login`): `user@siakad.local` / `User123!`

## Menghubungkan ke Supabase PostgreSQL

1. Buat project di [Supabase](https://supabase.com/).
2. Buka **SQL Editor** di Supabase Dashboard, lalu jalankan isi file `database/supabase_schema.sql`.
3. Buka **Project Settings -> Database -> Connection string**, pilih **Transaction Pooler** (port `6543`) atau **Session Pooler** (port `5432`).
4. Isi Environment Variables berikut (di `.env` lokal atau di Vercel Project Settings):
   - `DB_CONNECTION=pgsql`
   - `DATABASE_URL=postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:6543/postgres?sslmode=require`
   - `APP_ENV=production`
   - `APP_SECRET=<string-acak-minimal-32-karakter>`

## Deploy ke Vercel

Proyek ini menyertakan `Dockerfile.vercel` (PHP 8.5 + ekstensi `pdo_pgsql`, `pdo_sqlite`, `curl`, `mbstring`) sehingga Vercel otomatis membangun dan menjalankannya sebagai container Function pada Fluid Compute:
1. Push folder ini ke repository GitHub/GitLab, lalu import di Vercel (atau jalankan `vercel deploy`).
2. Tambahkan Environment Variables (`APP_ENV=production`, `APP_SECRET`, `DB_CONNECTION=pgsql`, `DATABASE_URL`, serta kredensial `ZOOM_*` jika sudah ada).
3. Deploy dan akses domain Vercel Anda.

## Cara Mengambil Token Zoom API (Server-to-Server OAuth)

1. Buka [Zoom App Marketplace](https://marketplace.zoom.us/) dan login.
2. Pilih **Develop -> Build App -> Server-to-Server OAuth**.
3. Salin **Account ID**, **Client ID**, dan **Client Secret** dari tab **App Credentials**.
4. Pada tab **Scopes**, tambahkan scope granular berikut: `meeting:read:list_meetings:admin`, `meeting:read:meeting:admin`, `meeting:write:meeting:admin`, `meeting:delete:meeting:admin`, dan `user:read:user:admin`.
5. Aktifkan aplikasi di tab **Activation -> Activate your app**.
6. Masukkan kredensial tersebut ke `.env` / Vercel Env (`ZOOM_ACCOUNT_ID`, `ZOOM_CLIENT_ID`, `ZOOM_CLIENT_SECRET`) atau melalui form Super Admin di `/admin/zoom`.
