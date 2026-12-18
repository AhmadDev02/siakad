<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $bureaus */
/** @var array<int, array<string, mixed>> $lecturers */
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
            <h2><?= $editing ? 'Edit Data Dosen: ' . View::e($editRow['full_name']) : 'Tambah Dosen Pengampu' ?></h2>
            <?php if ($editing): ?>
                <a class="btn btn-outline btn-sm" href="/admin/lecturers">Batal Edit</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="/admin/lecturers/save" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= $editing ? (int) $editRow['id'] : 0 ?>">

            <div class="form-row-2">
                <div class="field">
                    <label for="lec-nidn">NIDN / Nomor Induk Dosen</label>
                    <input id="lec-nidn" name="nidn" type="text" value="<?= View::e($editRow['nidn'] ?? '') ?>" placeholder="Contoh: 0412088901" required>
                </div>

                <div class="field">
                    <label for="lec-name">Nama Lengkap &amp; Gelar</label>
                    <input id="lec-name" name="full_name" type="text" value="<?= View::e($editRow['full_name'] ?? '') ?>" placeholder="Nama lengkap dosen" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="lec-bureau">Biro</label>
                    <?php if ($isSuper): ?>
                        <select id="lec-bureau" name="bureau_id" required>
                            <?php foreach ($bureaus as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= (int) ($editRow['bureau_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= View::e($b['code'] . ' - ' . $b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="lec-bureau" type="text" value="<?= View::e($admin['bureau_name'] ?? '') ?>" readonly>
                        <input type="hidden" name="bureau_id" value="<?= (int) $admin['bureau_id'] ?>">
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="lec-expertise">Bidang Keahlian</label>
                    <input id="lec-expertise" name="expertise" type="text" value="<?= View::e($editRow['expertise'] ?? '') ?>" placeholder="Contoh: Sistem Terdistribusi">
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="lec-email">Email</label>
                    <input id="lec-email" name="email" type="email" value="<?= View::e($editRow['email'] ?? '') ?>" placeholder="dosen@institusi.ac.id">
                </div>

                <div class="field">
                    <label for="lec-phone">Telepon</label>
                    <input id="lec-phone" name="phone" type="text" value="<?= View::e($editRow['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                </div>
            </div>

            <label class="checkbox-label">
                <input type="checkbox" name="is_active" value="1" <?= !$editing || (bool) ($editRow['is_active'] ?? true) ? 'checked' : '' ?>>
                Dosen aktif mengajar
            </label>

            <div>
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan Dosen' : 'Tambahkan Dosen' ?></button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="surface-card">
    <div class="card-head">
        <h2>Daftar Dosen</h2>
        <span class="status-chip chip-navy"><?= count($lecturers) ?> Dosen</span>
    </div>

    <?php if (empty($lecturers)): ?>
        <div class="empty-state">
            <h3>Belum ada data dosen</h3>
            <p>Tambahkan dosen terlebih dahulu sebelum mengatur jadwal mengajar.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIDN</th>
                        <th>Nama Dosen</th>
                        <th>Biro</th>
                        <th>Keahlian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lecturers as $l): ?>
                        <tr>
                            <td class="mono"><?= View::e($l['nidn']) ?></td>
                            <td>
                                <strong><?= View::e($l['full_name']) ?></strong>
                                <div style="font-size: 0.82rem; color: var(--ink-muted);"><?= View::e($l['email'] ?? '-') ?></div>
                            </td>
                            <td><?= View::e($l['bureau_name']) ?></td>
                            <td><?= View::e($l['expertise'] ?: '-') ?></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($canUpdate): ?>
                                        <a class="btn btn-outline btn-sm" href="/admin/lecturers?edit=<?= (int) $l['id'] ?>">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/admin/lecturers/delete" data-confirm="Hapus data dosen <?= View::e($l['full_name']) ?>?">
                                            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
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
