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
        <div>
            <h1 class="hero-title">
                <span class="hero-line hero-stagger" style="--d: 0ms;">Kelola kelas, jadwal dosen,</span>
                <span class="hero-line hero-stagger" style="--d: 90ms;">materi ajar, dan <span class="hero-highlight">Zoom kuliah</span></span>
                <span class="hero-line hero-stagger" style="--d: 180ms;">dalam satu portal terpadu.</span>
            </h1>
            <p class="hero-lead hero-stagger" style="--d: 260ms;">
                <?= View::e($instTagline) ?>. Akses jadwal perkuliahan, modul belajar, dan tautan Zoom kelas langsung dari web maupun aplikasi mobile Flutter Anda.
            </p>
            <div class="hero-cta-row hero-stagger" style="--d: 340ms;">
                <a class="btn btn-primary" href="/login">Masuk Portal Peserta</a>
                <a class="btn btn-outline" href="#jadwal-live">Lihat Jadwal Live</a>
            </div>
            <p class="hero-note hero-stagger" style="--d: 420ms;">
                Institusi aktif: <strong><?= View::e($instName) ?></strong>
            </p>
        </div>

        <div class="showcase-stage hero-stagger" style="--d: 200ms;">
            <div class="showcase-tabs" role="tablist" aria-label="Pratinjau Data Akademik">
                <button type="button" class="showcase-tab is-active" role="tab" aria-selected="true" data-showcase-tab="schedules">
                    Jadwal (<?= (int) ($counts['schedules'] ?? 0) ?>)
                </button>
                <button type="button" class="showcase-tab" role="tab" aria-selected="false" data-showcase-tab="classes">
                    Kelas (<?= (int) ($counts['classes'] ?? 0) ?>)
                </button>
                <button type="button" class="showcase-tab" role="tab" aria-selected="false" data-showcase-tab="summary">
                    Ringkasan Sistem
                </button>
            </div>

            <div class="showcase-slide is-active" data-showcase-slide="schedules">
                <?php if (empty($schedules)): ?>
                    <div class="empty-state">
                        <h3>Belum ada jadwal dipublikasikan</h3>
                        <p>Jadwal kelas yang baru ditambahkan akan otomatis muncul di pratinjau ini.</p>
                    </div>
                <?php else: ?>
                    <?php foreach (array_slice($schedules, 0, 4) as $sch): ?>
                        <div class="schedule-preview-item">
                            <div>
                                <div style="font-weight: 700; font-size: 0.92rem;">
                                    <span class="mono" style="color: var(--sky-deep);"><?= View::e($sch['class_code']) ?></span>
                                    <?= View::e($sch['class_name']) ?>
                                </div>
                                <div style="font-size: 0.82rem; color: var(--ink-muted); margin-top: 3px;">
                                    <?= View::e($sch['lecturer_name']) ?> : <?= View::e($sch['room']) ?>
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0;">
                                <span class="status-chip chip-sky"><?= View::e($sch['day_of_week']) ?></span>
                                <div class="mono" style="font-size: 0.76rem; color: var(--ink-muted); margin-top: 4px;">
                                    <?= View::e($sch['start_time']) ?> - <?= View::e($sch['end_time']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="showcase-slide" data-showcase-slide="classes">
                <?php if (empty($classes)): ?>
                    <div class="empty-state">
                        <h3>Belum ada kelas terbuka</h3>
                        <p>Daftar kelas aktif akan muncul di sini setelah dipublikasikan.</p>
                    </div>
                <?php else: ?>
                    <?php foreach (array_slice($classes, 0, 4) as $cls): ?>
                        <div class="schedule-preview-item">
                            <div>
                                <div style="font-weight: 700; font-size: 0.92rem;">
                                    <span class="mono" style="color: var(--sky-deep);"><?= View::e($cls['code']) ?></span>
                                    <?= View::e($cls['name']) ?>
                                </div>
                                <div style="font-size: 0.82rem; color: var(--ink-muted); margin-top: 3px;">
                                    <?= View::e($cls['bureau_name']) ?> : <?= View::e($cls['semester']) ?>
                                </div>
                            </div>
                            <span class="status-chip chip-neutral mono"><?= (int) $cls['credits'] ?> SKS</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="showcase-slide" data-showcase-slide="summary">
                <div class="metric-strip" style="margin-bottom: 0;">
                    <div class="metric-box">
                        <p class="metric-label">Biro / Unit</p>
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
                        <p class="metric-label">Sesi Zoom</p>
                        <p class="metric-value mono"><?= (int) ($counts['zooms'] ?? 0) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="ticker-band" aria-label="Ringkasan modul sistem akademik">
    <div class="container ticker-wrap">
        <div class="ticker-viewport">
            <div class="ticker-track" data-ticker-track>
                <span class="ticker-item"><span class="ticker-sep">/</span> Manajemen Kelas &amp; Kurikulum</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Jadwal Dosen Pengampu</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Distribusi Materi Kuliah</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Kelas Daring Zoom Terjadwal</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> REST API JSON untuk Mobile Flutter</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Manajemen Kelas &amp; Kurikulum</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Jadwal Dosen Pengampu</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Distribusi Materi Kuliah</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> Kelas Daring Zoom Terjadwal</span>
                <span class="ticker-item"><span class="ticker-sep">/</span> REST API JSON untuk Mobile Flutter</span>
            </div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" data-ticker-toggle aria-pressed="false">Jeda</button>
    </div>
</div>

<section id="modul-akademik" class="section-tint">
    <div class="container editorial-split reveal">
        <div>
            <h2 class="section-heading">Alur kerja yang ringkas untuk peserta</h2>
            <p class="section-sub" style="margin-bottom: 18px;">
                Seluruh materi, jadwal tatap muka maupun daring, dan status kelas disusun agar mudah dipantau dari layar ponsel hingga desktop.
            </p>
            <a class="btn btn-primary" href="/login">Masuk untuk Mengikuti Kelas</a>
        </div>

        <div class="feature-stack">
            <article class="feature-row">
                <h3>Katalog Kelas &amp; Pemilihan Mata Kuliah</h3>
                <p>Lihat daftar kelas aktif per biro beserta semester, bobot SKS, dan jumlah materi sebelum bergabung ke kelas.</p>
            </article>
            <article class="feature-row">
                <h3>Jadwal Terintegrasi dengan Tautan Zoom</h3>
                <p>Setiap jadwal menampilkan hari, rentang jam, dosen pengampu, ruang, serta tombol langsung menuju sesi Zoom beserta passcode.</p>
            </article>
            <article class="feature-row">
                <h3>Akses Materi &amp; Sinkronisasi Mobile</h3>
                <p>Unduh tautan modul per pertemuan dari browser atau sinkronkan langsung ke aplikasi mobile Flutter melalui REST API v1.</p>
            </article>
        </div>
    </div>
</section>

<section id="jadwal-live" class="section-surface">
    <div class="container reveal">
        <div class="card-head" style="margin-bottom: 20px;">
            <div>
                <h2 class="section-heading" style="margin-bottom: 4px;">Katalog Kelas Aktif</h2>
                <p style="margin: 0; color: var(--ink-muted); font-size: 0.9rem;">Data langsung dari basis data PostgreSQL SIAKAD.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="/login">Masuk Peserta</a>
        </div>

        <?php if (empty($classes)): ?>
            <div class="empty-state">
                <h3>Belum ada kelas yang tersedia saat ini</h3>
                <p>Kelas baru akan tampil di tabel ini setelah dipublikasikan oleh bagian akademik.</p>
            </div>
        <?php else: ?>
            <div class="surface-card" style="margin-bottom: 0;">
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
                                    <td><span class="status-chip chip-sky"><?= View::e($cls['bureau_name']) ?></span></td>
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

<section id="api-mobile" class="section-canvas">
    <div class="container api-zoom-grid reveal">
        <div>
            <h2 class="section-heading">Konektivitas REST API untuk Flutter Mobile</h2>
            <p class="section-sub" style="margin-bottom: 18px;">
                Aplikasi web dan klien mobile Flutter berbagi sumber data yang sama melalui endpoint JSON <code class="mono">/api/v1</code> dengan autentikasi Bearer JWT.
            </p>
            <a class="btn btn-outline" href="/api/v1/health" target="_blank" rel="noopener">Cek Respons JSON API</a>
        </div>

        <div class="endpoint-box">
            <h3 style="margin: 0 0 10px; font-size: 0.96rem;">Endpoint Publik &amp; Peserta</h3>
            <div class="endpoint-row">
                <span class="method-tag">POST</span>
                <code class="mono">/api/v1/auth/login</code>
            </div>
            <div class="endpoint-row">
                <span class="method-tag">POST</span>
                <code class="mono">/api/v1/auth/register</code>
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
