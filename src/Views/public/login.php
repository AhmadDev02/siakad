<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Session;
use App\Core\View;

/** @var array<string, string>|null $flash */
?>
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Masuk Peserta Akademik</h1>
        <p class="muted">Gunakan akun peserta Anda untuk mengakses jadwal, materi, dan tautan Zoom kelas.</p>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                <?= View::e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/login" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">

            <div class="field">
                <label for="email">Alamat Email</label>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" required>
            </div>

            <div class="field">
                <label for="password">Kata Sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
            </div>

            <button type="submit" class="btn btn-primary">Masuk ke Dashboard</button>
        </form>

        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-subtle); font-size: 0.9rem; display: grid; gap: 8px;">
            <div>Belum memiliki akun? <a href="/register">Daftar sebagai peserta umum</a></div>
            <div>Anda pengelola atau admin biro? <a href="/admin">Masuk melalui /admin</a></div>
        </div>

        <?php if (Config::isLocal()): ?>
            <div class="alert alert-info" style="margin-top: 18px; margin-bottom: 0; font-size: 0.84rem;">
                <strong>Akun Uji Lokal (ENV=local):</strong><br>
                Email: <code class="mono">user@siakad.local</code><br>
                Sandi: <code class="mono">User123!</code>
            </div>
        <?php endif; ?>
    </div>
</section>
