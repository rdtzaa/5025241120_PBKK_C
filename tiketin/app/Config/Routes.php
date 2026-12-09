<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------------------------------------------------------------------
// Publik
// ---------------------------------------------------------------------
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------------------------------------------------------------------
// Autentikasi
// ---------------------------------------------------------------------
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->get('register', 'AuthController::register');
    $routes->get('forgot-password', 'AuthController::forgot');
    $routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
    $routes->post('auth/login', 'AuthController::processLogin');
    $routes->post('auth/register', 'AuthController::processRegister');
    $routes->post('auth/forgot', 'AuthController::processForgot');
    $routes->post('auth/reset', 'AuthController::processReset');
});
$routes->post('logout', 'AuthController::logout');

// ---------------------------------------------------------------------
// Customer
// ---------------------------------------------------------------------
$routes->group('customer', ['filter' => ['auth', 'role:customer']], static function ($routes) {
    $routes->get('dashboard', 'CustomerController::index');

    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

    $routes->post('payments', 'PaymentController::store');
    $routes->get('payments/(:segment)', 'PaymentController::show/$1');
    $routes->get('payments/(:segment)/status', 'PaymentController::status/$1');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulate/$1');
    $routes->post('payments/(:segment)/proof', 'PaymentController::uploadProof/$1');
    $routes->get('payments/(:segment)/receipt', 'PaymentController::receipt/$1');

    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
    $routes->post('tickets/(:segment)/resend', 'ETicketController::resend/$1');
    $routes->get('tickets/(:segment)/calendar', 'ETicketController::calendar/$1');
    $routes->get('tickets/(:segment)', 'ETicketController::show/$1');

    $routes->get('profile', 'CustomerController::profile');
    $routes->post('profile', 'CustomerController::updateProfile');
    $routes->post('profile/password', 'CustomerController::updatePassword');
});

// ---------------------------------------------------------------------
// Admin & Event Organizer (organizer dibatasi ke acara miliknya)
// ---------------------------------------------------------------------
$routes->group('admin', ['filter' => ['auth', 'role:admin,organizer'], 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');

    $routes->get('events', 'EventController::index');
    $routes->get('events/new', 'EventController::new');
    $routes->post('events', 'EventController::create');
    $routes->post('events/bulk', 'EventController::bulk');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');

    $routes->get('tickets', 'TicketController::index');
    $routes->post('tickets', 'TicketController::create');
    $routes->put('tickets/(:num)', 'TicketController::update/$1');
    $routes->post('tickets/(:num)/toggle', 'TicketController::toggle/$1');

    $routes->get('bookings', 'TransactionController::bookings');
    $routes->get('payments', 'TransactionController::payments');
    $routes->post('payments/(:num)/verify', 'TransactionController::verify/$1');
    $routes->get('payments/(:num)/proof', 'TransactionController::proof/$1');
    $routes->post('bookings/(:num)/refund', 'TransactionController::refund/$1');
    $routes->post('bookings/(:num)/resend', 'TransactionController::resend/$1');
    $routes->get('transactions/export', 'TransactionController::export');

    $routes->get('etickets', 'ETicketController::index');
    $routes->get('attendees', 'ETicketController::index');
    $routes->get('checkins', 'CheckinController::index');

    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export', 'ReportController::export');

    // Khusus Super Admin
    $routes->group('', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('users', 'UserController::index');
        $routes->post('users', 'UserController::create');
        $routes->put('users/(:num)', 'UserController::update/$1');
        $routes->post('users/(:num)/toggle', 'UserController::toggle/$1');

        $routes->get('event-categories', 'EventCategoryController::index');
        $routes->post('event-categories', 'EventCategoryController::create');
        $routes->put('event-categories/(:num)', 'EventCategoryController::update/$1');
        $routes->delete('event-categories/(:num)', 'EventCategoryController::delete/$1');

        $routes->get('settings', 'SettingController::index');
        $routes->post('settings', 'SettingController::update');
    });
});

// ---------------------------------------------------------------------
// Ticket Officer (admin & organizer juga boleh memvalidasi, PRD bab 3)
// ---------------------------------------------------------------------
$routes->group('officer', ['filter' => ['auth', 'role:officer,admin,organizer']], static function ($routes) {
    $routes->get('/', 'ValidationController::index');
    $routes->get('scan/(:num)', 'ValidationController::scan/$1');
    $routes->post('validate', 'ValidationController::validateTicket');
    $routes->get('result/(:num)', 'ValidationController::result/$1');
    $routes->get('history/(:num)', 'ValidationController::history/$1');
});

// ---------------------------------------------------------------------
// Webhook payment gateway — tanpa sesi, diverifikasi lewat signature HMAC
// ---------------------------------------------------------------------
$routes->post('webhooks/payment', 'PaymentController::webhook');
