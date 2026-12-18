<?php
declare(strict_types=1);

use App\Core\View;
use App\Core\Auth;

/** @var array<string, string> $settings */
/** @var string $content */
$instName = $settings['institution_name'] ?? 'Institusi Akademik [Atur di Pengaturan]';
$currentUser = $currentUser ?? Auth::webUser();
$currentAdmin = $currentAdmin ?? Auth::webAdmin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'SIAKAD') ?></title>
    <link rel="icon" href="data:,">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand-link" href="/">
                <span class="brand-mark" aria-hidden="true">SK</span>
                <span class="brand-text">
                    <span class="brand-name">SIAKAD</span>
                    <span class="brand-sub"><?= View::e($instName) ?></span>
                </span>
            </a>

            <nav class="nav-links desktop-only-nav" aria-label="Navigasi utama">
                <a class="nav-link" href="/#modul-akademik">Modul</a>
                <a class="nav-link" href="/#peran-sistem">Hak Akses</a>
                <a class="nav-link" href="/#api-mobile">API Flutter & Zoom</a>
                <a class="nav-link" href="/admin">Portal Admin</a>
            </nav>

            <div class="nav-actions">
                <?php if ($currentUser !== null): ?>
                    <a class="btn btn-primary btn-sm" href="/dashboard">Buka Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-outline btn-sm btn-hide-mobile" href="/login">Masuk Peserta</a>
                    <a class="btn btn-primary btn-sm" href="/register">Daftar Akun</a>
                <?php endif; ?>

                <button type="button" class="menu-toggle" data-public-menu-toggle aria-expanded="false" aria-controls="public-mobile-menu">
                    Menu
                </button>
            </div>
        </div>

        <nav id="public-mobile-menu" class="container" hidden aria-label="Navigasi seluler" style="padding-bottom: 16px;">
            <div style="display: grid; gap: 6px; padding-top: 8px; border-top: 1px solid var(--border-subtle);">
                <a class="nav-link" href="/#modul-akademik">Modul Akademik</a>
                <a class="nav-link" href="/#peran-sistem">Hak Akses</a>
                <a class="nav-link" href="/#api-mobile">API Flutter & Zoom</a>
                <a class="nav-link" href="/login">Masuk Peserta</a>
                <a class="nav-link" href="/register">Registrasi Peserta</a>
                <a class="nav-link" href="/admin">Portal Admin (/admin)</a>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <strong>SIAKAD</strong> : <?= View::e($instName) ?>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 16px;">
                <a class="nav-link" href="/login" style="min-height: 44px;">Masuk Peserta</a>
                <a class="nav-link" href="/register" style="min-height: 44px;">Registrasi</a>
                <a class="nav-link" href="/admin" style="min-height: 44px;">Panel Admin</a>
                <a class="nav-link" href="/api/v1/health" style="min-height: 44px;">Status API</a>
            </div>
        </div>
    </footer>
</body>
</html>
