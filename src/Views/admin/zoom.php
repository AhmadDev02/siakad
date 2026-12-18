<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<int, array<string, mixed>> $bureaus */
/** @var array<int, array<string, mixed>> $classes */
/** @var array<int, array<string, mixed>> $zooms */
/** @var array<string, string> $settings */
/** @var bool $zoomConfigured */
/** @var string $zoomSource */
$isSuper = Auth::isSuperAdmin($admin);
$canCreate = Auth::can($admin, 'create');
$canDelete = Auth::can($admin, 'delete');
?>

<div class="surface-card" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
    <div>
        <h2 style="margin: 0 0 6px;">Status Koneksi Zoom API</h2>
        <p style="margin: 0; color: var(--ink-muted); font-size: 0.92rem;">
            Sumber kredensial: <strong><?= View::e($zoomSource) ?></strong>
        </p>
    </div>
    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
        <span class="status-chip <?= $zoomConfigured ? 'chip-success' : 'chip-warning' ?>">
            <?= $zoomConfigured ? 'OAuth Zoom Siap' : 'Token Zoom Belum Diisi' ?>
        </span>
        <?php if ($canCreate && $zoomConfigured): ?>
            <form method="POST" action="/admin/zoom/sync">
                <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                <input type="hidden" name="bureau_id" value="<?= (int) ($admin['bureau_id'] ?? ($bureaus[0]['id'] ?? 1)) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Sinkronkan dari Zoom API</button>
            </form>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary btn-sm" data-open-dialog="zoom-token-guide">
            Cara Ambil Token Zoom
        </button>
    </div>
</div>

<?php if ($canCreate): ?>
    <section class="surface-card">
        <div class="card-head">
            <h3>Buat Jadwal Kelas Zoom</h3>
        </div>

        <form method="POST" action="/admin/zoom/save" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">

            <div class="form-row-2">
                <div class="field">
                    <label for="creation_mode">Metode Pembuatan</label>
                    <select id="creation_mode" name="creation_mode">
                        <option value="api" <?= $zoomConfigured ? 'selected' : '' ?>>Otomatis via Zoom API (Server-to-Server OAuth)</option>
                        <option value="manual" <?= !$zoomConfigured ? 'selected' : '' ?>>Simpan Link Zoom Manual</option>
                    </select>
                </div>

                <div class="field">
                    <label for="zoom-bureau">Biro</label>
                    <?php if ($isSuper): ?>
                        <select id="zoom-bureau" name="bureau_id" required>
                            <?php foreach ($bureaus as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= View::e($b['code'] . ' - ' . $b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="zoom-bureau" type="text" value="<?= View::e($admin['bureau_name'] ?? '') ?>" readonly>
                        <input type="hidden" name="bureau_id" value="<?= (int) $admin['bureau_id'] ?>">
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="zoom-topic">Topik Kelas Zoom</label>
                    <input id="zoom-topic" name="topic" type="text" placeholder="Contoh: Kuliah Umum Pemrograman Mobile" required>
                </div>

                <div class="field">
                    <label for="zoom-class">Tautkan ke Kelas (Opsional)</label>
                    <select id="zoom-class" name="class_id">
                        <option value="">Umum / Tanpa Kelas Spesifik</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= View::e($c['code'] . ' - ' . $c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="zoom-start">Waktu Mulai</label>
                    <input id="zoom-start" name="start_time" type="datetime-local" value="<?= View::e(date('Y-m-d\TH:i', strtotime('+1 day 09:00'))) ?>" required>
                </div>

                <div class="field">
                    <label for="zoom-duration">Durasi (Menit)</label>
                    <input id="zoom-duration" name="duration_minutes" type="number" min="15" max="480" value="90" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="zoom-passcode">Passcode Meeting (Maks 10 karakter)</label>
                    <input id="zoom-passcode" name="passcode" type="text" maxlength="10" placeholder="Contoh: SIAKAD26">
                </div>

                <div class="field" id="manual-url-wrap" hidden>
                    <label for="join_url">Join URL Zoom (Mode Manual)</label>
                    <input id="join_url" name="join_url" type="url" placeholder="https://zoom.us/j/...">
                </div>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Simpan &amp; Buat Kelas Zoom</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="surface-card">
    <div class="card-head">
        <h3>Daftar Kelas Zoom</h3>
        <span class="status-chip chip-teal"><?= count($zooms) ?> Sesi</span>
    </div>

    <?php if (empty($zooms)): ?>
        <div class="empty-state">
            <h3>Belum ada sesi Zoom</h3>
            <p>Buat sesi Zoom baru di atas atau sinkronkan dari akun Zoom Anda.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Topik &amp; ID Zoom</th>
                        <th>Kelas / Biro</th>
                        <th>Waktu</th>
                        <th>Sumber</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zooms as $z): ?>
                        <tr>
                            <td>
                                <strong><?= View::e($z['topic']) ?></strong>
                                <div class="mono" style="font-size: 0.8rem; color: var(--ink-muted);">
                                    ID: <?= View::e($z['zoom_id']) ?> | Passcode: <?= View::e($z['passcode'] ?: '-') ?>
                                </div>
                            </td>
                            <td>
                                <?= !empty($z['class_code']) ? View::e($z['class_code'] . ' - ' . $z['class_name']) : View::e($z['bureau_name']) ?>
                            </td>
                            <td class="mono" style="font-size: 0.82rem;">
                                <?= View::e($z['start_time']) ?><br>
                                <?= (int) $z['duration_minutes'] ?> menit
                            </td>
                            <td>
                                <span class="status-chip <?= $z['source'] === 'zoom_api' ? 'chip-success' : 'chip-navy' ?>">
                                    <?= $z['source'] === 'zoom_api' ? 'Zoom API' : 'Manual' ?>
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-primary btn-sm" href="<?= View::e($z['join_url']) ?>" target="_blank" rel="noopener">Gabung</a>
                                    <?php if (!empty($z['start_url'])): ?>
                                        <a class="btn btn-outline btn-sm" href="<?= View::e($z['start_url']) ?>" target="_blank" rel="noopener">Host Start</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/admin/zoom/delete" data-confirm="Hapus sesi Zoom ini?">
                                            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $z['id'] ?>">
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

<?php if ($isSuper): ?>
    <section class="surface-card">
        <div class="card-head">
            <h3>Konfigurasi Kredensial Zoom Server-to-Server OAuth (Super Admin)</h3>
        </div>
        <p style="margin: 0 0 16px; color: var(--ink-muted); font-size: 0.9rem;">
            Anda dapat mengisi kredensial Zoom di sini (tersimpan di database) atau melalui Environment Variables Vercel (<code class="mono">ZOOM_ACCOUNT_ID</code>, <code class="mono">ZOOM_CLIENT_ID</code>, <code class="mono">ZOOM_CLIENT_SECRET</code>).
        </p>

        <form method="POST" action="/admin/zoom/settings" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">

            <div class="form-row-2">
                <div class="field">
                    <label for="zoom_account_id">Zoom Account ID</label>
                    <input id="zoom_account_id" name="zoom_account_id" type="text" value="<?= View::e($settings['zoom_account_id'] ?? '') ?>" placeholder="Account ID dari Zoom Marketplace">
                </div>

                <div class="field">
                    <label for="zoom_client_id">Zoom Client ID</label>
                    <input id="zoom_client_id" name="zoom_client_id" type="text" value="<?= View::e($settings['zoom_client_id'] ?? '') ?>" placeholder="Client ID">
                </div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="zoom_client_secret">Zoom Client Secret</label>
                    <input id="zoom_client_secret" name="zoom_client_secret" type="password" placeholder="Kosongkan jika tidak ingin mengubah secret">
                </div>

                <div class="field">
                    <label for="zoom_host_email">Host User ID / Email Zoom</label>
                    <input id="zoom_host_email" name="zoom_host_email" type="text" value="<?= View::e($settings['zoom_host_email'] ?? 'me') ?>" placeholder="me atau email host Zoom">
                </div>
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Simpan Kredensial Zoom</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<dialog id="zoom-token-guide" class="modal-box" aria-labelledby="zoom-guide-title">
    <div class="card-head">
        <h3 id="zoom-guide-title">Cara Mengambil Token Zoom API (Server-to-Server OAuth)</h3>
        <button type="button" class="btn btn-outline btn-sm" data-close-dialog>Tutup</button>
    </div>
    <ol style="padding-left: 20px; display: grid; gap: 10px; font-size: 0.92rem; color: var(--ink-primary);">
        <li>Masuk ke <strong>Zoom App Marketplace</strong> di <code class="mono">https://marketplace.zoom.us/</code> menggunakan akun Zoom pengelola.</li>
        <li>Klik menu <strong>Develop</strong> lalu pilih <strong>Build App</strong>, kemudian pilih tipe aplikasi <strong>Server-to-Server OAuth</strong>.</li>
        <li>Beri nama aplikasi (misalnya <em>SIAKAD Integration</em>). Pada tab <strong>App Credentials</strong>, salin <strong>Account ID</strong>, <strong>Client ID</strong>, dan <strong>Client Secret</strong>.</li>
        <li>Buka tab <strong>Scopes</strong>, klik <strong>Add Scopes</strong>, lalu centang izin granular berikut:
            <ul style="margin-top: 6px;">
                <li><code class="mono">meeting:read:list_meetings:admin</code> (wajib untuk tombol Sinkronkan dari Zoom API)</li>
                <li><code class="mono">meeting:read:meeting:admin</code></li>
                <li><code class="mono">meeting:write:meeting:admin</code> (wajib untuk buat sesi Zoom otomatis)</li>
                <li><code class="mono">meeting:delete:meeting:admin</code> (opsional untuk hapus sesi di Zoom)</li>
                <li><code class="mono">user:read:user:admin</code></li>
            </ul>
        </li>
        <li>Lengkapi tab <strong>Information</strong>, lalu buka tab <strong>Activation</strong> dan klik tombol <strong>Activate your app</strong>.</li>
        <li>Masukkan ketiga nilai kredensial tersebut ke pengaturan Super Admin di halaman ini atau ke Environment Variables Vercel (<code class="mono">ZOOM_ACCOUNT_ID</code>, <code class="mono">ZOOM_CLIENT_ID</code>, <code class="mono">ZOOM_CLIENT_SECRET</code>). Sistem PHP akan menukar kredensial tersebut secara otomatis menjadi Access Token Bearer setiap kali membuat atau menyinkronkan kelas Zoom.</li>
    </ol>
</dialog>
