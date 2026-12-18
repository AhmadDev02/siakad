<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\BureauRepository;
use App\Repositories\ClassRepository;
use App\Repositories\LecturerRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\ZoomMeetingRepository;

final class ApiPublicController
{
    public function health(Request $request): void
    {
        Response::success([
            'status' => 'ok',
            'php_version' => PHP_VERSION,
            'db_driver' => Database::driver(),
            'timestamp' => gmdate('c'),
        ], 'SIAKAD API aktif.');
    }

    public function dashboard(Request $request): void
    {
        $user = Auth::apiUser($request);
        $bureauId = $this->optionalInt($request->query('bureau_id'));

        $classRepo = new ClassRepository();
        $classes = $classRepo->all($bureauId, true);
        $schedules = (new ScheduleRepository())->all($bureauId);
        $materials = (new MaterialRepository())->all($bureauId);
        $zooms = (new ZoomMeetingRepository())->all($bureauId);
        $bureaus = (new BureauRepository())->all();
        $settings = (new SettingsRepository())->allMap();

        $enrolledIds = $user !== null ? $classRepo->enrolledClassIds((int) $user['id']) : [];

        Response::success([
            'institution' => [
                'name' => $settings['institution_name'] ?? 'SIAKAD',
                'tagline' => $settings['institution_tagline'] ?? '',
            ],
            'counts' => [
                'bureaus' => count($bureaus),
                'classes' => count($classes),
                'schedules' => count($schedules),
                'materials' => count($materials),
                'zoom_meetings' => count($zooms),
            ],
            'enrolled_class_ids' => $enrolledIds,
            'bureaus' => $bureaus,
            'classes' => $classes,
            'schedules' => $schedules,
            'materials' => $materials,
            'zoom_meetings' => $zooms,
        ]);
    }

    public function bureaus(Request $request): void
    {
        Response::success((new BureauRepository())->all());
    }

    public function classes(Request $request): void
    {
        $bureauId = $this->optionalInt($request->query('bureau_id'));
        Response::success((new ClassRepository())->all($bureauId, true));
    }

    public function classDetail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $class = (new ClassRepository())->findById($id);
        if ($class === null) {
            Response::error('Kelas tidak ditemukan.', 404);
        }

        $materials = (new MaterialRepository())->all(null, $id);
        $schedules = array_values(array_filter(
            (new ScheduleRepository())->all((int) $class['bureau_id']),
            static fn($s) => (int) $s['class_id'] === $id
        ));

        Response::success([
            'class' => $class,
            'materials' => $materials,
            'schedules' => $schedules,
        ]);
    }

    public function toggleEnroll(Request $request, array $params): void
    {
        $user = Auth::apiUser($request);
        if ($user === null) {
            Response::error('Login diperlukan untuk mengikuti kelas.', 401);
        }

        $id = (int) ($params['id'] ?? 0);
        $class = (new ClassRepository())->findById($id);
        if ($class === null) {
            Response::error('Kelas tidak ditemukan.', 404);
        }

        $enrolled = (new ClassRepository())->toggleEnrollment((int) $user['id'], $id);
        Response::success([
            'class_id' => $id,
            'enrolled' => $enrolled,
        ], $enrolled ? 'Berhasil bergabung ke kelas.' : 'Keluar dari kelas.');
    }

    public function schedules(Request $request): void
    {
        $bureauId = $this->optionalInt($request->query('bureau_id'));
        $day = trim((string) ($request->query('day') ?? ''));
        Response::success((new ScheduleRepository())->all($bureauId, $day !== '' ? $day : null));
    }

    public function materials(Request $request): void
    {
        $bureauId = $this->optionalInt($request->query('bureau_id'));
        $classId = $this->optionalInt($request->query('class_id'));
        Response::success((new MaterialRepository())->all($bureauId, $classId));
    }

    public function lecturers(Request $request): void
    {
        $bureauId = $this->optionalInt($request->query('bureau_id'));
        Response::success((new LecturerRepository())->all($bureauId));
    }

    public function zoomMeetings(Request $request): void
    {
        $bureauId = $this->optionalInt($request->query('bureau_id'));
        Response::success((new ZoomMeetingRepository())->all($bureauId));
    }

    private function optionalInt(mixed $val): ?int
    {
        if ($val === null || $val === '') {
            return null;
        }
        return (int) $val;
    }
}
