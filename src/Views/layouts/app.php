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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app-shell">
        <aside class="app-sidebar" data-sidebar aria-label="Menu Dashboard Peserta">
            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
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
                    <a class="sidebar-link <?= $activeTab === 'schedules' ? 'is-active' : '' ?>" href="/dashboard?tab=schedules">Jadwal & Dosen</a>
                    <a class="sidebar-link <?= $activeTab === 'materials' ? 'is-active' : '' ?>" href="/dashboard?tab=materials">Materi Kuliah</a>
                    <a class="sidebar-link <?= $activeTab === 'zoom' ? 'is-active' : '' ?>" href="/dashboard?tab=zoom">Kelas Zoom</a>
                </nav>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 16px;">
                <div style="font-size: 0.82rem; color: var(--ink-muted); margin-bottom: 10px;">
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
                <div style="display: flex; align-items: center; gap: 12px;">
                    <button type="button" class="menu-toggle" data-sidebar-toggle aria-expanded="false">Menu</button>
                    <h1 style="margin: 0; font-size: 1.15rem;"><?= View::e($title ?? 'Dashboard Akademik') ?></h1>
                </div>

                <div class="user-pill">
                    <span class="avatar-initials" aria-hidden="true"><?= View::e($initials) ?></span>
                    <div style="line-height: 1.2;">
                        <div style="font-size: 0.88rem; font-weight: 600;"><?= View::e($user['full_name']) ?></div>
                        <div style="font-size: 0.76rem; color: var(--ink-muted);">Peserta Umum</div>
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
        </div>
    </div>
</body>
</html>
