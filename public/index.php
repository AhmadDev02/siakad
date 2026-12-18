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
ini_set('display_errors', Config::isLocal() ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$request = new Request();
$router = new Router();

// Web routes (Welcome, User Auth, User Dashboard)
$homeController = new HomeController();
$authController = new AuthController();
$dashboardController = new DashboardController();
$adminController = new AdminController();

$router->get('/', [$homeController, 'index']);
$router->get('/kebijakan-umum', [$homeController, 'privacy']);
$router->get('/ketentuan', [$homeController, 'terms']);
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);
$router->post('/logout', [$authController, 'logout']);

$router->get('/dashboard', [$dashboardController, 'index']);
$router->post('/dashboard/enroll', [$dashboardController, 'toggleEnroll']);

// Unified Admin Portal (/admin for both Super Admin and Admin Biro)
$router->get('/admin', [$adminController, 'index']);
$router->post('/admin/login', [$adminController, 'login']);
$router->post('/admin/logout', [$adminController, 'logout']);

$router->get('/admin/classes', [$adminController, 'classes']);
$router->post('/admin/classes/save', [$adminController, 'saveClass']);
$router->post('/admin/classes/delete', [$adminController, 'deleteClass']);

$router->get('/admin/materials', [$adminController, 'materials']);
$router->post('/admin/materials/save', [$adminController, 'saveMaterial']);
$router->post('/admin/materials/delete', [$adminController, 'deleteMaterial']);

$router->get('/admin/lecturers', [$adminController, 'lecturers']);
$router->post('/admin/lecturers/save', [$adminController, 'saveLecturer']);
$router->post('/admin/lecturers/delete', [$adminController, 'deleteLecturer']);

$router->get('/admin/schedules', [$adminController, 'schedules']);
$router->post('/admin/schedules/save', [$adminController, 'saveSchedule']);
$router->post('/admin/schedules/delete', [$adminController, 'deleteSchedule']);

$router->get('/admin/zoom', [$adminController, 'zoom']);
$router->post('/admin/zoom/save', [$adminController, 'saveZoom']);
$router->post('/admin/zoom/sync', [$adminController, 'syncZoom']);
$router->post('/admin/zoom/settings', [$adminController, 'saveZoomSettings']);
$router->post('/admin/zoom/delete', [$adminController, 'deleteZoom']);

$router->get('/admin/permissions', [$adminController, 'permissions']);
$router->post('/admin/bureaus/save', [$adminController, 'saveBureau']);
$router->post('/admin/permissions/create-admin', [$adminController, 'saveAdminAccount']);
$router->post('/admin/permissions/update', [$adminController, 'updatePermissions']);
$router->post('/admin/settings/save', [$adminController, 'saveInstitutionSettings']);

$router->get('/admin/logs', [$adminController, 'logs']);

// REST API v1 for Flutter Mobile & External Clients
$apiAuthController = new ApiAuthController();
$apiPublicController = new ApiPublicController();
$apiAdminController = new ApiAdminController();

$router->get('/api/v1/health', [$apiPublicController, 'health']);
$router->post('/api/v1/auth/register', [$apiAuthController, 'register']);
$router->post('/api/v1/auth/login', [$apiAuthController, 'login']);
$router->get('/api/v1/auth/me', [$apiAuthController, 'me']);

$router->get('/api/v1/dashboard', [$apiPublicController, 'dashboard']);
$router->get('/api/v1/bureaus', [$apiPublicController, 'bureaus']);
$router->get('/api/v1/classes', [$apiPublicController, 'classes']);
$router->get('/api/v1/classes/{id}', [$apiPublicController, 'classDetail']);
$router->post('/api/v1/classes/{id}/enroll', [$apiPublicController, 'toggleEnroll']);
$router->get('/api/v1/schedules', [$apiPublicController, 'schedules']);
$router->get('/api/v1/materials', [$apiPublicController, 'materials']);
$router->get('/api/v1/lecturers', [$apiPublicController, 'lecturers']);
$router->get('/api/v1/zoom/meetings', [$apiPublicController, 'zoomMeetings']);

// Admin REST API v1 (RBAC & Bureau Scoped + Audit Logged)
$router->get('/api/v1/admin/classes', [$apiAdminController, 'listClasses']);
$router->post('/api/v1/admin/classes', [$apiAdminController, 'createClass']);
$router->put('/api/v1/admin/classes/{id}', [$apiAdminController, 'updateClass']);
$router->delete('/api/v1/admin/classes/{id}', [$apiAdminController, 'deleteClass']);

$router->get('/api/v1/admin/schedules', [$apiAdminController, 'listSchedules']);
$router->post('/api/v1/admin/schedules', [$apiAdminController, 'createSchedule']);
$router->delete('/api/v1/admin/schedules/{id}', [$apiAdminController, 'deleteSchedule']);

$router->get('/api/v1/admin/materials', [$apiAdminController, 'listMaterials']);
$router->post('/api/v1/admin/materials', [$apiAdminController, 'createMaterial']);
$router->delete('/api/v1/admin/materials/{id}', [$apiAdminController, 'deleteMaterial']);

$router->post('/api/v1/admin/zoom/meetings', [$apiAdminController, 'createZoomMeeting']);
$router->get('/api/v1/admin/logs', [$apiAdminController, 'listLogs']);
$router->get('/api/v1/admin/permissions', [$apiAdminController, 'listPermissions']);
$router->patch('/api/v1/admin/permissions/{id}', [$apiAdminController, 'updatePermissions']);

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
