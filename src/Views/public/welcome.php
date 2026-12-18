<?php
declare(strict_types=1);

use App\Core\View;

/** @var array<string, string> $settings */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<int, array<string, mixed>> $schedules */
/** @var array<string, int> $counts */
$instName = $settings['institution_name'] ?? 'Institusi Akademik [Atur di Pengaturan]';
$instTagline = $settings['institution_tagline'] ?? 'Portal Akademik Terpadu untuk Kelas, Materi, Jadwal Dosen, dan Kelas Zoom';
?>
<section class="hero-section">
    <div class="container hero-grid">
        <div class="reveal">
            <h1 class="hero-title">Kelola kelas, materi, jadwal dosen, dan sesi Zoom dalam satu sistem akademik.</h1>
            <p class="hero-lead">
                <?= View::e($instTagline) ?>. Peserta umum dapat mendaftar dan memantau jadwal kelas dari web maupun aplikasi mobile Flutter, sementara pengelola bekerja melalui panel terpisah di <code class="mono">/admin</code>.
            </p>
            <div class="hero-cta-row">
                <a class="btn btn-primary" href="/register">Daftar Akun Peserta</a>
                <a class="btn btn-outline" href="/login">Masuk ke Dashboard</a>
                <a class="btn btn-secondary" href="/admin">Portal Admin (/admin)</a>
            </div>
            <p class="hero-note">
                Nama institusi saat ini: <strong><?= View::e($instName) ?></strong> (dapat diubah oleh Super Admin di menu Hak Akses &amp; Biro).
            </p>
        </div>

        <div class="hero-panel reveal">
            <div class="panel-header">
                <h2 class="panel-title">Jadwal Kelas Aktif di Sistem</h2>
                <span class="status-chip chip-teal"><?= (int) ($counts['schedules'] ?? 0) ?> Jadwal Terdata</span>
            </div>

            <?php if (empty($schedules)): ?>
                <div class="empty-state">
                    <h3>Belum ada jadwal yang dipublikasikan</h3>
                    <p>Masuk ke <a href="/admin">panel admin</a> untuk menambahkan jadwal kelas dan dosen.</p>
                </div>
            <?php else: ?>
                <div class="schedule-preview-list">
                    <?php foreach ($schedules as $sch): ?>
                        <div class="schedule-preview-item">
                            <div>
                                <div style="font-weight: 700; font-size: 0.95rem;">
                                    <span class="mono" style="color: var(--accent-soft-ink);"><?= View::e($sch['class_code']) ?></span>
                                    <?= View::e($sch['class_name']) ?>
                                </div>
                                <div style="font-size: 0.84rem; color: var(--ink-muted); margin-top: 4px;">
                                    <?= View::e($sch['lecturer_name']) ?> : <?= View::e($sch['room']) ?>
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span class="status-chip chip-navy"><?= View::e($sch['day_of_week']) ?></span>
                                <div class="mono" style="font-size: 0.78rem; color: var(--ink-muted); margin-top: 4px;">
                                    <?= View::e($sch['start_time']) ?> - <?= View::e($sch['end_time']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="modul-akademik" class="section-warm">
    <div class="container reveal">
        <h2 class="section-heading">Struktur data akademik yang tersimpan saat ini</h2>
        <p class="section-sub">
            Setiap angka di bawah ini membaca langsung dari basis data sistem (Supabase PostgreSQL atau SQLite lokal).
        </p>

        <div class="metric-strip">
            <div class="metric-box">
                <p class="metric-label">Biro / Unit Aktif</p>
                <p class="metric-value mono"><?= (int) ($counts['bureaus'] ?? 0) ?></p>
            </div>
            <div class="metric-box">
                <p class="metric-label">Kelas Terbuka</p>
                <p class="metric-value mono"><?= (int) ($counts['classes'] ?? 0) ?></p>
            </div>
            <div class="metric-box">
                <p class="metric-label">Materi Ajar</p>
                <p class="metric-value mono"><?= (int) ($counts['materials'] ?? 0) ?></p>
            </div>
            <div class="metric-box">
                <p class="metric-label">Sesi Zoom Terjadwal</p>
                <p class="metric-value mono"><?= (int) ($counts['zooms'] ?? 0) ?></p>
            </div>
        </div>

        <?php if (!empty($classes)): ?>
            <div class="surface-card" style="margin-bottom: 0;">
                <div class="card-head">
                    <h3>Katalog Kelas Tersedia</h3>
                    <a class="btn btn-outline btn-sm" href="/login">Masuk untuk Mengikuti Kelas</a>
                </div>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Kelas</th>
                                <th>Biro</th>
                                <th>Semester</th>
                                <th>SKS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $cls): ?>
                                <tr>
                                    <td class="mono"><strong><?= View::e($cls['code']) ?></strong></td>
                                    <td><?= View::e($cls['name']) ?></td>
                                    <td><span class="status-chip chip-navy"><?= View::e($cls['bureau_name']) ?></span></td>
                                    <td><?= View::e($cls['semester']) ?></td>
                                    <td class="mono"><?= (int) $cls['credits'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="peran-sistem" class="section-surface">
    <div class="container reveal">
        <h2 class="section-heading">Pemisahan akses yang jelas antara peserta dan pengelola</h2>
        <p class="section-sub">
            Peserta umum dan administrator memiliki jalur masuk berbeda. Super Admin dan Admin Biro masuk melalui halaman login yang sama di <code class="mono">/admin</code>, lalu sistem membatasi ruang kerja sesuai peran dan biro masing-masing.
        </p>

        <div class="role-split">
            <article class="role-card">
                <div>
                    <span class="status-chip chip-teal" style="margin-bottom: 12px;">Untuk User Umum (/login &amp; /register)</span>
                    <h3 style="margin: 0 0 10px;">Dashboard View Akademik</h3>
                    <ul class="clean-list">
                        <li>Registrasi akun mandiri dan login aman untuk peserta umum.</li>
                        <li>Melihat daftar kelas yang tersedia dan mengikuti kelas pilihan.</li>
                        <li>Memantau jadwal kelas, dosen pengampu, ruang, dan materi pembelajaran.</li>
                        <li>Bergabung langsung ke kelas Zoom terjadwal beserta passcode-nya.</li>
                    </ul>
                </div>
                <div>
                    <a class="btn btn-outline" href="/register">Buat Akun Peserta</a>
                </div>
            </article>

            <article class="role-card role-card-accent">
                <div>
                    <span class="status-chip chip-navy" style="margin-bottom: 12px;">Untuk Pengelola (/admin)</span>
                    <h3 style="margin: 0 0 10px;">Super Admin &amp; Admin Biro dalam Satu Pintu</h3>
                    <ul class="clean-list">
                        <li><strong>Super Admin</strong>: mengelola seluruh biro, kelas, jadwal, materi, dosen, sesi Zoom, log aktivitas, dan mengatur hak Ubah/Hapus setiap admin.</li>
                        <li><strong>Admin Biro</strong>: login di <code class="mono">/admin</code> yang sama, hanya mengelola CRUD data pada biro miliknya sesuai izin dari Super Admin.</li>
                        <li><strong>Log Pengerjaan Admin</strong>: setiap aksi tambah, ubah, hapus, sinkronisasi Zoom, dan perubahan izin tercatat lengkap dengan data sebelum dan sesudah.</li>
                    </ul>
                </div>
                <div>
                    <a class="btn btn-secondary" href="/admin">Buka Portal /admin</a>
                </div>
            </article>
        </div>
    </div>
</section>

<section id="api-mobile" class="section-canvas">
    <div class="container api-zoom-grid reveal">
        <div>
            <h2 class="section-heading">Siap dihubungkan ke Mobile Flutter &amp; Zoom API</h2>
            <p class="section-sub" style="margin-bottom: 20px;">
                Seluruh fitur dashboard dan administrasi tersedia sebagai REST API JSON berstandar Bearer JWT di bawah awalan <code class="mono">/api/v1</code>. Integrasi Zoom menggunakan Server-to-Server OAuth v2 lengkap dengan panduan pengambilan token di panel admin.
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                <a class="btn btn-primary" href="/api/v1/health" target="_blank" rel="noopener">Cek Status JSON API</a>
                <a class="btn btn-outline" href="/admin/zoom">Panduan Token Zoom di Admin</a>
            </div>
        </div>

        <div class="endpoint-box">
            <h3 style="margin: 0 0 12px; font-size: 1rem;">Endpoint Utama untuk Flutter</h3>
            <div class="endpoint-row">
                <span class="method-tag">POST</span>
                <code class="mono">/api/v1/auth/register</code>
            </div>
            <div class="endpoint-row">
                <span class="method-tag">POST</span>
                <code class="mono">/api/v1/auth/login</code>
            </div>
            <div class="endpoint-row">
                <span class="method-tag">GET</span>
                <code class="mono">/api/v1/dashboard</code>
            </div>
            <div class="endpoint-row">
                <span class="method-tag">GET</span>
                <code class="mono">/api/v1/schedules</code>
            </div>
            <div class="endpoint-row">
                <span class="method-tag">GET</span>
                <code class="mono">/api/v1/materials</code>
            </div>
            <div class="endpoint-row">
                <span class="method-tag">GET</span>
                <code class="mono">/api/v1/zoom/meetings</code>
            </div>
        </div>
    </div>
</section>
