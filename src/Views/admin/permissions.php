<?php
declare(strict_types=1);

use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $bureaus */
/** @var array<int, array<string, mixed>> $allUsers */
/** @var array<string, string> $settings */
?>

<section class="surface-card">
    <div class="card-head">
        <h2>Identitas Institusi (Halaman Welcome &amp; Header)</h2>
    </div>
    <form method="POST" action="/admin/settings/save" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
        <div class="form-row-2">
            <div class="field">
                <label for="inst-name">Nama Institusi / Kampus / Lembaga</label>
                <input id="inst-name" name="institution_name" type="text" value="<?= View::e($settings['institution_name'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="inst-tag">Tagline Portal</label>
                <input id="inst-tag" name="institution_tagline" type="text" value="<?= View::e($settings['institution_tagline'] ?? '') ?>" required>
            </div>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Simpan Identitas Sistem</button>
        </div>
    </form>
</section>

<div class="role-split" style="margin-bottom: 22px;">
    <section class="surface-card" style="margin-bottom: 0;">
        <div class="card-head">
            <h3>Tambah Biro / Unit Baru</h3>
        </div>
        <form method="POST" action="/admin/bureaus/save" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
            <div class="field">
                <label for="bur-code">Kode Biro</label>
                <input id="bur-code" name="code" type="text" placeholder="Contoh: BIRO-FEB" required>
            </div>
            <div class="field">
                <label for="bur-name">Nama Biro</label>
                <input id="bur-name" name="name" type="text" placeholder="Contoh: Biro Ekonomi & Bisnis" required>
            </div>
            <div class="field">
                <label for="bur-desc">Keterangan</label>
                <input id="bur-desc" name="description" type="text" placeholder="Lingkup kelas dan program biro">
            </div>
            <div>
                <button type="submit" class="btn btn-secondary">Tambah Biro</button>
            </div>
        </form>
    </section>

    <section class="surface-card" style="margin-bottom: 0;">
        <div class="card-head">
            <h3>Buat Akun Admin Biro / Super Admin</h3>
        </div>
        <form method="POST" action="/admin/permissions/create-admin" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
            <div class="form-row-2">
                <div class="field">
                    <label for="adm-name">Nama Lengkap</label>
                    <input id="adm-name" name="full_name" type="text" required>
                </div>
                <div class="field">
                    <label for="adm-email">Email Login (/admin)</label>
                    <input id="adm-email" name="email" type="email" required>
                </div>
            </div>
            <div class="form-row-2">
                <div class="field">
                    <label for="adm-pass">Kata Sandi</label>
                    <input id="adm-pass" name="password" type="password" minlength="8" required>
                </div>
                <div class="field">
                    <label for="adm-role">Peran</label>
                    <select id="adm-role" name="role">
                        <option value="bureau_admin">Admin Biro</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="adm-bureau">Biro yang Dikelola (Wajib untuk Admin Biro)</label>
                <select id="adm-bureau" name="bureau_id">
                    <option value="">Pilih Biro</option>
                    <?php foreach ($bureaus as $b): ?>
                        <option value="<?= (int) $b['id'] ?>"><?= View::e($b['code'] . ' - ' . $b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 14px;">
                <label class="checkbox-label"><input type="checkbox" name="can_create" value="1" checked> Boleh Tambah</label>
                <label class="checkbox-label"><input type="checkbox" name="can_update" value="1" checked> Boleh Ubah</label>
                <label class="checkbox-label"><input type="checkbox" name="can_delete" value="1"> Boleh Hapus</label>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Simpan Akun Admin</button>
            </div>
        </form>
    </section>
</div>

<section class="surface-card">
    <div class="card-head">
        <h2>Atur Siapa yang Berhak Tambah, Ubah &amp; Hapus (RBAC)</h2>
        <span class="status-chip chip-navy"><?= count($allUsers) ?> Pengguna Terdaftar</span>
    </div>
    <p style="margin: 0 0 16px; color: var(--ink-muted); font-size: 0.9rem;">
        Ubah peran akun, biro penugasan, serta hak Tambah / Ubah / Hapus untuk setiap pengelola. Semua admin tetap login melalui satu halaman <code class="mono">/admin</code>.
    </p>

    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Peran</th>
                    <th>Biro</th>
                    <th>Hak CRUD</th>
                    <th>Status</th>
                    <th>Simpan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allUsers as $u): ?>
                    <?php $isSelf = (int) $u['id'] === (int) $admin['id']; ?>
                    <tr>
                        <form method="POST" action="/admin/permissions/update">
                            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <td>
                                <strong><?= View::e($u['full_name']) ?></strong>
                                <div class="mono" style="font-size: 0.78rem; color: var(--ink-muted);"><?= View::e($u['email']) ?></div>
                            </td>
                            <td>
                                <select name="role" aria-label="Peran <?= View::e($u['full_name']) ?>" <?= $isSelf ? 'disabled' : '' ?>>
                                    <option value="super_admin" <?= $u['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                    <option value="bureau_admin" <?= $u['role'] === 'bureau_admin' ? 'selected' : '' ?>>Admin Biro</option>
                                    <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User Umum</option>
                                </select>
                            </td>
                            <td>
                                <select name="bureau_id" aria-label="Biro <?= View::e($u['full_name']) ?>" <?= $isSelf ? 'disabled' : '' ?>>
                                    <option value="">Semua / Tidak Ada</option>
                                    <?php foreach ($bureaus as $b): ?>
                                        <option value="<?= (int) $b['id'] ?>" <?= (int) ($u['bureau_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
                                            <?= View::e($b['code']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                                    <label class="checkbox-label" style="min-height: 36px; font-size: 0.82rem;">
                                        <input type="checkbox" name="can_create" value="1" <?= (bool) $u['can_create'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Tambah
                                    </label>
                                    <label class="checkbox-label" style="min-height: 36px; font-size: 0.82rem;">
                                        <input type="checkbox" name="can_update" value="1" <?= (bool) $u['can_update'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Ubah
                                    </label>
                                    <label class="checkbox-label" style="min-height: 36px; font-size: 0.82rem;">
                                        <input type="checkbox" name="can_delete" value="1" <?= (bool) $u['can_delete'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Hapus
                                    </label>
                                </div>
                            </td>
                            <td>
                                <label class="checkbox-label" style="min-height: 36px; font-size: 0.82rem;">
                                    <input type="checkbox" name="is_active" value="1" <?= (bool) $u['is_active'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>> Aktif
                                </label>
                            </td>
                            <td>
                                <?php if ($isSelf): ?>
                                    <span class="status-chip chip-teal">Akun Anda</span>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                <?php endif; ?>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
