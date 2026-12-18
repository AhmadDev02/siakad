<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

/** @var array<string, mixed> $admin */
/** @var array<string, string> $settings */
/** @var string $content */
$instName = $settings['institution_name'] ?? 'SIAKAD';
$activeNav = $activeNav ?? 'overview';
$isSuper = Auth::isSuperAdmin($admin);
$initials = strtoupper(substr((string) ($admin['full_name'] ?? 'AD'), 0, 2));
$scopeLabel = $isSuper ? 'Super Admin (Semua Biro)' : 'Admin Biro: ' . ($admin['bureau_name'] ?? 'Tanpa Biro');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($title ?? 'Panel Admin') ?> | SIAKAD</title>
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
        <aside class="app-sidebar" data-sidebar aria-label="Navigasi Panel Admin">
            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <a class="brand-link" href="/admin">
                        <span class="brand-mark" aria-hidden="true">SK</span>
                        <span class="brand-text">
                            <span class="brand-name">Panel Admin</span>
                            <span class="brand-sub"><?= View::e($instName) ?></span>
                        </span>
                    </a>
                    <button type="button" class="menu-toggle" data-sidebar-close aria-label="Tutup menu">Tutup</button>
                </div>

                <div style="padding: 10px 12px; border-radius: var(--radius-sm); background: var(--bg-canvas); border: 1px solid var(--border-subtle); margin-bottom: 8px;">
                    <div style="font-size: 0.78rem; font-weight: 700; color: var(--sky-deep);">
                        <?= View::e($scopeLabel) ?>
                    </div>
                    <div style="font-size: 0.73rem; color: var(--ink-muted); margin-top: 3px;">
                        Izin:
                        <?= Auth::can($admin, 'create') ? 'Tambah' : 'Tanpa Tambah' ?>,
                        <?= Auth::can($admin, 'update') ? 'Ubah' : 'Tanpa Ubah' ?>,
                        <?= Auth::can($admin, 'delete') ? 'Hapus' : 'Tanpa Hapus' ?>
                    </div>
                </div>

                <p class="sidebar-group-label">Ringkasan</p>
                <nav class="sidebar-nav">
                    <a class="sidebar-link <?= $activeNav === 'overview' ? 'is-active' : '' ?>" href="/admin">Ringkasan</a>
                </nav>

                <p class="sidebar-group-label">Data Akademik</p>
                <nav class="sidebar-nav">
                    <a class="sidebar-link <?= $activeNav === 'classes' ? 'is-active' : '' ?>" href="/admin/classes">Kelas</a>
                    <a class="sidebar-link <?= $activeNav === 'materials' ? 'is-active' : '' ?>" href="/admin/materials">Materi</a>
                    <a class="sidebar-link <?= $activeNav === 'lecturers' ? 'is-active' : '' ?>" href="/admin/lecturers">Dosen</a>
                    <a class="sidebar-link <?= $activeNav === 'schedules' ? 'is-active' : '' ?>" href="/admin/schedules">Jadwal Kelas &amp; Dosen</a>
                    <a class="sidebar-link <?= $activeNav === 'zoom' ? 'is-active' : '' ?>" href="/admin/zoom">Zoom Kelas &amp; Token</a>
                </nav>

                <p class="sidebar-group-label">Tata Kelola</p>
                <nav class="sidebar-nav">
                    <a class="sidebar-link <?= $activeNav === 'logs' ? 'is-active' : '' ?>" href="/admin/logs">Log Pengerjaan Admin</a>
                    <?php if ($isSuper): ?>
                        <a class="sidebar-link <?= $activeNav === 'permissions' ? 'is-active' : '' ?>" href="/admin/permissions">Hak Akses &amp; Biro</a>
                    <?php endif; ?>
                </nav>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 12px; display: grid; gap: 8px;">
                <a class="btn btn-outline btn-sm" href="/">Halaman Welcome</a>
                <form method="POST" action="/admin/logout">
                    <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
                    <button type="submit" class="btn btn-danger btn-sm" style="width: 100%;">Keluar Admin</button>
                </form>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" class="menu-toggle" data-sidebar-toggle aria-expanded="false">Menu</button>
                    <h1 style="margin: 0; font-size: 1.12rem;"><?= View::e($title ?? 'Panel Admin') ?></h1>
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
                            <div style="font-size: 0.84rem; font-weight: 600;"><?= View::e($admin['full_name']) ?></div>
                            <div style="font-size: 0.72rem; color: var(--ink-muted);">
                                <?= $isSuper ? 'Super Admin' : 'Admin Biro' ?>
                            </div>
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
