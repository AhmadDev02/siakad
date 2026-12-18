<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $bureaus */
/** @var array<int, array<string, mixed>> $logs */
/** @var int|null $filterBureau */
/** @var string $filterAction */
/** @var string $search */
$isSuper = Auth::isSuperAdmin($admin);
$actions = ['LOGIN', 'LOGOUT', 'CREATE', 'UPDATE', 'DELETE', 'PERMISSION_UPDATE', 'ZOOM_SYNC'];
?>

<form method="GET" action="/admin/logs" class="surface-card filter-bar" style="padding: 16px 20px;">
    <?php if ($isSuper): ?>
        <div class="field" style="min-width: 190px;">
            <label for="log-bureau">Biro</label>
            <select id="log-bureau" name="bureau_id">
                <option value="">Semua Biro</option>
                <?php foreach ($bureaus as $b): ?>
                    <option value="<?= (int) $b['id'] ?>" <?= (int) $filterBureau === (int) $b['id'] ? 'selected' : '' ?>>
                        <?= View::e($b['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="field" style="min-width: 170px;">
        <label for="log-action">Jenis Aksi</label>
        <select id="log-action" name="action">
            <option value="">Semua Aksi</option>
            <?php foreach ($actions as $act): ?>
                <option value="<?= View::e($act) ?>" <?= $filterAction === $act ? 'selected' : '' ?>><?= View::e($act) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field" style="min-width: 220px; flex: 1;">
        <label for="log-search">Cari Nama Admin / Aktivitas</label>
        <input id="log-search" name="q" type="search" value="<?= View::e($search) ?>" placeholder="Ketik nama admin atau deskripsi...">
    </div>

    <button type="submit" class="btn btn-primary">Saring Log</button>
    <a class="btn btn-outline" href="/admin/logs">Reset</a>
</form>

<section class="surface-card">
    <div class="card-head">
        <h2>Riwayat Log Pengerjaan Admin</h2>
        <span class="status-chip chip-navy"><?= count($logs) ?> Catatan</span>
    </div>

    <?php if (empty($logs)): ?>
        <div class="empty-state">
            <h3>Belum ada catatan aktivitas yang cocok</h3>
            <p>Coba reset filter pencarian atau lakukan operasi CRUD di panel admin.</p>
            <a class="btn btn-outline" href="/admin/logs">Tampilkan Semua Log</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Admin</th>
                        <th>Biro</th>
                        <th>Aksi</th>
                        <th>Ringkasan Pengerjaan</th>
                        <th>IP &amp; Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="mono" style="font-size: 0.8rem;"><?= View::e($log['created_at']) ?></td>
                            <td>
                                <strong><?= View::e($log['admin_name']) ?></strong>
                                <div style="font-size: 0.78rem; color: var(--ink-muted);"><?= View::e($log['admin_role']) ?></div>
                            </td>
                            <td><?= View::e($log['bureau_name'] ?? 'Lintas Biro') ?></td>
                            <td>
                                <?php
                                $chipClass = match ($log['action']) {
                                    'CREATE', 'ZOOM_SYNC' => 'chip-success',
                                    'UPDATE', 'PERMISSION_UPDATE' => 'chip-teal',
                                    'DELETE' => 'chip-danger',
                                    default => 'chip-navy',
                                };
                                ?>
                                <span class="status-chip <?= $chipClass ?> mono"><?= View::e($log['action']) ?></span>
                            </td>
                            <td>
                                <div><?= View::e($log['description']) ?></div>
                                <small class="mono" style="color: var(--ink-muted);">
                                    <?= View::e($log['entity_type']) ?><?= $log['entity_id'] ? ' #' . View::e($log['entity_id']) : '' ?>
                                </small>
                            </td>
                            <td>
                                <div class="mono" style="font-size: 0.78rem; color: var(--ink-muted); margin-bottom: 6px;"><?= View::e($log['ip_address']) ?></div>
                                <?php if (!empty($log['before_data']) || !empty($log['after_data'])): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm"
                                        data-log-detail
                                        data-log-desc="<?= View::e($log['description']) ?>"
                                        data-log-before="<?= View::e($log['before_data'] ?? '') ?>"
                                        data-log-after="<?= View::e($log['after_data'] ?? '') ?>"
                                    >
                                        Detail Data
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<dialog id="log-detail-dialog" class="modal-box" aria-labelledby="log-detail-title">
    <div class="card-head">
        <h3 id="log-detail-title">Detail Perubahan Data</h3>
        <button type="button" class="btn btn-outline btn-sm" data-close-dialog>Tutup</button>
    </div>
    <div class="form-grid">
        <div>
            <strong style="font-size: 0.85rem;">Data Sebelumnya (Before):</strong>
            <pre id="log-before-json" class="json-preview"></pre>
        </div>
        <div>
            <strong style="font-size: 0.85rem;">Data Sesudahnya (After):</strong>
            <pre id="log-after-json" class="json-preview"></pre>
        </div>
    </div>
</dialog>
