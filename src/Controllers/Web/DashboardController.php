<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\BureauRepository;
use App\Repositories\ClassRepository;
use App\Repositories\LecturerRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\ZoomMeetingRepository;

final class DashboardController
{
    public function index(Request $request): void
    {
        $user = Auth::webUser();
        if ($user === null) {
            Session::flash('error', 'Silakan masuk terlebih dahulu untuk mengakses dashboard.');
            Response::redirect('/login');
        }

        $bureauFilter = $request->query('bureau_id') !== null && $request->query('bureau_id') !== ''
            ? (int) $request->query('bureau_id')
            : null;
        $dayFilter = trim((string) ($request->query('day') ?? ''));
        $tab = trim((string) ($request->query('tab') ?? 'overview'));

        $classRepo = new ClassRepository();
        $enrolledIds = $classRepo->enrolledClassIds((int) $user['id']);
        $classes = $classRepo->all($bureauFilter, true);
        $schedules = (new ScheduleRepository())->all($bureauFilter, $dayFilter !== '' ? $dayFilter : null);
        $materials = (new MaterialRepository())->all($bureauFilter);
        $lecturers = (new LecturerRepository())->all($bureauFilter);
        $zooms = (new ZoomMeetingRepository())->all($bureauFilter);
        $bureaus = (new BureauRepository())->all();
        $settings = (new SettingsRepository())->allMap();

        Response::html(View::render('dashboard/index', [
            'title' => 'Dashboard Akademik',
            'user' => $user,
            'settings' => $settings,
            'bureaus' => $bureaus,
            'classes' => $classes,
            'enrolledIds' => $enrolledIds,
            'schedules' => $schedules,
            'materials' => $materials,
            'lecturers' => $lecturers,
            'zooms' => $zooms,
            'bureauFilter' => $bureauFilter,
            'dayFilter' => $dayFilter,
            'activeTab' => $tab,
            'flash' => Session::pullFlash(),
        ], 'app'));
    }

    public function toggleEnroll(Request $request): void
    {
        $user = Auth::webUser();
        if ($user === null) {
            Response::redirect('/login');
        }

        if (!Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            Session::flash('error', 'Token keamanan formulir tidak valid.');
            Response::redirect('/dashboard?tab=classes');
        }

        $classId = (int) $request->input('class_id', 0);
        $class = (new ClassRepository())->findById($classId);
        if ($class === null) {
            Session::flash('error', 'Kelas tidak ditemukan.');
            Response::redirect('/dashboard?tab=classes');
        }

        $joined = (new ClassRepository())->toggleEnrollment((int) $user['id'], $classId);
        Session::flash('success', $joined
            ? 'Anda berhasil mengikuti kelas ' . $class['code'] . ' (' . $class['name'] . ').'
            : 'Anda keluar dari daftar peserta kelas ' . $class['code'] . '.');

        Response::redirect('/dashboard?tab=classes');
    }
}
