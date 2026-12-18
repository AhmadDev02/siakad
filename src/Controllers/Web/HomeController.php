<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\ClassRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\StatsRepository;

final class HomeController
{
    public function index(Request $request): void
    {
        $settings = (new SettingsRepository())->allMap();
        $counts = (new StatsRepository())->counts(null, true);
        $classes = (new ClassRepository())->all(null, true);
        $schedules = (new ScheduleRepository())->all(null, null, 5);

        $html = View::render('public/welcome', [
            'title' => ($settings['institution_name'] ?? 'SIAKAD') . ' | Portal Akademik',
            'settings' => $settings,
            'classes' => array_slice($classes, 0, 6),
            'schedules' => $schedules,
            'counts' => $counts,
            'currentUser' => Auth::webUser(),
            'currentAdmin' => Auth::webAdmin(),
        ], 'public');

        Response::html($html);
    }

    public function privacy(Request $request): void
    {
        $settings = (new SettingsRepository())->allMap();
        Response::html(View::render('public/privacy', [
            'title' => 'Kebijakan Umum | ' . ($settings['institution_name'] ?? 'SIAKAD'),
            'settings' => $settings,
            'currentUser' => Auth::webUser(),
        ], 'public'));
    }

    public function terms(Request $request): void
    {
        $settings = (new SettingsRepository())->allMap();
        Response::html(View::render('public/terms', [
            'title' => 'Syarat & Ketentuan | ' . ($settings['institution_name'] ?? 'SIAKAD'),
            'settings' => $settings,
            'currentUser' => Auth::webUser(),
        ], 'public'));
    }
}
