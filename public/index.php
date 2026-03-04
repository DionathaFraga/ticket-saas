<?php
/**
 * TICKET SAAS - Entry Point
 */

// Autoload
spl_autoload_register(function ($class) {
    $map = [
        'Core\\' => __DIR__ . '/../core/',
        'Controllers\\' => __DIR__ . '/../controllers/',
        'Models\\' => __DIR__ . '/../models/',
    ];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

// Config
$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['app']['timezone']);

// Helpers
require_once __DIR__ . '/../helpers/functions.php';

// ---------------------------------------------------
// INICIALIZAÇÃO DO STORAGE (cria diretórios, logs)
// ---------------------------------------------------
\Core\StorageManager::init();

// ---------------------------------------------------
// SESSION SEGURA
// ---------------------------------------------------
$sessionPath = __DIR__ . '/../storage/sessions';
if (is_dir($sessionPath) && is_writable($sessionPath)) {
    ini_set('session.save_path', $sessionPath);
}
session_name($config['session']['name']);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

// ---------------------------------------------------
// SUBDOMAIN DETECTION (resolve partner by domain)
// ---------------------------------------------------
try {
    \Core\Tenant::resolveByDomain();
} catch (\Throwable $e) {
    // DB may not be ready yet (install page)
}

// ---------------------------------------------------
// ERROR HANDLING GLOBAL
// ---------------------------------------------------
if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../storage/logs/php_errors.log');
}

// Handler global de exceções não capturadas
set_exception_handler(function (\Throwable $e) use ($config) {
    \Core\StorageManager::logError('UNCAUGHT_EXCEPTION', $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());

    if (!headers_sent()) {
        http_response_code(500);
    }

    if ($config['app']['debug']) {
        echo '<div style="font-family:monospace;padding:20px;background:#fee;border:2px solid #c00;margin:20px;border-radius:8px;">';
        echo '<h2 style="color:#c00;">Erro não tratado</h2>';
        echo '<p><strong>' . htmlspecialchars($e->getMessage()) . '</strong></p>';
        echo '<p>' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre></div>';
    } else {
        echo '<!DOCTYPE html><html><head><title>Erro</title></head><body style="font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;">'
           . '<div style="text-align:center;"><h1 style="color:#DC3545;">Erro Interno</h1><p>Ocorreu um erro. Tente novamente.</p>'
           . '<p style="font-size:11px;color:#999;margin-top:16px;">' . htmlspecialchars($e->getMessage()) . '<br>' . htmlspecialchars(basename($e->getFile())) . ':' . $e->getLine() . '</p>'
           . '<a href="/" style="color:#DC3545;">Voltar</a></div></body></html>';
    }
    exit;
});

// Handler de erros fatais
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
        \Core\StorageManager::logError('FATAL_ERROR', $error['message'] . ' em ' . $error['file'] . ':' . $error['line']);
    }
});

// ---------------------------------------------------
// ROUTES
// ---------------------------------------------------
use Core\Router;

// Health Check (sempre acessível)
Router::get('/health', function() {
    $health = \Core\StorageManager::healthCheck();
    $dbOk = false;
    try {
        \Core\Database::query('SELECT 1');
        $dbOk = true;
    } catch (\Throwable $e) {}

    $health['database'] = $dbOk ? 'connected' : 'error';
    $health['php_version'] = PHP_VERSION;
    $health['timestamp'] = date('Y-m-d H:i:s');

    header('Content-Type: application/json');
    http_response_code($health['ok'] && $dbOk ? 200 : 503);
    echo json_encode($health, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
});

// Auth Routes
Router::get('/login', 'AuthController@loginForm');
Router::post('/login', 'AuthController@login');
Router::get('/logout', 'AuthController@logout');
Router::get('/register', 'AuthController@registerForm');
Router::post('/register', 'AuthController@register');

// Profile (Meus Dados)
Router::get('/profile', 'ProfileController@index');
Router::post('/profile', 'ProfileController@update');
Router::get('/profile/password', 'ProfileController@passwordForm');
Router::post('/profile/password', 'ProfileController@passwordUpdate');
Router::post('/profile/photo', 'ProfileController@photo');

// Dashboard
Router::get('/', 'DashboardController@index');
Router::get('/dashboard', 'DashboardController@index');
Router::get('/api/dashboard/chart', 'DashboardController@chartData');

// Tickets (Chamados)
Router::get('/tickets', 'TicketController@index');
Router::get('/tickets/create', 'TicketController@create');
Router::post('/tickets/create', 'TicketController@store');
Router::get('/tickets/{id}', 'TicketController@show');
Router::post('/tickets/{id}/reply', 'TicketController@reply');
Router::post('/tickets/{id}/status', 'TicketController@updateStatus');
Router::post('/tickets/{id}/transfer', 'TicketController@transfer');
Router::post('/tickets/{id}/assign', 'TicketController@assign');
Router::post('/tickets/{id}/priority', 'TicketController@updatePriority');
Router::get('/tickets/{id}/changelog', 'TicketController@changelog');
Router::get('/tickets/{id}/edit', 'TicketController@edit');
Router::post('/tickets/{id}/edit', 'TicketController@update');
Router::get('/tickets/{id}/delete', 'TicketController@delete');
Router::get('/tickets/{id}/print', 'TicketController@printView');

// My Tickets (Meus Chamados)
Router::get('/my-tickets', 'TicketController@myTickets');

// Clients (Clientes)
Router::get('/clients', 'ClientController@index');
Router::get('/clients/create', 'ClientController@create');
Router::post('/clients/create', 'ClientController@store');
Router::get('/clients/{id}/edit', 'ClientController@edit');
Router::post('/clients/{id}/edit', 'ClientController@update');

// Organizations (Organizações)
Router::get('/organizations', 'OrganizationController@index');
Router::get('/organizations/create', 'OrganizationController@create');
Router::post('/organizations/create', 'OrganizationController@store');
Router::get('/organizations/{id}/edit', 'OrganizationController@edit');
Router::post('/organizations/{id}/edit', 'OrganizationController@update');
Router::post('/organizations/{id}/delete', 'OrganizationController@delete');
Router::post('/organizations/{id}/managers', 'OrganizationController@managers');

// Client validation
Router::get('/clients/{id}/validate', 'ClientController@validate_client');

// Reports (Relatórios)
Router::get('/reports', 'ReportController@index');
Router::get('/reports/basic', 'ReportController@basic');
Router::get('/reports/custom', 'ReportController@custom');
Router::get('/reports/charts', 'ReportController@charts');
Router::get('/reports/export', 'ReportController@export');
Router::get('/api/reports/data', 'ReportController@getData');

// Partner - Client Management (parceiro cria clientes)
Router::get('/partner/clients', 'Partner\ClientController@index');
Router::get('/partner/clients/create', 'Partner\ClientController@create');
Router::post('/partner/clients/create', 'Partner\ClientController@store');
Router::get('/partner/clients/{id}', 'Partner\ClientController@show');
Router::post('/partner/clients/{id}/status', 'Partner\ClientController@toggleStatus');
Router::post('/partner/clients/{id}/extend-trial', 'Partner\ClientController@extendTrial');
Router::post('/partner/clients/{id}/activate', 'Partner\ClientController@activate');
Router::post('/partner/clients/{id}/reset-password', 'Partner\ClientController@resetPassword');
Router::post('/partner/clients/{id}/delete', 'Partner\ClientController@delete');

// Admin - Licenses
Router::get('/admin/licenses', 'Admin\LicenseController@index');
Router::get('/admin/licenses/create', 'Admin\LicenseController@create');
Router::post('/admin/licenses/create', 'Admin\LicenseController@store');
Router::post('/admin/licenses/{id}/toggle', 'Admin\LicenseController@toggle');

// Admin - Partners
Router::get('/admin/partners', 'Admin\PartnerController@index');
Router::get('/admin/partners/create', 'Admin\PartnerController@create');
Router::post('/admin/partners/create', 'Admin\PartnerController@store');
Router::get('/admin/partners/{id}/edit', 'Admin\PartnerController@edit');
Router::post('/admin/partners/{id}/edit', 'Admin\PartnerController@update');
Router::post('/admin/partners/{id}/status', 'Admin\PartnerController@updateStatus');
Router::post('/admin/partners/{id}/licenses', 'Admin\PartnerController@updateLicenses');
Router::get('/admin/partners/{id}', 'Admin\PartnerController@show');

// Admin - Branding
Router::get('/admin/branding', 'Admin\BrandingController@index');
Router::post('/admin/branding', 'Admin\BrandingController@update');

// Settings
Router::get('/settings', 'SettingsController@index');
Router::post('/settings', 'SettingsController@update');
Router::get('/settings/departments', 'SettingsController@departments');
Router::get('/settings/departments/create', 'SettingsController@departmentCreate');
Router::get('/settings/departments/{id}/edit', 'SettingsController@departmentEdit');
Router::post('/settings/departments/save', 'SettingsController@saveDepartment');
Router::post('/settings/departments/{id}/delete', 'SettingsController@departmentDelete');
Router::get('/settings/users', 'SettingsController@users');
Router::post('/settings/users', 'SettingsController@saveUser');
Router::get('/settings/users/create', 'SettingsController@userCreate');
Router::get('/settings/users/{id}/edit', 'SettingsController@userEdit');
Router::post('/settings/users/password', 'SettingsController@userPassword');
Router::get('/settings/users/{id}/log', 'SettingsController@userLog');
Router::get('/settings/users/{id}/sessions', 'SettingsController@userSessions');
Router::post('/settings/users/{id}/delete', 'SettingsController@userDelete');
Router::get('/settings/sla', 'SettingsController@sla');
Router::post('/settings/sla', 'SettingsController@saveSla');
Router::post('/settings/sla/rule', 'SettingsController@saveSlaRule');
Router::post('/settings/sla/rule/update', 'SettingsController@updateSlaRule');
Router::post('/settings/sla/rule/{id}/delete', 'SettingsController@deleteSlaRule');

// Notifications
Router::post('/notifications/read', 'NotificationController@markRead');
Router::get('/api/notifications', 'NotificationController@getJson');
Router::post('/api/clients/create', 'ClientController@apiCreate');

// Avisos (Mural)
Router::get('/avisos', 'AvisosController@index');
Router::get('/avisos/create', 'AvisosController@create');
Router::post('/avisos/create', 'AvisosController@store');

// Settings extras
Router::get('/settings/categories', 'SettingsController@categories');
Router::get('/settings/categories/create', 'SettingsController@categoryForm');
Router::get('/settings/categories/{id}/edit', 'SettingsController@categoryForm');
Router::post('/settings/categories', 'SettingsController@saveCategory');
Router::get('/settings/custom-fields', 'SettingsController@customFields');
Router::get('/settings/custom-fields/create', 'SettingsController@customFieldForm');
Router::get('/settings/custom-fields/{id}/edit', 'SettingsController@customFieldForm');
Router::post('/settings/custom-fields', 'SettingsController@saveCustomField');
Router::post('/settings/custom-fields/{id}/delete', 'SettingsController@deleteCustomField');
Router::get('/settings/ticket-status', 'SettingsController@ticketStatuses');
Router::get('/settings/ticket-status/create', 'SettingsController@ticketStatusCreate');
Router::get('/settings/ticket-status/{id}/edit', 'SettingsController@ticketStatusEdit');
Router::get('/settings/ticket-status/{id}/tickets', 'SettingsController@ticketStatusTickets');
Router::post('/settings/ticket-status/save', 'SettingsController@saveTicketStatus');
Router::post('/settings/ticket-status/{id}/delete', 'SettingsController@deleteTicketStatus');

Router::get('/settings/responses', 'SettingsController@responses');
Router::get('/settings/responses/create', 'SettingsController@responseCreate');
Router::get('/settings/responses/{id}/edit', 'SettingsController@responseEdit');
Router::post('/settings/responses/save', 'SettingsController@saveResponse');
Router::post('/settings/responses/{id}/delete', 'SettingsController@deleteResponse');

// SLA por Cliente
Router::get('/clients/{id}/sla', 'ClientController@sla');
Router::post('/clients/{id}/sla', 'ClientController@saveSla');
Router::post('/clients/{id}/sla/rule', 'ClientController@saveRule');
Router::post('/clients/{id}/sla/rule/{ruleId}/delete', 'ClientController@deleteRule');
Router::get('/clients/{id}/departments', 'ClientController@departments');
Router::post('/clients/{id}/departments', 'ClientController@saveDepartments');
Router::get('/clients/{id}/hours', 'ClientController@hours');

// Dispatch
Router::dispatch();
