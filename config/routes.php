<?php
// FILE: /config/routes.php
// Route params like {id} only match digits. Every POST route checks CSRF in its controller.

$router = new Router();

$router->get('/', function () {
    if (!Auth::check()) {
        Response::redirect('/login');
    }
    $map = array('platform_admin' => '/platform', 'tenant_user' => '/portal/tenant/dashboard', 'owner_user' => '/portal/owner/dashboard');
    $role = Auth::role();
    Response::redirect(isset($map[$role]) ? $map[$role] : '/dashboard');
});

// Authentication
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/portal/tenant/login', 'AuthController@showLogin');
$router->get('/portal/owner/login', 'AuthController@showLogin');
$router->post('/logout', 'AuthController@logout');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->get('/account/password', 'AuthController@showPassword');
$router->post('/account/password', 'AuthController@changePassword');

// Staff area
$router->get('/dashboard', 'DashboardController@index');

$router->get('/properties', 'PropertyController@index');
$router->get('/properties/create', 'PropertyController@create');
$router->post('/properties', 'PropertyController@store');
$router->get('/properties/{id}', 'PropertyController@show');
$router->get('/properties/{id}/edit', 'PropertyController@edit');
$router->post('/properties/{id}', 'PropertyController@update');
$router->post('/properties/{id}/delete', 'PropertyController@delete');
$router->post('/properties/{id}/buildings', 'PropertyController@storeBuilding');
$router->post('/properties/{id}/buildings/{building_id}/delete', 'PropertyController@deleteBuilding');

$router->get('/properties/{id}/units/create', 'UnitController@create');
$router->post('/properties/{id}/units', 'UnitController@store');
$router->get('/units/{id}', 'UnitController@show');
$router->get('/units/{id}/edit', 'UnitController@edit');
$router->post('/units/{id}', 'UnitController@update');
$router->post('/units/{id}/delete', 'UnitController@delete');
$router->post('/units/{id}/files', 'UnitController@uploadFile');
$router->get('/units/{id}/files/{file_id}', 'UnitController@downloadFile');
$router->post('/units/{id}/files/{file_id}/delete', 'UnitController@deleteFile');

$router->get('/renters', 'RenterController@index');
$router->get('/renters/create', 'RenterController@create');
$router->post('/renters', 'RenterController@store');
$router->get('/renters/{id}', 'RenterController@show');
$router->get('/renters/{id}/edit', 'RenterController@edit');
$router->post('/renters/{id}', 'RenterController@update');
$router->post('/renters/{id}/delete', 'RenterController@delete');
$router->post('/renters/{id}/contacts', 'RenterController@storeContact');
$router->post('/renters/{id}/contacts/{contact_id}/delete', 'RenterController@deleteContact');
$router->post('/renters/{id}/portal', 'RenterController@createPortalAccess');

$router->get('/owners', 'OwnerController@index');
$router->get('/owners/create', 'OwnerController@create');
$router->post('/owners', 'OwnerController@store');
$router->get('/owners/{id}', 'OwnerController@show');
$router->get('/owners/{id}/edit', 'OwnerController@edit');
$router->post('/owners/{id}', 'OwnerController@update');
$router->post('/owners/{id}/delete', 'OwnerController@delete');
$router->post('/owners/{id}/properties', 'OwnerController@linkProperty');
$router->post('/owners/{id}/properties/{link_id}/delete', 'OwnerController@unlinkProperty');
$router->post('/owners/{id}/portal', 'OwnerController@createPortalAccess');

$router->get('/leases', 'LeaseController@index');
$router->get('/leases/create', 'LeaseController@create');
$router->post('/leases', 'LeaseController@store');
$router->get('/leases/{id}', 'LeaseController@show');
$router->get('/leases/{id}/edit', 'LeaseController@edit');
$router->post('/leases/{id}', 'LeaseController@update');
$router->post('/leases/{id}/delete', 'LeaseController@delete');
$router->post('/leases/{id}/activate', 'LeaseController@activate');
$router->post('/leases/{id}/terminate', 'LeaseController@terminate');
$router->post('/leases/{id}/files', 'LeaseController@uploadFile');
$router->get('/leases/{id}/files/{file_id}', 'LeaseController@downloadFile');
$router->post('/leases/{id}/files/{file_id}/delete', 'LeaseController@deleteFile');
$router->post('/leases/{id}/deposits/{deposit_id}/refund', 'LeaseController@refundDeposit');

$router->get('/invoices', 'InvoiceController@index');
$router->get('/invoices/create', 'InvoiceController@create');
$router->post('/invoices', 'InvoiceController@store');
$router->post('/invoices/generate', 'InvoiceController@generate');
$router->get('/invoices/{id}', 'InvoiceController@show');
$router->post('/invoices/{id}/issue', 'InvoiceController@issue');
$router->post('/invoices/{id}/cancel', 'InvoiceController@cancel');
$router->post('/invoices/{id}/payments', 'InvoiceController@recordPayment');

$router->get('/payments', 'PaymentController@index');
$router->get('/payments/{id}', 'PaymentController@show');

$router->get('/maintenance', 'MaintenanceController@index');
$router->get('/maintenance/create', 'MaintenanceController@create');
$router->post('/maintenance', 'MaintenanceController@store');
$router->get('/maintenance/{id}', 'MaintenanceController@show');
$router->post('/maintenance/{id}/status', 'MaintenanceController@updateStatus');
$router->post('/maintenance/{id}/comments', 'MaintenanceController@addComment');
$router->post('/maintenance/{id}/files', 'MaintenanceController@uploadFile');
$router->get('/maintenance/{id}/files/{file_id}', 'MaintenanceController@downloadFile');
$router->post('/maintenance/{id}/work-orders', 'MaintenanceController@storeWorkOrder');
$router->post('/work-orders/{id}', 'MaintenanceController@updateWorkOrder');

$router->get('/vendors', 'VendorController@index');
$router->get('/vendors/create', 'VendorController@create');
$router->post('/vendors', 'VendorController@store');
$router->get('/vendors/{id}/edit', 'VendorController@edit');
$router->post('/vendors/{id}', 'VendorController@update');
$router->post('/vendors/{id}/delete', 'VendorController@delete');

$router->get('/reports', 'ReportController@index');
$router->get('/reports/rent-roll', 'ReportController@rentRoll');
$router->get('/reports/aged-receivables', 'ReportController@agedReceivables');
$router->get('/reports/income-expense', 'ReportController@incomeExpense');
$router->get('/reports/occupancy', 'ReportController@occupancy');
$router->get('/reports/owner-statements', 'ReportController@ownerStatements');
$router->post('/reports/owner-statements', 'ReportController@generateOwnerStatement');
$router->get('/reports/owner-statements/{id}', 'ReportController@viewOwnerStatement');

$router->get('/users', 'UserController@index');
$router->get('/users/create', 'UserController@create');
$router->post('/users', 'UserController@store');
$router->get('/users/{id}/edit', 'UserController@edit');
$router->post('/users/{id}', 'UserController@update');

$router->get('/settings', 'SettingsController@index');
$router->post('/settings', 'SettingsController@update');
$router->get('/settings/api-keys', 'SettingsController@apiKeys');
$router->post('/settings/api-keys', 'SettingsController@createApiKey');
$router->post('/settings/api-keys/{id}/revoke', 'SettingsController@revokeApiKey');
$router->get('/settings/billing', 'SettingsController@billing');
$router->post('/settings/billing/{id}/pay', 'SettingsController@payInvoice');
$router->get('/settings/activity', 'SettingsController@activity');

$router->get('/notifications', 'NotificationController@index');
$router->post('/notifications/read-all', 'NotificationController@readAll');
$router->post('/notifications/{id}/read', 'NotificationController@read');

// Tenant (renter) portal
$router->get('/portal/tenant/dashboard', 'TenantPortalController@dashboard');
$router->get('/portal/tenant/leases', 'TenantPortalController@leases');
$router->get('/portal/tenant/leases/{id}/files/{file_id}', 'TenantPortalController@downloadLeaseFile');
$router->get('/portal/tenant/payments', 'TenantPortalController@payments');
$router->post('/portal/tenant/payments', 'TenantPortalController@pay');
$router->get('/portal/tenant/payments/{id}/receipt', 'TenantPortalController@receipt');
$router->get('/portal/tenant/maintenance', 'TenantPortalController@maintenance');
$router->post('/portal/tenant/maintenance', 'TenantPortalController@createMaintenance');
$router->get('/portal/tenant/maintenance/{id}', 'TenantPortalController@showMaintenance');
$router->post('/portal/tenant/maintenance/{id}/comments', 'TenantPortalController@commentMaintenance');

// Owner portal
$router->get('/portal/owner/dashboard', 'OwnerPortalController@dashboard');
$router->get('/portal/owner/statements', 'OwnerPortalController@statements');
$router->get('/portal/owner/statements/{id}', 'OwnerPortalController@viewStatement');

// Platform administration
$router->get('/platform', 'PlatformController@index');
$router->get('/platform/tenants/{id}', 'PlatformController@showTenant');
$router->post('/platform/tenants/{id}', 'PlatformController@updateTenant');
$router->get('/platform/plans', 'PlatformController@plans');
$router->post('/platform/plans', 'PlatformController@savePlan');
$router->get('/platform/settings', 'PlatformController@settings');
$router->post('/platform/settings', 'PlatformController@saveSettings');

// REST API (X-API-KEY)
$router->get('/api/properties', 'ApiController@properties');
$router->get('/api/properties/{id}', 'ApiController@property');
$router->get('/api/properties/{id}/units', 'ApiController@propertyUnits');
$router->post('/api/leases/create', 'ApiController@createLease');
$router->get('/api/leases/{id}/balance', 'ApiController@leaseBalance');
$router->post('/api/maintenance/create', 'ApiController@createMaintenance');

return $router;
