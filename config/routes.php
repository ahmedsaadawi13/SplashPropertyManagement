<?php
// FILE: /config/routes.php

$router = new Router();

// Public routes
$router->get('/', function() {
    if (Auth::check()) {
        Response::redirect('/dashboard');
    } else {
        Response::redirect('/login');
    }
});

// Auth routes
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');

// Dashboard
$router->get('/dashboard', 'DashboardController@index');

// Properties
$router->get('/properties', 'PropertyController@index');
$router->get('/properties/create', 'PropertyController@create');
$router->post('/properties', 'PropertyController@store');
$router->get('/properties/{id}', 'PropertyController@show');
$router->get('/properties/{id}/edit', 'PropertyController@edit');
$router->post('/properties/{id}/update', 'PropertyController@update');
$router->post('/properties/{id}/delete', 'PropertyController@delete');

// Leases
$router->get('/leases', 'LeaseController@index');
$router->get('/leases/create', 'LeaseController@create');
$router->post('/leases', 'LeaseController@store');
$router->get('/leases/{id}', 'LeaseController@show');
$router->post('/leases/{id}/activate', 'LeaseController@activate');

// Tenant Portal
$router->get('/portal/tenant/dashboard', 'TenantPortalController@dashboard');
$router->get('/portal/tenant/leases', 'TenantPortalController@leases');
$router->get('/portal/tenant/payments', 'TenantPortalController@payments');
$router->post('/portal/tenant/payments/make', 'TenantPortalController@makePayment');
$router->get('/portal/tenant/maintenance', 'TenantPortalController@maintenance');
$router->post('/portal/tenant/maintenance', 'TenantPortalController@createMaintenanceRequest');

// API Routes
$router->get('/api/properties', 'ApiController@getProperties');
$router->get('/api/properties/{id}', 'ApiController@getProperty');
$router->get('/api/properties/{id}/units', 'ApiController@getPropertyUnits');
$router->post('/api/leases/create', 'ApiController@createLease');
$router->get('/api/leases/{id}/balance', 'ApiController@getLeaseBalance');
$router->post('/api/maintenance/create', 'ApiController@createMaintenanceRequest');

return $router;
