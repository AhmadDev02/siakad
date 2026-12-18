<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<int, array<string, mixed>> $lecturers */
/** @var array<int, array<string, mixed>> $zooms */
/** @var array<int, array<string, mixed>> $schedules */
/** @var array<string, mixed>|null $editRow */
$canCreate = Auth::can($admin, 'create');
$canUpdate = Auth::can($admin, 'update');
$canDelete = Auth::can($admin, 'delete');
$editing = $editRow !== null;
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>

<?php if (($editing && $canUpdate) || (!$editing && $canCreate)): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2><?= $editing ? 'Edit Jadwal Kelas' : 'Tambah Jadwal Kelas & Dosen' ?></h2>
            <?php if ($editing): ?>
                <a class="btn btn-outline btn-sm" href="/admin/schedules">Batal Edit</a>
            <?php endif; ?>
        </div>

        <?php if (empty($classes) || empty($lecturers)): ?>
            <div class="alert alert-info" style="margin-bottom: 0;">
                Pastikan data <a href="/admin/classes">Kelas</a> dan <a href="/admin/lecturers">Dosen</a> pada biro Anda sudah tersedia sebelum membuat jadwal.
            </div>
        <?php else: ?>
            <form method="POST" action="/admin/schedules/save" class="form-grid">
                <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                <input type="hidden" name="id" value="<?= $editing ? (int) $editRow['id'] : 0 ?>">

                <div class="form-row-2">
                    <div class="field">
                        <label for="sch-class">Kelas</label>
                        <select id="sch-class" name="class_id" required>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) ($editRow['class_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= View::e($c['code'] . ' - ' . $c['name'] . ' (' . $c['bureau_name'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="sch-lecturer">Dosen Pengampu</label>
                        <select id="sch-lecturer" name="lecturer_id" required>
                            <?php foreach ($lecturers as $l): ?>
                                <option value="<?= (int) $l['id'] ?>" <?= (int) ($editRow['lecturer_id'] ?? 0) === (int) $l['id'] ? 'selected' : '' ?>>
                                    <?= View::e($l['full_name'] . ' (' . $l['nidn'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="sch-day">Hari</label>
                        <select id="sch-day" name="day_of_week" required>
                            <?php foreach ($days as $d): ?>
                                <option value="<?= View::e($d) ?>" <?= ($editRow['day_of_week'] ?? 'Senin') === $d ? 'selected' : '' ?>><?= View::e($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="sch-mode">Mode Perkuliahan</label>
                        <select id="sch-mode" name="delivery_mode" required>
                            <option value="hybrid" <?= ($editRow['delivery_mode'] ?? 'hybrid') === 'hybrid' ? 'selected' : '' ?>>Hybrid (Ruang &amp; Zoom)</option>
                            <option value="online" <?= ($editRow['delivery_mode'] ?? '') === 'online' ? 'selected' : '' ?>>Online (Zoom)</option>
                            <option value="offline" <?= ($editRow['delivery_mode'] ?? '') === 'offline' ? 'selected' : '' ?>>Tatap Muka (Offline)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="sch-start">Jam Mulai</label>
                        <input id="sch-start" name="start_time" type="time" value="<?= View::e($editRow['start_time'] ?? '08:30') ?>" required>
                    </div>

                    <div class="field">
                        <label for="sch-end">Jam Selesai</label>
                        <input id="sch-end" name="end_time" type="time" value="<?= View::e($editRow['end_time'] ?? '10:10') ?>" required>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="sch-room">Ruang / Lokasi</label>
                        <input id="sch-room" name="room" type="text" value="<?= View::e($editRow['room'] ?? 'Ruang Akademik') ?>" required>
                    </div>

                    <div class="field">
                        <label for="sch-zoom">Tautkan Sesi Zoom (Opsional)</label>
                        <select id="sch-zoom" name="zoom_meeting_id">
                            <option value="">Tanpa Sesi Zoom</option>
                            <?php foreach ($zooms as $z): ?>
                                <option value="<?= (int) $z['id'] ?>" <?= (int) ($editRow['zoom_meeting_id'] ?? 0) === (int) $z['id'] ? 'selected' : '' ?>>
                                    <?= View::e($z['topic'] . ' (' . $z['zoom_id'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="sch-notes">Catatan Jadwal</label>
                    <input id="sch-notes" name="notes" type="text" value="<?= View::e($editRow['notes'] ?? '') ?>" placeholder="Contoh: Wajib hadir 10 menit sebelum sesi dimulai">
                </div>

                <div>
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan Jadwal' : 'Tambahkan Jadwal' ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="surface-card">
    <div class="card-head">
        <h2>Daftar Jadwal Kelas &amp; Dosen</h2>
        <span class="status-chip chip-navy"><?= count($schedules) ?> Jadwal</span>
    </div>

    <?php if (empty($schedules)): ?>
        <div class="empty-state">
            <h3>Belum ada jadwal kuliah</h3>
            <p>Gunakan formulir di atas untuk menjadwalkan kelas, dosen pengampu, dan sesi Zoom.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Kelas</th>
                        <th>Dosen</th>
                        <th>Ruang &amp; Zoom</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $s): ?>
                        <tr>
                            <td>
                                <strong><?= View::e($s['day_of_week']) ?></strong>
                                <div class="mono" style="font-size: 0.82rem; color: var(--ink-muted);"><?= View::e($s['start_time']) ?> - <?= View::e($s['end_time']) ?></div>
                            </td>
                            <td>
                                <span class="mono"><strong><?= View::e($s['class_code']) ?></strong></span>
                                <div><?= View::e($s['class_name']) ?></div>
                                <small style="color: var(--ink-muted);"><?= View::e($s['bureau_name']) ?></small>
                            </td>
                            <td><?= View::e($s['lecturer_name']) ?></td>
                            <td>
                                <div><?= View::e($s['room']) ?></div>
                                <span class="status-chip chip-teal"><?= View::e(strtoupper($s['delivery_mode'])) ?></span>
                                <?php if (!empty($s['zoom_join_url'])): ?>
                                    <div style="margin-top: 6px;">
                                        <a href="<?= View::e($s['zoom_join_url']) ?>" target="_blank" rel="noopener">Buka Link Zoom</a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($canUpdate): ?>
                                        <a class="btn btn-outline btn-sm" href="/admin/schedules?edit=<?= (int) $s['id'] ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/admin/schedules/delete" data-confirm="Hapus jadwal kelas <?= View::e($s['class_code']) ?> ini?">
                                            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
