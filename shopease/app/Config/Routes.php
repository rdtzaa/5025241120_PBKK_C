<?php
$routes->get('/', 'Store::home');
$routes->get('about', 'Store::about');
$routes->get('contact', 'Store::contact');
$routes->get('catalog', 'Store::catalog');
$routes->get('product/(:num)', 'Store::product/$1');
$routes->match(['get','post'], 'login', 'Account::login');
$routes->match(['get','post'], 'register', 'Account::register');
$routes->post('logout', 'Account::logout');
$routes->group('', ['filter'=>'role:customer'], static function ($r) {
    $r->get('cart', 'Basket::cart');
    $r->post('cart/(:num)/(add|set|remove)', 'Basket::change/$1/$2');
    $r->match(['get','post'], 'checkout', 'Basket::checkout');
    $r->get('orders', 'Orders::index');
    $r->post('orders/(:num)/proof', 'Orders::upload/$1');
});
$routes->group('', ['filter'=>'role:admin,operator,customer'], static function ($r) {
    $r->get('orders/(:num)', 'Orders::detail/$1');
    $r->get('orders/(:num)/proof', 'Orders::proof/$1');
});
$routes->group('admin', ['filter'=>'role:admin,operator'], static function ($r) {
    $r->get('orders', 'Orders::index');
    $r->post('orders/(:num)/shipment', 'Orders::shipment/$1');
});
$routes->group('admin', ['filter'=>'role:admin'], static function ($r) {
    $r->get('dashboard', 'Management::dashboard');
    $r->get('customers', 'Management::customers');
    $r->get('(products|categories)', 'Management::listing/$1');
    $r->post('(products|categories)/(:num)/(save|delete)', 'Management::edit/$1/$2/$3');
    $r->post('orders/(:num)/verify', 'Orders::verify/$1');
});
