<?php
declare(strict_types=1);

use App\Core\Session;
use App\Core\View;

/** @var array<string, string>|null $flash */
?>
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Registrasi Akun Peserta</h1>
        <p class="muted">Buat akun peserta umum untuk melihat kelas, materi ajar, dan jadwal kelas Zoom.</p>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                <?= View::e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/register" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">

            <div class="field">
                <label for="full_name">Nama Lengkap</label>
                <input id="full_name" name="full_name" type="text" autocomplete="name" placeholder="Nama lengkap Anda" required>
            </div>

            <div class="field">
                <label for="nim_nidn">Nomor Induk / Identitas (Opsional)</label>
                <input id="nim_nidn" name="nim_nidn" type="text" placeholder="Contoh: NIM / Nomor Peserta">
            </div>

            <div class="field">
                <label for="email">Alamat Email</label>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" required>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="password">Kata Sandi</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" required>
                </div>
                <div class="field">
                    <label for="password_confirm">Ulangi Kata Sandi</label>
                    <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" placeholder="Ulangi kata sandi" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Buat Akun &amp; Masuk</button>
        </form>

        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-subtle); font-size: 0.9rem;">
            Sudah terdaftar? <a href="/login">Masuk di sini</a>
        </div>
    </div>
</section>
