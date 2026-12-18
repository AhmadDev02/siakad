<?php
declare(strict_types=1);

use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $user */
/** @var array<string, string> $settings */
/** @var string $content */
/** @var array<string, string>|null $flash */
$instName = $settings['institution_name'] ?? 'SIAKAD';
$activeTab = $activeTab ?? 'overview';
$initials = strtoupper(substr((string) ($user['full_name'] ?? 'U'), 0, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'Dashboard Akademik') ?></title>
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

    <div class="app-shell">
        <aside class="app-sidebar" data-sidebar aria-label="Menu Dashboard Peserta">
            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <a class="brand-link" href="/">
                        <span class="brand-mark" aria-hidden="true">SK</span>
                        <span class="brand-text">
                            <span class="brand-name">SIAKAD</span>
                            <span class="brand-sub">Portal Peserta</span>
                        </span>
                    </a>
                    <button type="button" class="menu-toggle" data-sidebar-close aria-label="Tutup menu">Tutup</button>
                </div>

                <p class="sidebar-group-label">Akademik</p>
                <nav class="sidebar-nav">
                    <a class="sidebar-link <?= $activeTab === 'overview' ? 'is-active' : '' ?>" href="/dashboard?tab=overview">Ringkasan Hari Ini</a>
                    <a class="sidebar-link <?= $activeTab === 'classes' ? 'is-active' : '' ?>" href="/dashboard?tab=classes">Daftar Kelas</a>
                    <a class="sidebar-link <?= $activeTab === 'schedules' ? 'is-active' : '' ?>" href="/dashboard?tab=schedules">Jadwal &amp; Dosen</a>
                    <a class="sidebar-link <?= $activeTab === 'materials' ? 'is-active' : '' ?>" href="/dashboard?tab=materials">Materi Kuliah</a>
                    <a class="sidebar-link <?= $activeTab === 'zoom' ? 'is-active' : '' ?>" href="/dashboard?tab=zoom">Kelas Zoom</a>
                </nav>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 14px;">
                <div style="font-size: 0.78rem; color: var(--ink-muted); margin-bottom: 10px;">
                    <?= View::e($instName) ?>
                </div>
                <form method="POST" action="/logout">
                    <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                    <button type="submit" class="btn btn-outline btn-sm" style="width: 100%;">Keluar Akun</button>
                </form>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" class="menu-toggle" data-sidebar-toggle aria-expanded="false">Menu</button>
                    <h1 style="margin: 0; font-size: 1.12rem;"><?= View::e($title ?? 'Dashboard Akademik') ?></h1>
                </div>

                <div style="display: flex; align-items: center; gap: 10px;">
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

                    <div class="user-pill">
                        <span class="avatar-initials" aria-hidden="true"><?= View::e($initials) ?></span>
                        <div class="user-pill-meta" style="line-height: 1.2;">
                            <div style="font-size: 0.84rem; font-weight: 600;"><?= View::e($user['full_name']) ?></div>
                            <div style="font-size: 0.72rem; color: var(--ink-muted);">Peserta Umum</div>
                        </div>
                    </div>
                </div>
            </header>

            <main id="main-content" class="app-content">
                <?php if (!empty($flash)): ?>
                    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                        <?= View::e($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <?= $content ?>
            </main>

            <footer class="site-footer" style="padding: 16px 24px;">
                <div class="footer-inner">
                    <span>Copyright &copy; 2026 <strong>ahdev02</strong></span>
                    <div class="footer-legal">
                        <a href="/kebijakan-umum">Kebijakan Umum</a>
                        <a href="/ketentuan">Syarat &amp; Ketentuan</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</body>
</html>
