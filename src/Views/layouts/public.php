<?php
declare(strict_types=1);

use App\Core\View;
use App\Core\Auth;

/** @var array<string, string> $settings */
/** @var string $content */
$instName = $settings['institution_name'] ?? 'Institusi Akademik [Atur di Pengaturan]';
$currentUser = $currentUser ?? Auth::webUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'SIAKAD') ?></title>
    <link rel="icon" href="data:,">
    <script>
        (function () {
            var saved = localStorage.getItem('siakad_theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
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
                <a class="nav-link" href="/">Beranda</a>
                <a class="nav-link" href="/#modul-akademik">Modul</a>
                <a class="nav-link" href="/#jadwal-live">Jadwal</a>
                <a class="nav-link" href="/#api-mobile">Mobile API</a>
            </nav>

            <div class="nav-actions">
                <button type="button" class="theme-toggle" data-theme-toggle aria-label="Ubah tema warna" aria-pressed="false">
                    <svg data-icon-sun viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
                    </svg>
                    <svg data-icon-moon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"></path>
                    </svg>
                    <span class="theme-label" data-theme-label>Gelap</span>
                </button>

                <?php if ($currentUser !== null): ?>
                    <a class="btn btn-primary btn-sm" href="/dashboard">Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="/login">Masuk</a>
                <?php endif; ?>

                <button type="button" class="menu-toggle" data-public-menu-toggle aria-expanded="false" aria-controls="public-mobile-menu">
                    Menu
                </button>
            </div>
        </div>

        <nav id="public-mobile-menu" class="container" hidden aria-label="Navigasi seluler" style="padding-bottom: 14px;">
            <div style="display: grid; gap: 4px; padding-top: 8px; border-top: 1px solid var(--border-subtle);">
                <a class="nav-link" href="/">Beranda</a>
                <a class="nav-link" href="/#modul-akademik">Modul Akademik</a>
                <a class="nav-link" href="/#jadwal-live">Jadwal</a>
                <a class="nav-link" href="/#api-mobile">Mobile API</a>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <strong>SIAKAD</strong> : Copyright &copy; 2026 <strong>ahdev02</strong>. Seluruh hak cipta dilindungi.
            </div>
            <div class="footer-legal">
                <a href="/kebijakan-umum">Kebijakan Umum</a>
                <a href="/ketentuan">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </footer>
</body>
</html>
