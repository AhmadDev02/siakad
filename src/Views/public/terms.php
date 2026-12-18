<?php
declare(strict_types=1);

use App\Core\View;

/** @var array<string, string> $settings */
$instName = $settings['institution_name'] ?? 'SIAKAD';
?>
<section class="section-surface" style="padding: 56px 0 72px;">
    <div class="container" style="max-width: 820px;">
        <h1 class="section-heading" style="margin-bottom: 12px;">Syarat &amp; Ketentuan</h1>
        <p class="section-sub" style="margin-bottom: 28px;">
            Ketentuan penggunaan layanan portal web dan API mobile <?= View::e($instName) ?>.
        </p>

        <div class="surface-card form-grid" style="gap: 18px;">
            <div>
                <h2 style="font-size: 1.05rem; margin: 0 0 6px;">1. Penggunaan Akun Peserta</h2>
                <p style="margin: 0; color: var(--ink-muted);">
                    Setiap peserta bertanggung jawab atas kerahasiaan email dan kata sandi akunnya serta wajib menjaga etika selama mengikuti kelas maupun sesi Zoom terjadwal.
                </p>
            </div>
            <div>
                <h2 style="font-size: 1.05rem; margin: 0 0 6px;">2. Materi &amp; Tautan Kelas</h2>
                <p style="margin: 0; color: var(--ink-muted);">
                    Materi pembelajaran, jadwal dosen, dan tautan Zoom disediakan untuk keperluan peserta terdaftar sesuai ketentuan biro akademik terkait.
                </p>
            </div>
            <div>
                <h2 style="font-size: 1.05rem; margin: 0 0 6px;">3. Akses Integrasi Mobile API</h2>
                <p style="margin: 0; color: var(--ink-muted);">
                    Penggunaan endpoint REST API hanya diperbolehkan untuk klien aplikasi resmi yang terotorisasi dan tidak boleh digunakan untuk pengumpulan data otomatis tanpa izin.
                </p>
            </div>
        </div>
    </div>
</section>
