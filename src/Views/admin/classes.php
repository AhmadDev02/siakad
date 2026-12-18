<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $bureaus */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<string, mixed>|null $editRow */
$isSuper = Auth::isSuperAdmin($admin);
$canCreate = Auth::can($admin, 'create');
$canUpdate = Auth::can($admin, 'update');
$canDelete = Auth::can($admin, 'delete');
$editing = $editRow !== null;
?>

<?php if (($editing && $canUpdate) || (!$editing && $canCreate)): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2><?= $editing ? 'Edit Kelas: ' . View::e($editRow['code']) : 'Tambah Kelas Baru' ?></h2>
            <?php if ($editing): ?>
                <a class="btn btn-outline btn-sm" href="/admin/classes">Batal Edit</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="/admin/classes/save" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= $editing ? (int) $editRow['id'] : 0 ?>">

            <div class="form-row-2">
                <div class="field">
                    <label for="class-code">Kode Kelas</label>
                    <input id="class-code" name="code" type="text" value="<?= View::e($editRow['code'] ?? '') ?>" placeholder="Contoh: IF-302" required>
                </div>

                <div class="field">
                    <label for="class-name">Nama Kelas / Mata Kuliah</label>
                    <input id="class-name" name="name" type="text" value="<?= View::e($editRow['name'] ?? '') ?>" placeholder="Nama mata kuliah atau kelas" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="class-bureau">Biro Pengelola</label>
                    <?php if ($isSuper): ?>
                        <select id="class-bureau" name="bureau_id" required>
                            <?php foreach ($bureaus as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= (int) ($editRow['bureau_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= View::e($b['code'] . ' - ' . $b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="class-bureau" type="text" value="<?= View::e($admin['bureau_name'] ?? '') ?>" readonly>
                        <input type="hidden" name="bureau_id" value="<?= (int) $admin['bureau_id'] ?>">
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="class-semester">Semester / Periode</label>
                    <input id="class-semester" name="semester" type="text" value="<?= View::e($editRow['semester'] ?? 'Ganjil 2026/2027') ?>" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="class-credits">Bobot SKS</label>
                    <input id="class-credits" name="credits" type="number" min="1" max="12" value="<?= (int) ($editRow['credits'] ?? 3) ?>" required>
                </div>

                <div class="field">
                    <label for="class-capacity">Kapasitas Peserta</label>
                    <input id="class-capacity" name="capacity" type="number" min="1" max="500" value="<?= (int) ($editRow['capacity'] ?? 40) ?>" required>
                </div>
            </div>

            <div class="field">
                <label for="class-desc">Deskripsi Singkat</label>
                <textarea id="class-desc" name="description" placeholder="Ringkasan silabus atau tujuan kelas"><?= View::e($editRow['description'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-label">
                <input type="checkbox" name="is_active" value="1" <?= !$editing || (bool) ($editRow['is_active'] ?? true) ? 'checked' : '' ?>>
                Aktifkan kelas agar terlihat di dashboard peserta dan API mobile
            </label>

            <div>
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan Kelas' : 'Tambahkan Kelas' ?></button>
            </div>
        </form>
    </section>
<?php else: ?>
    <div class="alert alert-info">
        Akun Anda tidak memiliki izin <?= $editing ? 'mengubah' : 'menambahkan' ?> data kelas. Anda tetap dapat melihat daftar kelas biro Anda di bawah ini.
    </div>
<?php endif; ?>

<section class="surface-card">
    <div class="card-head">
        <h2>Daftar Kelas</h2>
        <span class="status-chip chip-navy"><?= count($classes) ?> Kelas</span>
    </div>

    <?php if (empty($classes)): ?>
        <div class="empty-state">
            <h3>Belum ada data kelas</h3>
            <p>Tambahkan kelas pertama melalui formulir di atas untuk mulai menyusun jadwal dan materi.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kelas</th>
                        <th>Biro</th>
                        <th>SKS / Kapasitas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $c): ?>
                        <tr>
                            <td class="mono"><strong><?= View::e($c['code']) ?></strong></td>
                            <td>
                                <strong><?= View::e($c['name']) ?></strong>
                                <div style="font-size: 0.82rem; color: var(--ink-muted);"><?= View::e($c['semester']) ?></div>
                            </td>
                            <td><?= View::e($c['bureau_name']) ?></td>
                            <td class="mono"><?= (int) $c['credits'] ?> SKS / <?= (int) $c['capacity'] ?> kursi</td>
                            <td>
                                <span class="status-chip <?= (bool) $c['is_active'] ? 'chip-success' : 'chip-warning' ?>">
                                    <?= (bool) $c['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($canUpdate): ?>
                                        <a class="btn btn-outline btn-sm" href="/admin/classes?edit=<?= (int) $c['id'] ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/admin/classes/delete" data-confirm="Hapus kelas <?= View::e($c['code']) ?>? Semua jadwal dan materi terkait ikut terhapus.">
                                            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!$canUpdate && !$canDelete): ?>
                                        <span style="font-size: 0.82rem; color: var(--ink-muted);">Hanya lihat</span>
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
