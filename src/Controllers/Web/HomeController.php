<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\BureauRepository;
use App\Repositories\ClassRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\ZoomMeetingRepository;

final class HomeController
{
    public function index(Request $request): void
    {
        $settings = (new SettingsRepository())->allMap();
        $classes = (new ClassRepository())->all(null, true);
        $schedules = (new ScheduleRepository())->all();
        $bureaus = (new BureauRepository())->all();
        $materials = (new MaterialRepository())->all();
        $zooms = (new ZoomMeetingRepository())->all();

        $html = View::render('public/welcome', [
            'title' => ($settings['institution_name'] ?? 'SIAKAD') . ' | Portal Akademik',
            'settings' => $settings,
            'classes' => array_slice($classes, 0, 6),
            'schedules' => array_slice($schedules, 0, 5),
            'bureaus' => $bureaus,
            'counts' => [
                'bureaus' => count($bureaus),
                'classes' => count($classes),
                'schedules' => count($schedules),
                'materials' => count($materials),
                'zooms' => count($zooms),
            ],
            'currentUser' => Auth::webUser(),
            'currentAdmin' => Auth::webAdmin(),
        ], 'public');

        Response::html($html);
    }
}
