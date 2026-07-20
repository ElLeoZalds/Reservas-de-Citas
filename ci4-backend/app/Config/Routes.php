<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Rutas públicas (sin autenticación)
$routes->group('', ['namespace' => 'App\Controllers'], function ($routes) {
    // Auth routes
    $routes->post('api/auth/register', 'AuthController::register');
    $routes->post('api/auth/login', 'AuthController::login');
});

// Rutas protegidas con JWT
$routes->group('api', ['namespace' => 'App\Controllers', 'filter' => 'jwt'], function ($routes) {
    // Auth
    $routes->post('auth/logout', 'AuthController::logout');
    $routes->get('auth/me', 'AuthController::me');
    
    // Servicios (públicos para lectura, admin para escritura)
    $routes->get('services', 'ServiceController::index');
    $routes->get('services/available-slots', 'ServiceController::getAvailableSlots');
    $routes->get('services/(:num)', 'ServiceController::show/$1');
    
    // Citas (usuarios autenticados)
    $routes->get('appointments', 'AppointmentController::index');
    $routes->get('appointments/(:num)', 'AppointmentController::show/$1');
    $routes->post('appointments', 'AppointmentController::store');
    $routes->put('appointments/(:num)', 'AppointmentController::update/$1');
    $routes->delete('appointments/(:num)', 'AppointmentController::delete/$1');
    $routes->put('appointments/(:num)/cancel', 'AppointmentController::cancel/$1');
    
    // Dashboard (solo admin)
    $routes->get('admin/dashboard', 'AdminController::dashboard', ['filter' => 'role:admin']);
    $routes->get('admin/users', 'AdminController::users', ['filter' => 'role:admin']);
    $routes->get('admin/appointments', 'AdminController::appointments', ['filter' => 'role:admin']);
    
    // CRUD Servicios (solo admin)
    $routes->post('services', 'ServiceController::store', ['filter' => 'role:admin']);
    $routes->put('services/(:num)', 'ServiceController::update/$1', ['filter' => 'role:admin']);
    $routes->delete('services/(:num)', 'ServiceController::delete/$1', ['filter' => 'role:admin']);
});

// Health check
$routes->get('/', function () {
    return service('response')->setJSON([
        'status' => 'ok',
        'message' => 'Sistema de Reservas API - Running'
    ]);
});

$routes->get('api/health', function () {
    return service('response')->setJSON([
        'status' => 'ok',
        'message' => 'API Health Check OK'
    ]);
});
