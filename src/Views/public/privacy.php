<?php
declare(strict_types=1);

use App\Core\View;

/** @var array<string, string> $settings */
$instName = $settings['institution_name'] ?? 'SIAKAD';
?>
<section class="section-surface" style="padding: 56px 0 72px;">
    <div class="container" style="max-width: 820px;">
        <h1 class="section-heading" style="margin-bottom: 12px;">Kebijakan Umum</h1>
        <p class="section-sub" style="margin-bottom: 28px;">
            Kebijakan pengelolaan data dan layanan portal akademik <?= View::e($instName) ?>.
        </p>

        <div class="surface-card form-grid" style="gap: 18px;">
            <div>
                <h2 style="font-size: 1.05rem; margin: 0 0 6px;">1. Pengumpulan Data Akun</h2>
                <p style="margin: 0; color: var(--ink-muted);">
                    Portal ini hanya menyimpan informasi yang Anda masukkan saat registrasi atau pengelolaan akademik, yaitu nama lengkap, alamat email, nomor induk (jika diisi), serta daftar kelas yang Anda ikuti.
                </p>
            </div>
            <div>
                <h2 style="font-size: 1.05rem; margin: 0 0 6px;">2. Keamanan Sesi &amp; Kata Sandi</h2>
                <p style="margin: 0; color: var(--ink-muted);">
                    Kata sandi disimpan menggunakan enkripsi satu arah (bcrypt). Sesi web dilindungi cookie bertanda tangan HMAC, dan akses mobile Flutter memakai token Bearer JWT berbatas waktu.
                </p>
            </div>
            <div>
                <h2 style="font-size: 1.05rem; margin: 0 0 6px;">3. Audit Aktivitas Pengelola</h2>
                <p style="margin: 0; color: var(--ink-muted);">
                    Setiap perubahan data kelas, jadwal, materi, dosen, sesi Zoom, dan hak akses oleh pengelola tercatat di log sistem untuk menjaga akuntabilitas akademik.
                </p>
            </div>
        </div>
    </div>
</section>
