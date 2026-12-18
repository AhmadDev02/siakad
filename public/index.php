<?php
declare(strict_types=1);

use App\Controllers\Api\ApiAdminController;
use App\Controllers\Api\ApiAuthController;
use App\Controllers\Api\ApiPublicController;
use App\Controllers\Web\AdminController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\DashboardController;
use App\Controllers\Web\HomeController;
use App\Core\Config;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

if (PHP_SAPI === 'cli-server') {
    $urlPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $staticFile = __DIR__ . ($urlPath ?: '');
    if ($urlPath && $urlPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} else {
    require_once dirname(__DIR__) . '/src/autoload.php';
}

Env::load(dirname(__DIR__) . '/.env');

$request = new Request();
$router = new Router();

// Web routes (Welcome, User Auth, User Dashboard)
$home = new HomeController();
$auth = new AuthController();
$dash = new DashboardController();
$admin = new AdminController();

$router->get('/', [$home, 'index']);
$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/register', [$auth, 'showRegister']);
$router->post('/register', [$auth, 'register']);
$router->post('/logout', [$auth, 'logout']);

$router->get('/dashboard', [$dash, 'index']);
$router->post('/dashboard/enroll', [$dash, 'toggleEnroll']);

// Unified Admin Portal (/admin for both Super Admin and Admin Biro)
$router->get('/admin', [$admin, 'index']);
$router->post('/admin/login', [$admin, 'login']);
$router->post('/admin/logout', [$admin, 'logout']);

$router->get('/admin/classes', [$admin, 'classes']);
$router->post('/admin/classes/save', [$admin, 'saveClass']);
$router->post('/admin/classes/delete', [$admin, 'deleteClass']);

$router->get('/admin/materials', [$admin, 'materials']);
$router->post('/admin/materials/save', [$admin, 'saveMaterial']);
$router->post('/admin/materials/delete', [$admin, 'deleteMaterial']);

$router->get('/admin/lecturers', [$admin, 'lecturers']);
$router->post('/admin/lecturers/save', [$admin, 'saveLecturer']);
$router->post('/admin/lecturers/delete', [$admin, 'deleteLecturer']);

$router->get('/admin/schedules', [$admin, 'schedules']);
$router->post('/admin/schedules/save', [$admin, 'saveSchedule']);
$router->post('/admin/schedules/delete', [$admin, 'deleteSchedule']);

$router->get('/admin/zoom', [$admin, 'zoom']);
$router->post('/admin/zoom/save', [$admin, 'saveZoom']);
$router->post('/admin/zoom/sync', [$admin, 'syncZoom']);
$router->post('/admin/zoom/settings', [$admin, 'saveZoomSettings']);
$router->post('/admin/zoom/delete', [$admin, 'deleteZoom']);

$router->get('/admin/permissions', [$admin, 'permissions']);
$router->post('/admin/bureaus/save', [$admin, 'saveBureau']);
$router->post('/admin/permissions/create-admin', [$admin, 'saveAdminAccount']);
$router->post('/admin/permissions/update', [$admin, 'updatePermissions']);
$router->post('/admin/settings/save', [$admin, 'saveInstitutionSettings']);

$router->get('/admin/logs', [$admin, 'logs']);

// REST API v1 for Flutter Mobile & External Clients
$apiAuth = new ApiAuthController();
$apiPub = new ApiPublicController();
$apiAdm = new ApiAdminController();

$router->get('/api/v1/health', [$apiPub, 'health']);
$router->post('/api/v1/auth/register', [$apiAuth, 'register']);
$router->post('/api/v1/auth/login', [$apiAuth, 'login']);
$router->get('/api/v1/auth/me', [$apiAuth, 'me']);

$router->get('/api/v1/dashboard', [$apiPub, 'dashboard']);
$router->get('/api/v1/bureaus', [$apiPub, 'bureaus']);
$router->get('/api/v1/classes', [$apiPub, 'classes']);
$router->get('/api/v1/classes/{id}', [$apiPub, 'classDetail']);
$router->post('/api/v1/classes/{id}/enroll', [$apiPub, 'toggleEnroll']);
$router->get('/api/v1/schedules', [$apiPub, 'schedules']);
$router->get('/api/v1/materials', [$apiPub, 'materials']);
$router->get('/api/v1/lecturers', [$apiPub, 'lecturers']);
$router->get('/api/v1/zoom/meetings', [$apiPub, 'zoomMeetings']);

// Admin REST API v1 (RBAC & Bureau Scoped + Audit Logged)
$router->get('/api/v1/admin/classes', [$apiAdm, 'listClasses']);
$router->post('/api/v1/admin/classes', [$apiAdm, 'createClass']);
$router->put('/api/v1/admin/classes/{id}', [$apiAdm, 'updateClass']);
$router->delete('/api/v1/admin/classes/{id}', [$apiAdm, 'deleteClass']);

$router->get('/api/v1/admin/schedules', [$apiAdm, 'listSchedules']);
$router->post('/api/v1/admin/schedules', [$apiAdm, 'createSchedule']);
$router->delete('/api/v1/admin/schedules/{id}', [$apiAdm, 'deleteSchedule']);

$router->get('/api/v1/admin/materials', [$apiAdm, 'listMaterials']);
$router->post('/api/v1/admin/materials', [$apiAdm, 'createMaterial']);
$router->delete('/api/v1/admin/materials/{id}', [$apiAdm, 'deleteMaterial']);

$router->post('/api/v1/admin/zoom/meetings', [$apiAdm, 'createZoomMeeting']);
$router->get('/api/v1/admin/logs', [$apiAdm, 'listLogs']);
$router->get('/api/v1/admin/permissions', [$apiAdm, 'listPermissions']);
$router->patch('/api/v1/admin/permissions/{id}', [$apiAdm, 'updatePermissions']);

try {
    $router->dispatch($request);
} catch (Throwable $e) {
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $msg = Config::isLocal() ? $e->getMessage() : 'Terjadi kesalahan pada server.';
    if ($request->isApi()) {
        Response::error($msg, 500);
    }
    Response::html('<h1>500 Terjadi Kesalahan Server</h1><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>', 500);
}
