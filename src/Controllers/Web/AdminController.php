<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\AuditLogRepository;
use App\Repositories\BureauRepository;
use App\Repositories\ClassRepository;
use App\Repositories\LecturerRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Repositories\ZoomMeetingRepository;
use App\Services\AuditLogger;
use App\Services\ZoomService;

final class AdminController
{
    public function index(Request $request): void
    {
        $admin = Auth::webAdmin();
        $settings = (new SettingsRepository())->allMap();

        if ($admin === null) {
            Response::html(View::render('admin/login', [
                'title' => 'Masuk Panel Admin',
                'settings' => $settings,
                'flash' => Session::pullFlash(),
            ], 'public'));
        }

        $scopeBureauId = $this->scopedBureauId($admin);
        $classes = (new ClassRepository())->all($scopeBureauId);
        $schedules = (new ScheduleRepository())->all($scopeBureauId);
        $materials = (new MaterialRepository())->all($scopeBureauId);
        $lecturers = (new LecturerRepository())->all($scopeBureauId);
        $zooms = (new ZoomMeetingRepository())->all($scopeBureauId);
        $recentLogs = (new AuditLogRepository())->list($scopeBureauId, null, null, 8);
        $bureaus = (new BureauRepository())->all();

        Response::html(View::render('admin/index', [
            'title' => 'Ringkasan Admin Akademik',
            'admin' => $admin,
            'settings' => $settings,
            'bureaus' => $bureaus,
            'counts' => [
                'classes' => count($classes),
                'schedules' => count($schedules),
                'materials' => count($materials),
                'lecturers' => count($lecturers),
                'zooms' => count($zooms),
            ],
            'schedules' => array_slice($schedules, 0, 5),
            'recentLogs' => $recentLogs,
            'activeNav' => 'overview',
            'flash' => Session::pullFlash(),
        ], 'admin'));
    }

    public function login(Request $request): void
    {
        if (!Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            Session::flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman.');
            Response::redirect('/admin');
        }

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        $user = (new UserRepository())->findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            Session::flash('error', 'Email atau kata sandi admin tidak sesuai.');
            Response::redirect('/admin');
        }

        if (!(bool) $user['is_active']) {
            Session::flash('error', 'Akun admin ini sedang dinonaktifkan.');
            Response::redirect('/admin');
        }

        if (!Auth::isAdmin($user)) {
            Session::flash('error', 'Akun peserta umum tidak memiliki akses ke /admin. Gunakan halaman /login.');
            Response::redirect('/admin');
        }

        if ($user['role'] === 'bureau_admin' && empty($user['bureau_id'])) {
            Session::flash('error', 'Akun Admin Biro belum dihubungkan ke biro mana pun oleh Super Admin.');
            Response::redirect('/admin');
        }

        Session::set('admin_id', (int) $user['id']);
        AuditLogger::log(
            $user,
            'LOGIN',
            'session',
            $user['id'],
            'Masuk ke panel /admin sebagai ' . ($user['role'] === 'super_admin' ? 'Super Admin' : 'Admin Biro'),
            null,
            ['role' => $user['role'], 'bureau_id' => $user['bureau_id']],
            $user['bureau_id'] !== null ? (int) $user['bureau_id'] : null,
            $request
        );

        Session::flash('success', 'Berhasil masuk sebagai ' . $user['full_name'] . '.');
        Response::redirect('/admin');
    }

    public function logout(Request $request): void
    {
        $admin = Auth::webAdmin();
        if ($admin !== null && Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            AuditLogger::log($admin, 'LOGOUT', 'session', $admin['id'], 'Keluar dari panel /admin', null, null, null, $request);
            Session::forget('admin_id');
        }
        Response::redirect('/admin');
    }

    public function classes(Request $request): void
    {
        $admin = $this->requireAdmin();
        $scope = $this->scopedBureauId($admin);
        $bureaus = (new BureauRepository())->all();
        $classes = (new ClassRepository())->all($scope);
        $editId = (int) ($request->query('edit') ?? 0);
        $editRow = $editId > 0 ? (new ClassRepository())->findById($editId) : null;

        if ($editRow !== null && !Auth::canAccessBureau($admin, (int) $editRow['bureau_id'])) {
            $editRow = null;
        }

        $this->renderAdminView('admin/classes', [
            'title' => 'Kelola Kelas',
            'admin' => $admin,
            'bureaus' => $bureaus,
            'classes' => $classes,
            'editRow' => $editRow,
            'activeNav' => 'classes',
        ]);
    }

    public function saveClass(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/classes');

        $id = (int) $request->input('id', 0);
        $repo = new ClassRepository();
        $isUpdate = $id > 0;

        if (!$this->enforcePermission($admin, $isUpdate ? 'update' : 'create', '/admin/classes')) {
            return;
        }

        $bureauId = $this->resolveTargetBureauId($admin, (int) $request->input('bureau_id', 0));
        $payload = [
            'bureau_id' => $bureauId,
            'code' => trim((string) $request->input('code', '')),
            'name' => trim((string) $request->input('name', '')),
            'semester' => trim((string) $request->input('semester', 'Ganjil 2026/2027')),
            'credits' => (int) $request->input('credits', 3),
            'capacity' => (int) $request->input('capacity', 40),
            'description' => trim((string) $request->input('description', '')),
            'is_active' => $request->input('is_active') !== null,
        ];

        if ($payload['code'] === '' || $payload['name'] === '' || $bureauId <= 0) {
            Session::flash('error', 'Kode kelas, nama kelas, dan biro wajib diisi.');
            Response::redirect('/admin/classes');
        }

        if ($isUpdate) {
            $before = $repo->findById($id);
            if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
                Session::flash('error', 'Kelas tidak ditemukan atau berada di luar wewenang biro Anda.');
                Response::redirect('/admin/classes');
            }
            $repo->update($id, $payload);
            AuditLogger::log($admin, 'UPDATE', 'class', $id, "Memperbarui kelas {$payload['code']} ({$payload['name']})", $before, $payload, $bureauId, $request);
            Session::flash('success', "Kelas {$payload['code']} berhasil diperbarui.");
        } else {
            $newId = $repo->create($payload);
            AuditLogger::log($admin, 'CREATE', 'class', $newId, "Menambahkan kelas {$payload['code']} ({$payload['name']})", null, $payload, $bureauId, $request);
            Session::flash('success', "Kelas {$payload['code']} berhasil ditambahkan.");
        }

        Response::redirect('/admin/classes');
    }

    public function deleteClass(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/classes');

        if (!$this->enforcePermission($admin, 'delete', '/admin/classes')) {
            return;
        }

        $id = (int) $request->input('id', 0);
        $repo = new ClassRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Session::flash('error', 'Kelas tidak ditemukan atau berada di luar biro Anda.');
            Response::redirect('/admin/classes');
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'class', $id, "Menghapus kelas {$before['code']} ({$before['name']})", $before, null, (int) $before['bureau_id'], $request);
        Session::flash('success', "Kelas {$before['code']} telah dihapus.");
        Response::redirect('/admin/classes');
    }

    public function materials(Request $request): void
    {
        $admin = $this->requireAdmin();
        $scope = $this->scopedBureauId($admin);
        $classes = (new ClassRepository())->all($scope);
        $materials = (new MaterialRepository())->all($scope);
        $editId = (int) ($request->query('edit') ?? 0);
        $editRow = $editId > 0 ? (new MaterialRepository())->findById($editId) : null;

        if ($editRow !== null && !Auth::canAccessBureau($admin, (int) $editRow['bureau_id'])) {
            $editRow = null;
        }

        $this->renderAdminView('admin/materials', [
            'title' => 'Kelola Materi Pembelajaran',
            'admin' => $admin,
            'classes' => $classes,
            'materials' => $materials,
            'editRow' => $editRow,
            'activeNav' => 'materials',
        ]);
    }

    public function saveMaterial(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/materials');

        $id = (int) $request->input('id', 0);
        $isUpdate = $id > 0;
        if (!$this->enforcePermission($admin, $isUpdate ? 'update' : 'create', '/admin/materials')) {
            return;
        }

        $classId = (int) $request->input('class_id', 0);
        $class = (new ClassRepository())->findById($classId);
        if ($class === null || !Auth::canAccessBureau($admin, (int) $class['bureau_id'])) {
            Session::flash('error', 'Kelas tidak valid atau berada di luar wewenang biro Anda.');
            Response::redirect('/admin/materials');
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
            Session::flash('error', 'Judul materi wajib diisi.');
            Response::redirect('/admin/materials');
        }

        $repo = new MaterialRepository();
        if ($isUpdate) {
            $before = $repo->findById($id);
            if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
                Session::flash('error', 'Materi tidak ditemukan atau di luar biro Anda.');
                Response::redirect('/admin/materials');
            }
            $repo->update($id, $payload);
            AuditLogger::log($admin, 'UPDATE', 'material', $id, "Memperbarui materi \"{$payload['title']}\"", $before, $payload, $bureauId, $request);
            Session::flash('success', 'Materi berhasil diperbarui.');
        } else {
            $newId = $repo->create($payload);
            AuditLogger::log($admin, 'CREATE', 'material', $newId, "Menambahkan materi \"{$payload['title']}\" pada {$class['code']}", null, $payload, $bureauId, $request);
            Session::flash('success', 'Materi berhasil ditambahkan.');
        }

        Response::redirect('/admin/materials');
    }

    public function deleteMaterial(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/materials');

        if (!$this->enforcePermission($admin, 'delete', '/admin/materials')) {
            return;
        }

        $id = (int) $request->input('id', 0);
        $repo = new MaterialRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Session::flash('error', 'Materi tidak ditemukan atau di luar biro Anda.');
            Response::redirect('/admin/materials');
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'material', $id, "Menghapus materi \"{$before['title']}\"", $before, null, (int) $before['bureau_id'], $request);
        Session::flash('success', 'Materi berhasil dihapus.');
        Response::redirect('/admin/materials');
    }

    public function lecturers(Request $request): void
    {
        $admin = $this->requireAdmin();
        $scope = $this->scopedBureauId($admin);
        $bureaus = (new BureauRepository())->all();
        $lecturers = (new LecturerRepository())->all($scope);
        $editId = (int) ($request->query('edit') ?? 0);
        $editRow = $editId > 0 ? (new LecturerRepository())->findById($editId) : null;

        if ($editRow !== null && !Auth::canAccessBureau($admin, (int) $editRow['bureau_id'])) {
            $editRow = null;
        }

        $this->renderAdminView('admin/lecturers', [
            'title' => 'Kelola Dosen',
            'admin' => $admin,
            'bureaus' => $bureaus,
            'lecturers' => $lecturers,
            'editRow' => $editRow,
            'activeNav' => 'lecturers',
        ]);
    }

    public function saveLecturer(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/lecturers');

        $id = (int) $request->input('id', 0);
        $isUpdate = $id > 0;
        if (!$this->enforcePermission($admin, $isUpdate ? 'update' : 'create', '/admin/lecturers')) {
            return;
        }

        $bureauId = $this->resolveTargetBureauId($admin, (int) $request->input('bureau_id', 0));
        $payload = [
            'bureau_id' => $bureauId,
            'nidn' => trim((string) $request->input('nidn', '')),
            'full_name' => trim((string) $request->input('full_name', '')),
            'email' => trim((string) $request->input('email', '')),
            'expertise' => trim((string) $request->input('expertise', '')),
            'phone' => trim((string) $request->input('phone', '')),
            'is_active' => $request->input('is_active') !== null,
        ];

        if ($payload['nidn'] === '' || $payload['full_name'] === '' || $bureauId <= 0) {
            Session::flash('error', 'NIDN, nama dosen, dan biro wajib diisi.');
            Response::redirect('/admin/lecturers');
        }

        $repo = new LecturerRepository();
        if ($isUpdate) {
            $before = $repo->findById($id);
            if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
                Session::flash('error', 'Data dosen tidak ditemukan atau di luar biro Anda.');
                Response::redirect('/admin/lecturers');
            }
            $repo->update($id, $payload);
            AuditLogger::log($admin, 'UPDATE', 'lecturer', $id, "Memperbarui data dosen {$payload['full_name']}", $before, $payload, $bureauId, $request);
            Session::flash('success', 'Data dosen berhasil diperbarui.');
        } else {
            $newId = $repo->create($payload);
            AuditLogger::log($admin, 'CREATE', 'lecturer', $newId, "Menambahkan dosen {$payload['full_name']} ({$payload['nidn']})", null, $payload, $bureauId, $request);
            Session::flash('success', 'Data dosen berhasil ditambahkan.');
        }

        Response::redirect('/admin/lecturers');
    }

    public function deleteLecturer(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/lecturers');

        if (!$this->enforcePermission($admin, 'delete', '/admin/lecturers')) {
            return;
        }

        $id = (int) $request->input('id', 0);
        $repo = new LecturerRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Session::flash('error', 'Data dosen tidak ditemukan atau di luar biro Anda.');
            Response::redirect('/admin/lecturers');
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'lecturer', $id, "Menghapus dosen {$before['full_name']}", $before, null, (int) $before['bureau_id'], $request);
        Session::flash('success', 'Data dosen berhasil dihapus.');
        Response::redirect('/admin/lecturers');
    }

    public function schedules(Request $request): void
    {
        $admin = $this->requireAdmin();
        $scope = $this->scopedBureauId($admin);
        $classes = (new ClassRepository())->all($scope);
        $lecturers = (new LecturerRepository())->all($scope);
        $zooms = (new ZoomMeetingRepository())->all($scope);
        $schedules = (new ScheduleRepository())->all($scope);
        $editId = (int) ($request->query('edit') ?? 0);
        $editRow = $editId > 0 ? (new ScheduleRepository())->findById($editId) : null;

        if ($editRow !== null && !Auth::canAccessBureau($admin, (int) $editRow['bureau_id'])) {
            $editRow = null;
        }

        $this->renderAdminView('admin/schedules', [
            'title' => 'Kelola Jadwal Kelas & Dosen',
            'admin' => $admin,
            'classes' => $classes,
            'lecturers' => $lecturers,
            'zooms' => $zooms,
            'schedules' => $schedules,
            'editRow' => $editRow,
            'activeNav' => 'schedules',
        ]);
    }

    public function saveSchedule(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/schedules');

        $id = (int) $request->input('id', 0);
        $isUpdate = $id > 0;
        if (!$this->enforcePermission($admin, $isUpdate ? 'update' : 'create', '/admin/schedules')) {
            return;
        }

        $classId = (int) $request->input('class_id', 0);
        $lecturerId = (int) $request->input('lecturer_id', 0);
        $class = (new ClassRepository())->findById($classId);
        $lecturer = (new LecturerRepository())->findById($lecturerId);

        if ($class === null || $lecturer === null || !Auth::canAccessBureau($admin, (int) $class['bureau_id'])) {
            Session::flash('error', 'Kelas atau dosen tidak valid untuk biro Anda.');
            Response::redirect('/admin/schedules');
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
            'zoom_meeting_id' => (int) $request->input('zoom_meeting_id', 0) ?: null,
            'notes' => trim((string) $request->input('notes', '')),
        ];

        $repo = new ScheduleRepository();
        if ($isUpdate) {
            $before = $repo->findById($id);
            if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
                Session::flash('error', 'Jadwal tidak ditemukan atau di luar biro Anda.');
                Response::redirect('/admin/schedules');
            }
            $repo->update($id, $payload);
            AuditLogger::log($admin, 'UPDATE', 'schedule', $id, "Memperbarui jadwal {$class['code']} ({$payload['day_of_week']} {$payload['start_time']})", $before, $payload, $bureauId, $request);
            Session::flash('success', 'Jadwal kelas berhasil diperbarui.');
        } else {
            $newId = $repo->create($payload);
            AuditLogger::log($admin, 'CREATE', 'schedule', $newId, "Menambahkan jadwal {$class['code']} bersama {$lecturer['full_name']} ({$payload['day_of_week']} {$payload['start_time']})", null, $payload, $bureauId, $request);
            Session::flash('success', 'Jadwal kelas baru berhasil ditambahkan.');
        }

        Response::redirect('/admin/schedules');
    }

    public function deleteSchedule(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/schedules');

        if (!$this->enforcePermission($admin, 'delete', '/admin/schedules')) {
            return;
        }

        $id = (int) $request->input('id', 0);
        $repo = new ScheduleRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Session::flash('error', 'Jadwal tidak ditemukan atau di luar biro Anda.');
            Response::redirect('/admin/schedules');
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'schedule', $id, "Menghapus jadwal {$before['class_code']} ({$before['day_of_week']} {$before['start_time']})", $before, null, (int) $before['bureau_id'], $request);
        Session::flash('success', 'Jadwal berhasil dihapus.');
        Response::redirect('/admin/schedules');
    }

    public function zoom(Request $request): void
    {
        $admin = $this->requireAdmin();
        $scope = $this->scopedBureauId($admin);
        $zoomService = new ZoomService();

        $this->renderAdminView('admin/zoom', [
            'title' => 'Kelas Zoom & Integrasi API',
            'admin' => $admin,
            'bureaus' => (new BureauRepository())->all(),
            'classes' => (new ClassRepository())->all($scope),
            'zooms' => (new ZoomMeetingRepository())->all($scope),
            'zoomConfigured' => $zoomService->isConfigured(),
            'zoomSource' => $zoomService->credentialsSource(),
            'activeNav' => 'zoom',
        ]);
    }

    public function saveZoom(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/zoom');

        if (!$this->enforcePermission($admin, 'create', '/admin/zoom')) {
            return;
        }

        $bureauId = $this->resolveTargetBureauId($admin, (int) $request->input('bureau_id', 0));
        $classId = (int) $request->input('class_id', 0) ?: null;
        $topic = trim((string) $request->input('topic', ''));
        $startTime = trim((string) $request->input('start_time', ''));
        $duration = max(15, (int) $request->input('duration_minutes', 90));
        $passcode = trim((string) $request->input('passcode', ''));
        $mode = (string) $request->input('creation_mode', 'api');
        $manualUrl = trim((string) $request->input('join_url', ''));

        if ($topic === '' || $startTime === '' || $bureauId <= 0) {
            Session::flash('error', 'Topik kelas, waktu mulai, dan biro wajib diisi.');
            Response::redirect('/admin/zoom');
        }

        $repo = new ZoomMeetingRepository();
        $zoomService = new ZoomService();

        if ($mode === 'api') {
            $res = $zoomService->createMeeting($topic, $startTime, $duration, $passcode);
            if (!$res['ok']) {
                Session::flash('error', 'Zoom API error: ' . ($res['error'] ?? 'Tidak diketahui') . '. Periksa token OAuth atau gunakan mode Link Manual.');
                Response::redirect('/admin/zoom');
            }

            $m = $res['meeting'];
            $newId = $repo->create([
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

            AuditLogger::log($admin, 'CREATE', 'zoom_meeting', $newId, "Membuat kelas Zoom via API: {$m['topic']} (ID {$m['zoom_id']})", null, $m, $bureauId, $request);
            Session::flash('success', "Kelas Zoom berhasil dibuat langsung melalui Zoom API (ID: {$m['zoom_id']}).");
            Response::redirect('/admin/zoom');
        }

        if ($manualUrl === '' || !filter_var($manualUrl, FILTER_VALIDATE_URL)) {
            Session::flash('error', 'URL Zoom manual harus berupa tautan yang valid.');
            Response::redirect('/admin/zoom');
        }

        $zoomId = trim((string) $request->input('zoom_id', '')) ?: (string) random_int(80000000000, 89999999999);
        $newId = $repo->create([
            'bureau_id' => $bureauId,
            'class_id' => $classId,
            'zoom_id' => $zoomId,
            'topic' => $topic,
            'start_time' => $startTime,
            'duration_minutes' => $duration,
            'join_url' => $manualUrl,
            'start_url' => '',
            'passcode' => $passcode,
            'source' => 'manual',
            'status' => 'scheduled',
            'created_by' => (int) $admin['id'],
        ]);

        AuditLogger::log($admin, 'CREATE', 'zoom_meeting', $newId, "Menambahkan kelas Zoom manual: {$topic}", null, ['join_url' => $manualUrl], $bureauId, $request);
        Session::flash('success', 'Kelas Zoom manual berhasil disimpan.');
        Response::redirect('/admin/zoom');
    }

    public function syncZoom(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/zoom');

        if (!$this->enforcePermission($admin, 'create', '/admin/zoom')) {
            return;
        }

        $zoomService = new ZoomService();
        $res = $zoomService->listRemoteMeetings();
        if (!$res['ok']) {
            Session::flash('error', 'Gagal sinkronisasi Zoom API: ' . ($res['error'] ?? 'Periksa token OAuth.'));
            Response::redirect('/admin/zoom');
        }

        $repo = new ZoomMeetingRepository();
        $bureauId = $this->resolveTargetBureauId($admin, (int) $request->input('bureau_id', 1));
        $imported = 0;

        foreach ($res['meetings'] ?? [] as $remote) {
            $remoteId = (string) ($remote['id'] ?? '');
            if ($remoteId === '' || $repo->findByZoomId($remoteId) !== null) {
                continue;
            }
            $repo->create([
                'bureau_id' => $bureauId,
                'class_id' => null,
                'zoom_id' => $remoteId,
                'topic' => (string) ($remote['topic'] ?? 'Pertemuan Zoom'),
                'start_time' => (string) ($remote['start_time'] ?? date('Y-m-d H:i:s')),
                'duration_minutes' => (int) ($remote['duration'] ?? 60),
                'join_url' => (string) ($remote['join_url'] ?? ''),
                'start_url' => '',
                'passcode' => '',
                'source' => 'zoom_api',
                'status' => 'scheduled',
                'created_by' => (int) $admin['id'],
            ]);
            $imported++;
        }

        AuditLogger::log($admin, 'ZOOM_SYNC', 'zoom_meeting', null, "Sinkronisasi Zoom API: {$imported} meeting baru diimpor", null, ['imported' => $imported], $bureauId, $request);
        Session::flash('success', "Sinkronisasi Zoom selesai: {$imported} sesi baru diimpor.");
        Response::redirect('/admin/zoom');
    }

    public function saveZoomSettings(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/zoom');

        if (!Auth::isSuperAdmin($admin)) {
            Session::flash('error', 'Hanya Super Admin yang dapat menyimpan kredensial API Zoom.');
            Response::redirect('/admin/zoom');
        }

        $settings = new SettingsRepository();
        $settings->set('zoom_account_id', trim((string) $request->input('zoom_account_id', '')));
        $settings->set('zoom_client_id', trim((string) $request->input('zoom_client_id', '')));
        $secret = trim((string) $request->input('zoom_client_secret', ''));
        if ($secret !== '') {
            $settings->set('zoom_client_secret', $secret);
        }
        $settings->set('zoom_host_email', trim((string) $request->input('zoom_host_email', 'me')) ?: 'me');

        AuditLogger::log($admin, 'UPDATE', 'zoom_settings', null, 'Memperbarui konfigurasi kredensial Zoom Server-to-Server OAuth', null, ['zoom_host_email' => $request->input('zoom_host_email', 'me')], null, $request);
        Session::flash('success', 'Konfigurasi Zoom API berhasil disimpan.');
        Response::redirect('/admin/zoom');
    }

    public function deleteZoom(Request $request): void
    {
        $admin = $this->requireAdmin();
        $this->verifyCsrfOrBack($request, '/admin/zoom');

        if (!$this->enforcePermission($admin, 'delete', '/admin/zoom')) {
            return;
        }

        $id = (int) $request->input('id', 0);
        $repo = new ZoomMeetingRepository();
        $before = $repo->findById($id);
        if ($before === null || !Auth::canAccessBureau($admin, (int) $before['bureau_id'])) {
            Session::flash('error', 'Meeting Zoom tidak ditemukan atau di luar biro Anda.');
            Response::redirect('/admin/zoom');
        }

        if (($before['source'] ?? '') === 'zoom_api') {
            (new ZoomService())->deleteRemoteMeeting((string) $before['zoom_id']);
        }

        $repo->delete($id);
        AuditLogger::log($admin, 'DELETE', 'zoom_meeting', $id, "Menghapus sesi Zoom: {$before['topic']}", $before, null, (int) $before['bureau_id'], $request);
        Session::flash('success', 'Sesi Zoom telah dihapus.');
        Response::redirect('/admin/zoom');
    }

    public function permissions(Request $request): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::isSuperAdmin($admin)) {
            Session::flash('error', 'Halaman pengaturan peran & biro hanya dapat diakses oleh Super Admin.');
            Response::redirect('/admin');
        }

        $this->renderAdminView('admin/permissions', [
            'title' => 'Pengaturan Hak Akses & Biro',
            'admin' => $admin,
            'bureaus' => (new BureauRepository())->all(),
            'admins' => (new UserRepository())->listAdmins(),
            'allUsers' => (new UserRepository())->listAllUsers(),
            'activeNav' => 'permissions',
        ]);
    }

    public function saveBureau(Request $request): void
    {
        $admin = $this->requireSuperAdmin();
        $this->verifyCsrfOrBack($request, '/admin/permissions');

        $code = trim((string) $request->input('code', ''));
        $name = trim((string) $request->input('name', ''));
        $desc = trim((string) $request->input('description', ''));

        if ($code === '' || $name === '') {
            Session::flash('error', 'Kode dan nama biro wajib diisi.');
            Response::redirect('/admin/permissions');
        }

        $id = (new BureauRepository())->create(['code' => $code, 'name' => $name, 'description' => $desc]);
        AuditLogger::log($admin, 'CREATE', 'bureau', $id, "Menambahkan biro baru {$code} ({$name})", null, ['code' => $code, 'name' => $name], $id, $request);
        Session::flash('success', "Biro {$name} berhasil ditambahkan.");
        Response::redirect('/admin/permissions');
    }

    public function saveAdminAccount(Request $request): void
    {
        $admin = $this->requireSuperAdmin();
        $this->verifyCsrfOrBack($request, '/admin/permissions');

        $fullName = trim((string) $request->input('full_name', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $role = (string) $request->input('role', 'bureau_admin');
        $bureauId = (int) $request->input('bureau_id', 0) ?: null;

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            Session::flash('error', 'Nama, email valid, dan kata sandi (minimal 8 karakter) wajib diisi.');
            Response::redirect('/admin/permissions');
        }

        if (!in_array($role, ['super_admin', 'bureau_admin'], true)) {
            $role = 'bureau_admin';
        }

        if ($role === 'bureau_admin' && $bureauId === null) {
            Session::flash('error', 'Admin Biro wajib ditugaskan ke salah satu biro.');
            Response::redirect('/admin/permissions');
        }

        $repo = new UserRepository();
        if ($repo->findByEmail($email) !== null) {
            Session::flash('error', 'Email sudah terdaftar.');
            Response::redirect('/admin/permissions');
        }

        $payload = [
            'full_name' => $fullName,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'bureau_id' => $bureauId,
            'can_create' => $request->input('can_create') !== null,
            'can_update' => $request->input('can_update') !== null,
            'can_delete' => $request->input('can_delete') !== null,
            'is_active' => true,
        ];

        $newId = $repo->createUser($payload);
        AuditLogger::log($admin, 'CREATE', 'admin_user', $newId, "Membuat akun {$role} untuk {$fullName} ({$email})", null, ['role' => $role, 'bureau_id' => $bureauId], $bureauId, $request);
        Session::flash('success', "Akun admin {$fullName} berhasil dibuat.");
        Response::redirect('/admin/permissions');
    }

    public function updatePermissions(Request $request): void
    {
        $admin = $this->requireSuperAdmin();
        $this->verifyCsrfOrBack($request, '/admin/permissions');

        $targetId = (int) $request->input('user_id', 0);
        $repo = new UserRepository();
        $before = $repo->findById($targetId);

        if ($before === null) {
            Session::flash('error', 'Akun pengguna tidak ditemukan.');
            Response::redirect('/admin/permissions');
        }

        if ($targetId === (int) $admin['id']) {
            Session::flash('error', 'Demi keamanan, Anda tidak dapat menurunkan hak akses akun Anda sendiri.');
            Response::redirect('/admin/permissions');
        }

        $role = (string) $request->input('role', $before['role']);
        if (!in_array($role, ['super_admin', 'bureau_admin', 'user'], true)) {
            $role = 'user';
        }

        $bureauId = (int) $request->input('bureau_id', 0) ?: null;
        if ($role === 'bureau_admin' && $bureauId === null) {
            Session::flash('error', 'Admin Biro wajib memilih biro yang dikelola.');
            Response::redirect('/admin/permissions');
        }

        $payload = [
            'role' => $role,
            'bureau_id' => $bureauId,
            'can_create' => $request->input('can_create') !== null,
            'can_update' => $request->input('can_update') !== null,
            'can_delete' => $request->input('can_delete') !== null,
            'is_active' => $request->input('is_active') !== null,
        ];

        $repo->updatePermissions($targetId, $payload);
        AuditLogger::log(
            $admin,
            'PERMISSION_UPDATE',
            'admin_permission',
            $targetId,
            "Mengubah hak akses {$before['full_name']}: role={$role}, create=" . ($payload['can_create'] ? '1' : '0') . ", update=" . ($payload['can_update'] ? '1' : '0') . ", delete=" . ($payload['can_delete'] ? '1' : '0'),
            [
                'role' => $before['role'],
                'bureau_id' => $before['bureau_id'],
                'can_create' => (bool) $before['can_create'],
                'can_update' => (bool) $before['can_update'],
                'can_delete' => (bool) $before['can_delete'],
                'is_active' => (bool) $before['is_active'],
            ],
            $payload,
            $bureauId,
            $request
        );

        Session::flash('success', "Hak akses {$before['full_name']} berhasil diperbarui.");
        Response::redirect('/admin/permissions');
    }

    public function saveInstitutionSettings(Request $request): void
    {
        $admin = $this->requireSuperAdmin();
        $this->verifyCsrfOrBack($request, '/admin/permissions');

        $name = trim((string) $request->input('institution_name', ''));
        $tagline = trim((string) $request->input('institution_tagline', ''));

        $settings = new SettingsRepository();
        if ($name !== '') {
            $settings->set('institution_name', $name);
        }
        if ($tagline !== '') {
            $settings->set('institution_tagline', $tagline);
        }

        AuditLogger::log($admin, 'UPDATE', 'app_settings', null, 'Memperbarui identitas institusi sistem', null, ['institution_name' => $name], null, $request);
        Session::flash('success', 'Identitas institusi berhasil diperbarui.');
        Response::redirect('/admin/permissions');
    }

    public function logs(Request $request): void
    {
        $admin = $this->requireAdmin();
        $scope = $this->scopedBureauId($admin);

        $filterBureau = $scope;
        if ($scope === null && $request->query('bureau_id') !== null && $request->query('bureau_id') !== '') {
            $filterBureau = (int) $request->query('bureau_id');
        }

        $action = trim((string) ($request->query('action') ?? ''));
        $search = trim((string) ($request->query('q') ?? ''));

        $logs = (new AuditLogRepository())->list($filterBureau, $action !== '' ? $action : null, $search !== '' ? $search : null, 150);

        $this->renderAdminView('admin/logs', [
            'title' => 'Log Pengerjaan Admin',
            'admin' => $admin,
            'bureaus' => (new BureauRepository())->all(),
            'logs' => $logs,
            'filterAction' => $action,
            'filterBureau' => $filterBureau,
            'search' => $search,
            'activeNav' => 'logs',
        ]);
    }

    private function requireAdmin(): array
    {
        $admin = Auth::webAdmin();
        if ($admin === null) {
            Session::flash('error', 'Silakan masuk melalui halaman /admin terlebih dahulu.');
            Response::redirect('/admin');
        }
        return $admin;
    }

    private function requireSuperAdmin(): array
    {
        $admin = $this->requireAdmin();
        if (!Auth::isSuperAdmin($admin)) {
            Session::flash('error', 'Aksi ini hanya tersedia untuk Super Admin.');
            Response::redirect('/admin');
        }
        return $admin;
    }

    private function scopedBureauId(array $admin): ?int
    {
        if (Auth::isSuperAdmin($admin)) {
            return null;
        }
        return (int) ($admin['bureau_id'] ?? 0);
    }

    private function resolveTargetBureauId(array $admin, int $requestedBureauId): int
    {
        if (Auth::isSuperAdmin($admin)) {
            return $requestedBureauId;
        }
        return (int) ($admin['bureau_id'] ?? 0);
    }

    private function enforcePermission(array $admin, string $action, string $redirectPath): bool
    {
        if (Auth::can($admin, $action)) {
            return true;
        }

        $label = match ($action) {
            'create' => 'menambah data',
            'update' => 'mengubah data',
            'delete' => 'menghapus data',
            default => 'melakukan aksi ini',
        };

        Session::flash('error', "Izin ditolak: akun Anda tidak memiliki hak untuk {$label}. Hubungi Super Admin.");
        Response::redirect($redirectPath);
    }

    private function verifyCsrfOrBack(Request $request, string $redirectPath): void
    {
        if (!Session::verifyCsrf((string) $request->input('_csrf', ''))) {
            Session::flash('error', 'Token keamanan formulir kedaluwarsa. Coba lagi.');
            Response::redirect($redirectPath);
        }
    }

    private function renderAdminView(string $template, array $data): void
    {
        $data['settings'] = (new SettingsRepository())->allMap();
        $data['flash'] = Session::pullFlash();
        Response::html(View::render($template, $data, 'admin'));
    }
}
