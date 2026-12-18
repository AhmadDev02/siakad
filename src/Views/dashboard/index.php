<?php
declare(strict_types=1);

use App\Core\Session;
use App\Core\View;

/** @var array<int, int> $enrolledIds */
/** @var array<int, array<string, mixed>> $bureaus */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<int, array<string, mixed>> $schedules */
/** @var array<int, array<string, mixed>> $materials */
/** @var array<int, array<string, mixed>> $zooms */
/** @var array<string, int> $counts */
/** @var int|null $bureauFilter */
/** @var string $dayFilter */
/** @var string $activeTab */
$enrolledCount = count($enrolledIds);
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>

<form method="GET" action="/dashboard" class="surface-card filter-bar" style="padding: 16px 20px;">
    <input type="hidden" name="tab" value="<?= View::e($activeTab) ?>">
    <div class="field" style="min-width: 200px; flex: 1;">
        <label for="filter-bureau">Filter Biro / Unit</label>
        <select id="filter-bureau" name="bureau_id">
            <option value="">Semua Biro</option>
            <?php foreach ($bureaus as $b): ?>
                <option value="<?= (int) $b['id'] ?>" <?= (int) $bureauFilter === (int) $b['id'] ? 'selected' : '' ?>>
                    <?= View::e($b['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field" style="min-width: 170px;">
        <label for="filter-day">Filter Hari Jadwal</label>
        <select id="filter-day" name="day">
            <option value="">Semua Hari</option>
            <?php foreach ($days as $d): ?>
                <option value="<?= View::e($d) ?>" <?= $dayFilter === $d ? 'selected' : '' ?>><?= View::e($d) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
    <?php if ($bureauFilter !== null || $dayFilter !== ''): ?>
        <a class="btn btn-outline" href="/dashboard?tab=<?= View::e($activeTab) ?>">Reset</a>
    <?php endif; ?>
</form>

<div class="metric-strip">
    <div class="metric-box">
        <p class="metric-label">Kelas yang Diikuti</p>
        <p class="metric-value mono"><?= $enrolledCount ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Kelas Tersedia</p>
        <p class="metric-value mono"><?= (int) ($counts['classes'] ?? count($classes)) ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Jadwal Kuliah</p>
        <p class="metric-value mono"><?= (int) ($counts['schedules'] ?? count($schedules)) ?></p>
    </div>
    <div class="metric-box">
        <p class="metric-label">Sesi Zoom</p>
        <p class="metric-value mono"><?= (int) ($counts['zooms'] ?? count($zooms)) ?></p>
    </div>
</div>

<?php if ($activeTab === 'overview' || $activeTab === 'schedules'): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2>Jadwal Kelas &amp; Dosen</h2>
            <span class="status-chip chip-navy"><?= count($schedules) ?> Jadwal</span>
        </div>

        <?php if (empty($schedules)): ?>
            <div class="empty-state">
                <h3>Belum ada jadwal pada filter ini</h3>
                <p>Ubah pilihan biro atau hari untuk melihat jadwal kelas lainnya.</p>
                <a class="btn btn-outline" href="/dashboard?tab=schedules">Tampilkan Semua Jadwal</a>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hari &amp; Jam</th>
                            <th>Kelas</th>
                            <th>Dosen Pengampu</th>
                            <th>Ruang / Mode</th>
                            <th>Tautan Zoom</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $s): ?>
                            <tr>
                                <td>
                                    <strong><?= View::e($s['day_of_week']) ?></strong><br>
                                    <span class="mono" style="font-size: 0.82rem; color: var(--ink-muted);">
                                        <?= View::e($s['start_time']) ?> - <?= View::e($s['end_time']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="mono" style="font-weight: 700;"><?= View::e($s['class_code']) ?></span>
                                    <div><?= View::e($s['class_name']) ?></div>
                                    <small style="color: var(--ink-muted);"><?= View::e($s['bureau_name']) ?></small>
                                </td>
                                <td><?= View::e($s['lecturer_name']) ?></td>
                                <td>
                                    <div><?= View::e($s['room']) ?></div>
                                    <span class="status-chip chip-teal"><?= View::e(strtoupper($s['delivery_mode'])) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($s['zoom_join_url'])): ?>
                                        <a class="btn btn-primary btn-sm" href="<?= View::e($s['zoom_join_url']) ?>" target="_blank" rel="noopener">Gabung Zoom</a>
                                        <?php if (!empty($s['zoom_passcode'])): ?>
                                            <div class="mono" style="font-size: 0.78rem; margin-top: 4px; color: var(--ink-muted);">
                                                Passcode: <?= View::e($s['zoom_passcode']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--ink-muted); font-size: 0.85rem;">Tatap muka / belum ada link</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($activeTab === 'overview' || $activeTab === 'classes'): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2>Daftar Kelas</h2>
            <span class="status-chip chip-teal"><?= count($classes) ?> Kelas Aktif</span>
        </div>

        <?php if (empty($classes)): ?>
            <div class="empty-state">
                <h3>Belum ada kelas tersedia</h3>
                <p>Hubungi admin biro jika kelas untuk program Anda belum dipublikasikan.</p>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Kelas</th>
                            <th>Biro</th>
                            <th>Semester &amp; SKS</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $c): ?>
                            <?php $isJoined = in_array((int) $c['id'], $enrolledIds, true); ?>
                            <tr>
                                <td class="mono"><strong><?= View::e($c['code']) ?></strong></td>
                                <td>
                                    <strong><?= View::e($c['name']) ?></strong>
                                    <?php if (!empty($c['description'])): ?>
                                        <div style="font-size: 0.84rem; color: var(--ink-muted); margin-top: 4px;">
                                            <?= View::e($c['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= View::e($c['bureau_name']) ?></td>
                                <td>
                                    <div><?= View::e($c['semester']) ?></div>
                                    <span class="mono" style="font-size: 0.8rem; color: var(--ink-muted);">
                                        <?= (int) $c['credits'] ?> SKS : <?= (int) $c['material_count'] ?> Materi
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="/dashboard/enroll">
                                        <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                                        <input type="hidden" name="class_id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn-sm <?= $isJoined ? 'btn-outline' : 'btn-primary' ?>">
                                            <?= $isJoined ? 'Terdaftar (Keluar)' : 'Ikuti Kelas' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($activeTab === 'overview' || $activeTab === 'materials'): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2>Materi Pembelajaran</h2>
            <span class="status-chip chip-navy"><?= count($materials) ?> Modul</span>
        </div>

        <?php if (empty($materials)): ?>
            <div class="empty-state">
                <h3>Belum ada materi diunggah</h3>
                <p>Materi akan muncul di sini setelah diunggah oleh admin biro atau dosen pengampu.</p>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pertemuan</th>
                            <th>Kelas</th>
                            <th>Judul &amp; Ringkasan</th>
                            <th>Tautan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materials as $m): ?>
                            <tr>
                                <td class="mono">Pertemuan <?= (int) $m['meeting_number'] ?></td>
                                <td>
                                    <span class="mono"><strong><?= View::e($m['class_code']) ?></strong></span>
                                    <div style="font-size: 0.82rem; color: var(--ink-muted);"><?= View::e($m['class_name']) ?></div>
                                </td>
                                <td>
                                    <strong><?= View::e($m['title']) ?></strong>
                                    <?php if (!empty($m['summary'])): ?>
                                        <div style="font-size: 0.85rem; color: var(--ink-muted); margin-top: 4px;"><?= View::e($m['summary']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($m['resource_url'])): ?>
                                        <a class="btn btn-outline btn-sm" href="<?= View::e($m['resource_url']) ?>" target="_blank" rel="noopener">Buka Materi</a>
                                    <?php else: ?>
                                        <span style="color: var(--ink-muted); font-size: 0.85rem;">Tidak ada tautan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($activeTab === 'zoom'): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2>Daftar Sesi Zoom Kelas</h2>
            <span class="status-chip chip-teal"><?= count($zooms) ?> Sesi</span>
        </div>

        <?php if (empty($zooms)): ?>
            <div class="empty-state">
                <h3>Belum ada kelas Zoom terjadwal</h3>
                <p>Admin biro akan menjadwalkan sesi Zoom saat pertemuan daring berlangsung.</p>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Topik Sesi</th>
                            <th>Kelas</th>
                            <th>Waktu &amp; Durasi</th>
                            <th>Passcode</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zooms as $z): ?>
                            <tr>
                                <td><strong><?= View::e($z['topic']) ?></strong></td>
                                <td><?= !empty($z['class_code']) ? View::e($z['class_code'] . ' - ' . $z['class_name']) : View::e($z['bureau_name']) ?></td>
                                <td class="mono" style="font-size: 0.84rem;">
                                    <?= View::e($z['start_time']) ?><br>
                                    <?= (int) $z['duration_minutes'] ?> menit
                                </td>
                                <td class="mono"><?= View::e($z['passcode'] ?: '-') ?></td>
                                <td>
                                    <a class="btn btn-primary btn-sm" href="<?= View::e($z['join_url']) ?>" target="_blank" rel="noopener">Buka Zoom</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
