<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Session;
use App\Core\View;

/** @var array<string, string>|null $flash */
?>
<section class="auth-wrap">
    <div class="auth-card">
        <span class="status-chip chip-navy" style="margin-bottom: 12px;">Portal Pengelola Akademik</span>
        <h1>Masuk Panel /admin</h1>
        <p class="muted">
            Satu halaman masuk untuk <strong>Super Admin</strong> dan <strong>Admin Biro</strong>. Ruang kerja dan hak akses disesuaikan otomatis dengan akun Anda.
        </p>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                <?= View::e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/admin/login" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">

            <div class="field">
                <label for="admin-email">Email Administrator</label>
                <input id="admin-email" name="email" type="email" autocomplete="email" placeholder="admin@institusi.ac.id" required>
            </div>

            <div class="field">
                <label for="admin-password">Kata Sandi</label>
                <input id="admin-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi admin" required>
            </div>

            <button type="submit" class="btn btn-secondary">Masuk ke Panel Admin</button>
        </form>

        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-subtle); font-size: 0.9rem;">
            Bukan admin? <a href="/login">Masuk sebagai peserta umum</a>
        </div>

        <?php if (Config::isLocal()): ?>
            <div class="alert alert-info" style="margin-top: 18px; margin-bottom: 0; font-size: 0.84rem; line-height: 1.55;">
                <strong>Akun Uji Lokal (ENV=local):</strong><br>
                <strong>Super Admin:</strong> <code class="mono">superadmin@siakad.local</code> / <code class="mono">Admin123!</code><br>
                <strong>Admin Biro TI:</strong> <code class="mono">biro.ti@siakad.local</code> / <code class="mono">Admin123!</code>
            </div>
        <?php endif; ?>
    </div>
</section>
