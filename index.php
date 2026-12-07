<?php
declare(strict_types=1);

/**
 * HomeCare — Single Entry Point (Front Controller)
 */

define('BASE_PATH', __DIR__);

$configFile = BASE_PATH . '/config/config.php';
if (!is_file($configFile)) {
    $configFile = BASE_PATH . '/config/config.example.php';
}
$config = require $configFile;

date_default_timezone_set($config['app']['timezone'] ?? 'Africa/Tunis');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Core & Helpers
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/core/Router.php';
require_once BASE_PATH . '/app/core/View.php';
require_once BASE_PATH . '/app/core/Validator.php';
require_once BASE_PATH . '/app/helpers/security.php';
require_once BASE_PATH . '/app/helpers/format.php';
require_once BASE_PATH . '/app/middleware/AuthMiddleware.php';

// Models
require_once BASE_PATH . '/app/models/User.php';
require_once BASE_PATH . '/app/models/Property.php';
require_once BASE_PATH . '/app/models/Service.php';
require_once BASE_PATH . '/app/models/Technician.php';
require_once BASE_PATH . '/app/models/RequestModel.php';
require_once BASE_PATH . '/app/models/Appointment.php';
require_once BASE_PATH . '/app/models/InterventionReport.php';
require_once BASE_PATH . '/app/models/Review.php';
require_once BASE_PATH . '/app/models/MaintenancePlan.php';

// Services (Central Mechanisms)
require_once BASE_PATH . '/app/services/MatchingService.php';
require_once BASE_PATH . '/app/services/SchedulingService.php';

// Controllers
require_once BASE_PATH . '/app/controllers/PublicController.php';
require_once BASE_PATH . '/app/controllers/AuthController.php';
require_once BASE_PATH . '/app/controllers/CustomerController.php';
require_once BASE_PATH . '/app/controllers/TechnicianController.php';
require_once BASE_PATH . '/app/controllers/AdminController.php';
require_once BASE_PATH . '/app/controllers/ApiController.php';

Database::init($config['db']);

$router = new Router();

// Middleware shorthands
$guestOnly  = [fn(string $r) => AuthMiddleware::requireGuest($r)];
$authOnly   = [fn(string $r) => AuthMiddleware::requireAuth($r)];
$customer   = [fn(string $r) => AuthMiddleware::requireRole(['customer'], $r)];
$technician = [fn(string $r) => AuthMiddleware::requireRole(['technician'], $r)];
$admin      = [fn(string $r) => AuthMiddleware::requireRole(['admin'], $r)];
$staff      = [fn(string $r) => AuthMiddleware::requireRole(['admin', 'technician'], $r)];

// Public Routes
$router->get('home',     [PublicController::class, 'home']);
$router->get('services', [PublicController::class, 'services']);
$router->get('about',    [PublicController::class, 'about']);
$router->get('contact',  [PublicController::class, 'contact']);
$router->post('contact', [PublicController::class, 'submitContact']);

// Authentication & Shared Account Routes
$router->get('login',            [AuthController::class, 'showLogin'], $guestOnly);
$router->post('login',           [AuthController::class, 'login'], $guestOnly);
$router->get('register',         [AuthController::class, 'showRegister'], $guestOnly);
$router->post('register',        [AuthController::class, 'register'], $guestOnly);
$router->post('logout',          [AuthController::class, 'logout'], $authOnly);
$router->get('profile',          [AuthController::class, 'showProfile'], $authOnly);
$router->post('profile/update',  [AuthController::class, 'updateProfile'], $authOnly);
$router->post('profile/password',[AuthController::class, 'changePassword'], $authOnly);

// Customer Routes
$router->get('customer/dashboard',                    [CustomerController::class, 'dashboard'], $customer);
$router->get('customer/properties',                   [CustomerController::class, 'properties'], $customer);
$router->post('customer/properties/store',            [CustomerController::class, 'storeProperty'], $customer);
$router->post('customer/properties/update',           [CustomerController::class, 'updateProperty'], $customer);
$router->post('customer/properties/delete',           [CustomerController::class, 'deleteProperty'], $customer);
$router->get('customer/create-request',               [CustomerController::class, 'createRequest'], $customer);
$router->post('customer/requests/store',              [CustomerController::class, 'storeRequest'], $customer);
$router->get('customer/requests',                     [CustomerController::class, 'requests'], $customer);
$router->get('customer/request-detail',               [CustomerController::class, 'requestDetail'], $customer);
$router->post('customer/requests/cancel',             [CustomerController::class, 'cancelRequest'], $customer);
$router->post('customer/reviews/store',               [CustomerController::class, 'submitReview'], $customer);
$router->get('customer/appointments',                 [CustomerController::class, 'appointments'], $customer);
$router->post('customer/appointments/confirm',        [CustomerController::class, 'confirmAppointment'], $customer);
$router->post('customer/appointments/reschedule',     [CustomerController::class, 'rescheduleAppointment'], $customer);
$router->get('customer/history',                      [CustomerController::class, 'history'], $customer);
$router->get('customer/maintenance-plans',            [CustomerController::class, 'maintenancePlans'], $customer);
$router->post('customer/maintenance-plans/store',     [CustomerController::class, 'storeMaintenancePlan'], $customer);
$router->post('customer/maintenance-plans/complete',  [CustomerController::class, 'completeMaintenanceCycle'], $customer);
$router->post('customer/maintenance-plans/delete',    [CustomerController::class, 'deleteMaintenancePlan'], $customer);

// Technician Routes
$router->get('technician/dashboard',              [TechnicianController::class, 'dashboard'], $technician);
$router->get('technician/profile',                [TechnicianController::class, 'profile'], $technician);
$router->get('technician/assignments',            [TechnicianController::class, 'assignments'], $technician);
$router->get('technician/assignment-detail',      [TechnicianController::class, 'assignmentDetail'], $technician);
$router->post('technician/assignments/status',    [TechnicianController::class, 'updateStatus'], $technician);
$router->post('technician/assignments/report',    [TechnicianController::class, 'submitReport'], $technician);
$router->get('technician/schedule',               [TechnicianController::class, 'schedule'], $technician);
$router->get('technician/availability',           [TechnicianController::class, 'availability'], $technician);
$router->post('technician/availability/save',     [TechnicianController::class, 'saveAvailability'], $technician);

// Administrator Routes
$router->get('admin/dashboard',                   [AdminController::class, 'dashboard'], $admin);
$router->get('admin/customers',                   [AdminController::class, 'customers'], $admin);
$router->post('admin/users/toggle-active',        [AdminController::class, 'toggleUserActive'], $admin);
$router->get('admin/technicians',                 [AdminController::class, 'technicians'], $admin);
$router->post('admin/technicians/store',          [AdminController::class, 'storeTechnician'], $admin);
$router->post('admin/technicians/update',         [AdminController::class, 'updateTechnician'], $admin);
$router->get('admin/services',                    [AdminController::class, 'services'], $admin);
$router->post('admin/services/store',             [AdminController::class, 'storeService'], $admin);
$router->post('admin/services/update',            [AdminController::class, 'updateService'], $admin);
$router->post('admin/services/delete',            [AdminController::class, 'deleteService'], $admin);
$router->get('admin/requests',                    [AdminController::class, 'requests'], $admin);
$router->get('admin/request-detail',              [AdminController::class, 'requestDetail'], $admin);
$router->post('admin/requests/update',            [AdminController::class, 'updateRequest'], $admin);
$router->get('admin/matching',                    [AdminController::class, 'matching'], $admin);
$router->post('admin/requests/assign',            [AdminController::class, 'assignTechnician'], $admin);
$router->get('admin/appointments',                [AdminController::class, 'appointments'], $admin);
$router->post('admin/appointments/update',        [AdminController::class, 'updateAppointmentStatus'], $admin);
$router->get('admin/reports',                     [AdminController::class, 'reports'], $admin);

// JSON Fetch API Routes
$router->get('api/available-slots',               [ApiController::class, 'availableSlots'], $admin);
$router->get('api/technician-matching',           [ApiController::class, 'technicianMatching'], $admin);
$router->post('api/update-request-status',        [ApiController::class, 'updateRequestStatus'], $staff);
$router->get('api/dashboard-stats',               [ApiController::class, 'dashboardStats'], $authOnly);

// Dispatch current request
try {
    $route = (string) ($_GET['route'] ?? 'home');
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $route);
} catch (Throwable $e) {
    $route = (string) ($_GET['route'] ?? 'home');
    if (str_starts_with($route, 'api/')) {
        json_response([
            'success' => false,
            'error'   => !empty($config['app']['debug']) ? $e->getMessage() : 'Internal server error.',
        ], 500);
    }
    http_response_code(500);
    View::render('errors/error', [
        'pageTitle' => 'Server Error',
        'code'      => 500,
        'title'     => 'Something went wrong',
        'message'   => !empty($config['app']['debug'])
            ? $e->getMessage()
            : 'An unexpected error occurred while processing your request.',
    ], 'public');
}
