<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<int, array<string, mixed>> $materials */
/** @var array<string, mixed>|null $editRow */
$canCreate = Auth::can($admin, 'create');
$canUpdate = Auth::can($admin, 'update');
$canDelete = Auth::can($admin, 'delete');
$editing = $editRow !== null;
?>

<?php if (($editing && $canUpdate) || (!$editing && $canCreate)): ?>
    <section class="surface-card">
        <div class="card-head">
            <h2><?= $editing ? 'Edit Materi: ' . View::e($editRow['title']) : 'Tambah Materi Pembelajaran' ?></h2>
            <?php if ($editing): ?>
                <a class="btn btn-outline btn-sm" href="/admin/materials">Batal Edit</a>
            <?php endif; ?>
        </div>

        <?php if (empty($classes)): ?>
            <div class="alert alert-info" style="margin-bottom: 0;">
                Belum ada kelas pada biro Anda. <a href="/admin/classes">Buat kelas terlebih dahulu</a> sebelum menambahkan materi.
            </div>
        <?php else: ?>
            <form method="POST" action="/admin/materials/save" class="form-grid">
                <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                <input type="hidden" name="id" value="<?= $editing ? (int) $editRow['id'] : 0 ?>">

                <div class="form-row-2">
                    <div class="field">
                        <label for="mat-class">Kelas</label>
                        <select id="mat-class" name="class_id" required>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) ($editRow['class_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= View::e($c['code'] . ' - ' . $c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="mat-meeting">Pertemuan Ke</label>
                        <input id="mat-meeting" name="meeting_number" type="number" min="1" max="32" value="<?= (int) ($editRow['meeting_number'] ?? 1) ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="mat-title">Judul Materi</label>
                    <input id="mat-title" name="title" type="text" value="<?= View::e($editRow['title'] ?? '') ?>" placeholder="Contoh: Modul 2: State Management Flutter" required>
                </div>

                <div class="field">
                    <label for="mat-url">Tautan Berkas / Slide / Video (URL)</label>
                    <input id="mat-url" name="resource_url" type="url" value="<?= View::e($editRow['resource_url'] ?? '') ?>" placeholder="https://...">
                </div>

                <div class="field">
                    <label for="mat-summary">Ringkasan Materi</label>
                    <textarea id="mat-summary" name="summary" placeholder="Penjelasan singkat isi modul atau tugas"><?= View::e($editRow['summary'] ?? '') ?></textarea>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan Materi' : 'Publikasikan Materi' ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="surface-card">
    <div class="card-head">
        <h2>Daftar Materi Pembelajaran</h2>
        <span class="status-chip chip-navy"><?= count($materials) ?> Materi</span>
    </div>

    <?php if (empty($materials)): ?>
        <div class="empty-state">
            <h3>Belum ada materi tersedia</h3>
            <p>Unggah tautan modul atau ringkasan materi untuk peserta kelas.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pertemuan</th>
                        <th>Kelas</th>
                        <th>Judul Materi</th>
                        <th>Tautan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td class="mono">Pertemuan <?= (int) $m['meeting_number'] ?></td>
                            <td><span class="mono"><strong><?= View::e($m['class_code']) ?></strong></span><br><small><?= View::e($m['class_name']) ?></small></td>
                            <td>
                                <strong><?= View::e($m['title']) ?></strong>
                                <?php if (!empty($m['summary'])): ?>
                                    <div style="font-size: 0.84rem; color: var(--ink-muted); margin-top: 4px;"><?= View::e($m['summary']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($m['resource_url'])): ?>
                                    <a class="btn btn-outline btn-sm" href="<?= View::e($m['resource_url']) ?>" target="_blank" rel="noopener">Buka Berkas</a>
                                <?php else: ?>
                                    <span style="color: var(--ink-muted); font-size: 0.84rem;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($canUpdate): ?>
                                        <a class="btn btn-outline btn-sm" href="/admin/materials?edit=<?= (int) $m['id'] ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/admin/materials/delete" data-confirm="Hapus materi ini?">
                                            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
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
