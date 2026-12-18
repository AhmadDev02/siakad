<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AuditLogRepository;
use App\Repositories\ClassRepository;
use App\Repositories\LecturerRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\UserRepository;
use App\Repositories\ZoomMeetingRepository;
use App\Services\AuditLogger;
use App\Services\ZoomService;

final class ApiAdminController
{
    public function listClasses(Request $request): void
    {
        $admin = $this->requireAdmin($request);
        Response::success((new ClassRepository())->all($this->scope($admin)));
    }

    public function createClass(Request $request): void
    {
        $admin = $this->requirePermission($request, 'create');
        $bureauId = $this->targetBureau($admin, (int) $request->input('bureau_id', 0));
        $payload = [
            'bureau_id' => $bureauId,
            'code' => trim((string) $request->input('code', '')),
            'name' => trim((string) $request->input('name', '')),
            'semester' => trim((string) $request->input('semester', 'Ganjil 2026/2027')),
            'credits' => (int) $request->input('credits', 3),
            'capacity' => (int) $request->input('capacity', 40),
            'description' => trim((string) $request->input('description', '')),
            'is_active' => (bool) $request->input('is_active', true),
        ];

        if ($payload['code'] === '' || $payload['name'] === '' || $bureauId <= 0) {
            Response::error('Kode, nama kelas, dan bureau_id wajib diisi.', 422);
        }

        $repo = new ClassRepository();
        $id = $repo->create($payload);
        AuditLogger::log($admin, 'CREATE', 'class', $id, "API: Menambah kelas {$payload['code']}", null, $payload, $bureauId, $request);
        Response::success($repo->findById($id), 'Kelas dibuat.', 201);
    }

    public function updateClass(Request $request, array $params): void
    {
        $admin = $this->requirePermission($request, 'update');
        $id = (int) ($params['id'] ?? 0);
        $repo = new ClassRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Response::error('Kelas tidak ditemukan atau di luar wewenang biro Anda.', 403);
        }

        $bureauId = $this->targetBureau($admin, (int) $request->input('bureau_id', $before['bureau_id']));
        $payload = [
            'bureau_id' => $bureauId,
            'code' => trim((string) $request->input('code', $before['code'])),
            'name' => trim((string) $request->input('name', $before['name'])),
            'semester' => trim((string) $request->input('semester', $before['semester'])),
            'credits' => (int) $request->input('credits', $before['credits']),
            'capacity' => (int) $request->input('capacity', $before['capacity']),
            'description' => trim((string) $request->input('description', $before['description'])),
            'is_active' => (bool) $request->input('is_active', $before['is_active']),
        ];

        $repo->update($id, $payload);
        AuditLogger::log($admin, 'UPDATE', 'class', $id, "API: Mengubah kelas {$payload['code']}", $before, $payload, $bureauId, $request);
        Response::success($repo->findById($id), 'Kelas diperbarui.');
    }

    public function deleteClass(Request $request, array $params): void
    {
        $admin = $this->requirePermission($request, 'delete');
        $id = (int) ($params['id'] ?? 0);
        $repo = new ClassRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Response::error('Kelas tidak ditemukan atau di luar biro Anda.', 403);
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'class', $id, "API: Menghapus kelas {$before['code']}", $before, null, (int) $before['bureau_id'], $request);
        Response::success(null, 'Kelas dihapus.');
    }

    public function listSchedules(Request $request): void
    {
        $admin = $this->requireAdmin($request);
        Response::success((new ScheduleRepository())->all($this->scope($admin)));
    }

    public function createSchedule(Request $request): void
    {
        $admin = $this->requirePermission($request, 'create');
        $classId = (int) $request->input('class_id', 0);
        $lecturerId = (int) $request->input('lecturer_id', 0);
        $class = (new ClassRepository())->findById($classId);
        $lecturer = (new LecturerRepository())->findById($lecturerId);

        if ($class === null || $lecturer === null || !Auth::canAccessBureau($admin, (int) $class['bureau_id'])) {
            Response::error('Kelas atau dosen tidak valid untuk biro Anda.', 403);
        }

        $bureauId = (int) $class['bureau_id'];
        $payload = [
            'bureau_id' => $bureauId,
            'class_id' => $classId,
            'lecturer_id' => $lecturerId,
            'day_of_week' => trim((string) $request->input('day_of_week', 'Senin')),
            'start_time' => trim((string) $request->input('start_time', '08:00')),
            'end_time' => trim((string) $request->input('end_time', '09:40')),
            'room' => trim((string) $request->input('room', 'Ruang Akademik')),
            'delivery_mode' => trim((string) $request->input('delivery_mode', 'hybrid')),
            'zoom_meeting_id' => $request->input('zoom_meeting_id') ?: null,
            'notes' => trim((string) $request->input('notes', '')),
        ];

        $repo = new ScheduleRepository();
        $id = $repo->create($payload);
        AuditLogger::log($admin, 'CREATE', 'schedule', $id, "API: Menambah jadwal {$class['code']}", null, $payload, $bureauId, $request);
        Response::success($repo->findById($id), 'Jadwal dibuat.', 201);
    }

    public function deleteSchedule(Request $request, array $params): void
    {
        $admin = $this->requirePermission($request, 'delete');
        $id = (int) ($params['id'] ?? 0);
        $repo = new ScheduleRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Response::error('Jadwal tidak ditemukan atau di luar biro Anda.', 403);
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'schedule', $id, "API: Menghapus jadwal {$before['class_code']}", $before, null, (int) $before['bureau_id'], $request);
        Response::success(null, 'Jadwal dihapus.');
    }

    public function listMaterials(Request $request): void
    {
        $admin = $this->requireAdmin($request);
        Response::success((new MaterialRepository())->all($this->scope($admin)));
    }

    public function createMaterial(Request $request): void
    {
        $admin = $this->requirePermission($request, 'create');
        $classId = (int) $request->input('class_id', 0);
        $class = (new ClassRepository())->findById($classId);
        if ($class === null || !Auth::canAccessBureau($admin, (int) $class['bureau_id'])) {
            Response::error('Kelas tidak valid atau di luar biro Anda.', 403);
        }

        $bureauId = (int) $class['bureau_id'];
        $payload = [
            'bureau_id' => $bureauId,
            'class_id' => $classId,
            'title' => trim((string) $request->input('title', '')),
            'meeting_number' => (int) $request->input('meeting_number', 1),
            'summary' => trim((string) $request->input('summary', '')),
            'resource_url' => trim((string) $request->input('resource_url', '')),
            'published_by' => (int) $admin['id'],
        ];

        if ($payload['title'] === '') {
            Response::error('Judul materi wajib diisi.', 422);
        }

        $repo = new MaterialRepository();
        $id = $repo->create($payload);
        AuditLogger::log($admin, 'CREATE', 'material', $id, "API: Menambah materi {$payload['title']}", null, $payload, $bureauId, $request);
        Response::success($repo->findById($id), 'Materi dibuat.', 201);
    }

    public function deleteMaterial(Request $request, array $params): void
    {
        $admin = $this->requirePermission($request, 'delete');
        $id = (int) ($params['id'] ?? 0);
        $repo = new MaterialRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Response::error('Materi tidak ditemukan atau di luar biro Anda.', 403);
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'material', $id, "API: Menghapus materi {$before['title']}", $before, null, (int) $before['bureau_id'], $request);
        Response::success(null, 'Materi dihapus.');
    }

    public function createZoomMeeting(Request $request): void
    {
        $admin = $this->requirePermission($request, 'create');
        $bureauId = $this->targetBureau($admin, (int) $request->input('bureau_id', 0));
        $topic = trim((string) $request->input('topic', ''));
        $startTime = trim((string) $request->input('start_time', ''));
        $duration = max(15, (int) $request->input('duration_minutes', 90));
        $passcode = trim((string) $request->input('passcode', ''));
        $classId = $request->input('class_id') ? (int) $request->input('class_id') : null;
        $mode = (string) $request->input('creation_mode', 'api');

        if ($topic === '' || $startTime === '' || $bureauId <= 0) {
            Response::error('Topik, start_time, dan bureau_id wajib diisi.', 422);
        }

        $repo = new ZoomMeetingRepository();
        if ($mode === 'api') {
            $res = (new ZoomService())->createMeeting($topic, $startTime, $duration, $passcode);
            if (!$res['ok']) {
                Response::error('Zoom API error: ' . ($res['error'] ?? 'Gagal'), 502);
            }
            $m = $res['meeting'];
            $id = $repo->create([
                'bureau_id' => $bureauId,
                'class_id' => $classId,
                'zoom_id' => $m['zoom_id'],
                'topic' => $m['topic'],
                'start_time' => $m['start_time'],
                'duration_minutes' => $m['duration_minutes'],
                'join_url' => $m['join_url'],
                'start_url' => $m['start_url'],
                'passcode' => $m['passcode'],
                'source' => 'zoom_api',
                'status' => 'scheduled',
                'created_by' => (int) $admin['id'],
            ]);
            AuditLogger::log($admin, 'CREATE', 'zoom_meeting', $id, "API: Membuat Zoom {$m['topic']}", null, $m, $bureauId, $request);
            Response::success($repo->findById($id), 'Meeting Zoom dibuat melalui Zoom API.', 201);
        }

        $joinUrl = trim((string) $request->input('join_url', ''));
        if (!filter_var($joinUrl, FILTER_VALIDATE_URL)) {
            Response::error('join_url tidak valid.', 422);
        }

        $id = $repo->create([
            'bureau_id' => $bureauId,
            'class_id' => $classId,
            'zoom_id' => (string) ($request->input('zoom_id') ?: random_int(80000000000, 89999999999)),
            'topic' => $topic,
            'start_time' => $startTime,
            'duration_minutes' => $duration,
            'join_url' => $joinUrl,
            'start_url' => '',
            'passcode' => $passcode,
            'source' => 'manual',
            'status' => 'scheduled',
            'created_by' => (int) $admin['id'],
        ]);
        AuditLogger::log($admin, 'CREATE', 'zoom_meeting', $id, "API: Membuat Zoom manual {$topic}", null, ['join_url' => $joinUrl], $bureauId, $request);
        Response::success($repo->findById($id), 'Meeting Zoom manual disimpan.', 201);
    }

    public function listLogs(Request $request): void
    {
        $admin = $this->requireAdmin($request);
        $scope = $this->scope($admin);
        Response::success((new AuditLogRepository())->list($scope, $request->query('action'), $request->query('q'), 100));
    }

    public function listPermissions(Request $request): void
    {
        $admin = $this->requireAdmin($request);
        if (!Auth::isSuperAdmin($admin)) {
            Response::error('Hanya Super Admin yang dapat melihat daftar hak akses admin.', 403);
        }
        Response::success((new UserRepository())->listAdmins());
    }

    public function updatePermissions(Request $request, array $params): void
    {
        $admin = $this->requireAdmin($request);
        if (!Auth::isSuperAdmin($admin)) {
            Response::error('Hanya Super Admin yang berhak mengubah izin admin.', 403);
        }

        $targetId = (int) ($params['id'] ?? 0);
        $repo = new UserRepository();
        $before = $repo->findById($targetId);
        if ($before === null) {
            Response::error('Admin tidak ditemukan.', 404);
        }

        $payload = [
            'role' => (string) $request->input('role', $before['role']),
            'bureau_id' => $request->input('bureau_id', $before['bureau_id']),
            'can_create' => (bool) $request->input('can_create', $before['can_create']),
            'can_update' => (bool) $request->input('can_update', $before['can_update']),
            'can_delete' => (bool) $request->input('can_delete', $before['can_delete']),
            'is_active' => (bool) $request->input('is_active', $before['is_active']),
        ];

        $repo->updatePermissions($targetId, $payload);
        AuditLogger::log($admin, 'PERMISSION_UPDATE', 'admin_permission', $targetId, "API: Mengubah izin {$before['full_name']}", $before, $payload, $payload['bureau_id'] ? (int) $payload['bureau_id'] : null, $request);
        Response::success($repo->findById($targetId), 'Hak akses diperbarui.');
    }

    private function requireAdmin(Request $request): array
    {
        $user = Auth::apiUser($request);
        if ($user === null || !Auth::isAdmin($user)) {
            Response::error('Autentikasi admin diperlukan.', 401);
        }
        return $user;
    }

    private function requirePermission(Request $request, string $action): array
    {
        $admin = $this->requireAdmin($request);
        if (!Auth::can($admin, $action)) {
            Response::error("Akses ditolak: Anda tidak memiliki izin {$action}.", 403);
        }
        return $admin;
    }

    private function scope(array $admin): ?int
    {
        return Auth::isSuperAdmin($admin) ? null : (int) ($admin['bureau_id'] ?? 0);
    }

    private function targetBureau(array $admin, int $requested): int
    {
        return Auth::isSuperAdmin($admin) ? $requested : (int) ($admin['bureau_id'] ?? 0);
    }
}
