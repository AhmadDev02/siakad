<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<string, int> $counts */
/** @var array<int, array<string, mixed>> $schedules */
/** @var array<int, array<string, mixed>> $recentLogs */
$isSuper = Auth::isSuperAdmin($admin);
?>

<div class="surface-card" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
    <div>
        <h2 style="margin: 0 0 6px;">
            <?= $isSuper ? 'Kendali Penuh Super Admin' : 'Ruang Kerja ' . View::e($admin['bureau_name'] ?? 'Admin Biro') ?>
        </h2>
        <p style="margin: 0; color: var(--ink-muted); font-size: 0.93rem;">
            <?= $isSuper
                ? 'Anda dapat mengelola seluruh biro, jadwal, materi, dosen, sesi Zoom, dan mengatur izin Ubah/Hapus setiap admin.'
                : 'Anda masuk melalui /admin terpadu dan dibatasi hanya untuk mengelola data milik biro Anda.' ?>
        </p>
    </div>
    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
        <span class="status-chip <?= Auth::can($admin, 'create') ? 'chip-success' : 'chip-warning' ?>">
            <?= Auth::can($admin, 'create') ? 'Hak Tambah: Aktif' : 'Hak Tambah: Nonaktif' ?>
        </span>
        <span class="status-chip <?= Auth::can($admin, 'update') ? 'chip-success' : 'chip-warning' ?>">
            <?= Auth::can($admin, 'update') ? 'Hak Ubah: Aktif' : 'Hak Ubah: Nonaktif' ?>
        </span>
        <span class="status-chip <?= Auth::can($admin, 'delete') ? 'chip-success' : 'chip-danger' ?>">
            <?= Auth::can($admin, 'delete') ? 'Hak Hapus: Aktif' : 'Hak Hapus: Nonaktif' ?>
        </span>
    </div>
</div>

<div class="metric-strip">
    <div class="metric-box">
        <p class="metric-label">Kelas <?= $isSuper ? 'Semua Biro' : 'Biro Anda' ?></p>
        <p class="metric-value mono"><?= (int) ($counts['classes'] ?? 0) ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Jadwal Kuliah</p>
        <p class="metric-value mono"><?= (int) ($counts['schedules'] ?? 0) ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Materi Kuliah</p>
        <p class="metric-value mono"><?= (int) ($counts['materials'] ?? 0) ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Dosen Pengampu</p>
        <p class="metric-value mono"><?= (int) ($counts['lecturers'] ?? 0) ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Kelas Zoom</p>
        <p class="metric-value mono"><?= (int) ($counts['zooms'] ?? 0) ?></p>
    </div>
</div>

<div class="surface-card">
    <div class="card-head">
        <h3>Jadwal Terbaru</h3>
        <a class="btn btn-outline btn-sm" href="/admin/schedules">Kelola Jadwal</a>
    </div>

    <?php if (empty($schedules)): ?>
        <div class="empty-state">
            <h3>Belum ada jadwal di ruang lingkup ini</h3>
            <p>Mulai tambahkan kelas, dosen, dan jadwal pertemuan melalui menu Jadwal Kelas &amp; Dosen.</p>
            <a class="btn btn-primary" href="/admin/schedules">Tambah Jadwal Kelas</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Hari &amp; Jam</th>
                        <th>Kelas</th>
                        <th>Dosen</th>
                        <th>Mode &amp; Ruang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $s): ?>
                        <tr>
                            <td>
                                <strong><?= View::e($s['day_of_week']) ?></strong>
                                <div class="mono" style="font-size: 0.82rem; color: var(--ink-muted);"><?= View::e($s['start_time']) ?> - <?= View::e($s['end_time']) ?></div>
                            </td>
                            <td><span class="mono"><strong><?= View::e($s['class_code']) ?></strong></span> <?= View::e($s['class_name']) ?></td>
                            <td><?= View::e($s['lecturer_name']) ?></td>
                            <td><?= View::e($s['room']) ?> (<?= View::e(strtoupper($s['delivery_mode'])) ?>)</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="surface-card">
    <div class="card-head">
        <h3>Log Pengerjaan Admin Terakhir</h3>
        <a class="btn btn-outline btn-sm" href="/admin/logs">Lihat Semua Log</a>
    </div>

    <?php if (empty($recentLogs)): ?>
        <div class="empty-state">
            <h3>Belum ada catatan aktivitas</h3>
            <p>Setiap proses login, tambah, ubah, dan hapus data akan otomatis tercatat di sini.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Admin</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td class="mono" style="font-size: 0.8rem;"><?= View::e($log['created_at']) ?></td>
                            <td>
                                <strong><?= View::e($log['admin_name']) ?></strong>
                                <div style="font-size: 0.78rem; color: var(--ink-muted);"><?= View::e($log['admin_role']) ?></div>
                            </td>
                            <td><span class="status-chip chip-navy mono"><?= View::e($log['action']) ?></span></td>
                            <td><?= View::e($log['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
