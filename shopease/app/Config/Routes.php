<?php
$routes->get('/', 'Store::home');
$routes->get('about', 'Store::about');
$routes->get('contact', 'Store::contact');
$routes->get('catalog', 'Store::catalog');
$routes->get('product/(:num)', 'Store::product/$1');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::authenticate');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::store');
$routes->post('logout', 'AuthController::logout');
$routes->group('', ['filter'=>'auth:customer'], static function ($r) {
    $r->get('cart', 'Basket::cart');
    $r->post('cart/(:num)/(add|set|remove)', 'Basket::change/$1/$2');
    $r->match(['get','post'], 'checkout', 'Basket::checkout');
    $r->get('orders', 'Orders::index');
    $r->post('orders/(:num)/proof', 'Orders::upload/$1');
});
$routes->group('', ['filter'=>'auth:admin,operator,customer'], static function ($r) {
    $r->get('orders/(:num)', 'Orders::detail/$1');
    $r->get('orders/(:num)/proof', 'Orders::proof/$1');
});

// ---------------------------------------------------------------------
// Area staf (admin & operator) — HOL Week 12: Product Management
// ---------------------------------------------------------------------
$routes->group('admin', ['filter'=>'auth:admin,operator'], static function ($r) {
    $r->get('orders', 'Orders::index');
    $r->post('orders/(:num)/shipment', 'Orders::shipment/$1');

    // Produk
    $r->get('products', 'Admin\ProductController::index');
    $r->get('products/create', 'Admin\ProductController::create');
    $r->post('products/store', 'Admin\ProductController::store');
    $r->get('products/edit/(:num)', 'Admin\ProductController::edit/$1');
    $r->post('products/update/(:num)', 'Admin\ProductController::update/$1');
    $r->post('products/delete/(:num)', 'Admin\ProductController::delete/$1');
    // Tugas 3 — update stok cepat
    $r->post('products/(:num)/stock', 'Admin\ProductController::updateStock/$1');
    // Tugas 2 — galeri gambar
    $r->post('products/images/(:num)/primary', 'Admin\ProductController::setPrimary/$1');
    $r->post('products/images/(:num)/delete', 'Admin\ProductController::deleteImage/$1');

    // Kategori
    $r->get('categories', 'Admin\CategoryController::index');
    $r->get('categories/create', 'Admin\CategoryController::create');
    $r->post('categories/store', 'Admin\CategoryController::store');
    $r->get('categories/edit/(:num)', 'Admin\CategoryController::edit/$1');
    $r->post('categories/update/(:num)', 'Admin\CategoryController::update/$1');
    $r->post('categories/delete/(:num)', 'Admin\CategoryController::delete/$1');
});

$routes->group('admin', ['filter'=>'auth:admin'], static function ($r) {
    $r->get('dashboard', 'Management::dashboard');
    $r->get('customers', 'Management::customers');
    $r->post('orders/(:num)/verify', 'Orders::verify/$1');
});
