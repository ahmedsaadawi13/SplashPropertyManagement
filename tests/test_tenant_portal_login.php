<?php
// FILE: /tests/test_tenant_portal_login.php
require __DIR__ . '/bootstrap.php';

echo "Authentication, throttling and tenant portal scoping\n";
resetTestDatabase();
$ip = '203.0.113.' . mt_rand(1, 250);

$result = Auth::attempt('tenant@demo.com', 'password', $ip);
check($result['success'] === true, 'Tenant portal user logs in with correct password');
check(Auth::role() === 'tenant_user' && Auth::tenantId() === 1, 'Session holds role and tenant');
check(scalar("SELECT COUNT(*) FROM activity_logs WHERE action = 'login' AND user_id = 6") >= 1, 'Login written to the activity log');

$renter = new Renter();
$profile = $renter->findByPortalUser(Auth::id());
check($profile && $profile['primary_contact_name'] === 'Jane Smith', 'Portal user is linked to exactly one renter profile');
$lease = new Lease();
$leases = $lease->forRenter($profile['id']);
check(count($leases) === 1 && $leases[0]['lease_number'] === 'LSE-000001', 'Portal sees only its own lease');
$invoice = new Invoice();
$open = $invoice->openForRenter($profile['id']);
check(count($open) === 2, 'Portal sees only its own open invoices');
$ledger = $invoice->ledgerForRenter($profile['id']);
check(count($ledger) === 7, 'Ledger lists own invoices and payments');
$foreign = array_filter($ledger, function ($r) { return strpos($r['reference'], 'INV-000002') !== false; });
check(!$foreign, "Another renter's invoices are not in the ledger");
Auth::logout();
check(!Auth::check(), 'Logout ends the session');

check(Auth::attempt('TENANT@demo.com ', 'password', $ip)['success'] === true, 'Email match is case-insensitive and trimmed');
Auth::logout();

check(Auth::attempt('tenant@demo.com', 'wrong', $ip)['success'] === false, 'Wrong password rejected');
check(Auth::attempt('nobody@demo.com', 'password', $ip)['success'] === false, 'Unknown email rejected');
$generic = Auth::attempt('nobody@demo.com', 'password', $ip)['message'] === Auth::attempt('tenant@demo.com', 'nope', $ip)['message'];
check($generic, 'Same error message for unknown email and wrong password');

$victim = 'manager@demo.com';
for ($i = 0; $i < 5; $i++) {
    Auth::attempt($victim, 'bad-' . $i, '198.51.100.' . $i);
}
$locked = Auth::attempt($victim, 'password', '198.51.100.99');
check($locked['success'] === false && strpos($locked['message'], 'Too many') === 0, 'Account locked after 5 failures, even with the right password and a new IP');
db()->exec("UPDATE login_attempts SET attempted_at = DATE_SUB(attempted_at, INTERVAL 20 MINUTE) WHERE email = 'manager@demo.com'");
check(Auth::attempt($victim, 'password', '198.51.100.99')['success'] === true, 'Lockout expires after the cooldown window');
Auth::logout();

db()->exec("UPDATE users SET is_active = 0 WHERE email = 'accountant@demo.com'");
check(Auth::attempt('accountant@demo.com', 'password', $ip)['success'] === false, 'Deactivated user cannot log in');

check(Auth::attempt('admin@demo.com', 'password', '192.0.2.10')['success'] === true, 'Tenant admin logs in');
db()->exec('UPDATE tenants SET is_active = 0 WHERE id = 1');
Auth::actAsTenant(null);
$reflect = new ReflectionProperty('Auth', 'currentUser');
$reflect->setAccessible(true);
$reflect->setValue(null, false);
check(Auth::user() === null, 'Existing session is dropped when the tenant is suspended');
check(Auth::attempt('admin@demo.com', 'password', '192.0.2.10')['success'] === false, 'Users of a suspended tenant cannot log in');
db()->exec('UPDATE tenants SET is_active = 1 WHERE id = 1');

check(Auth::attempt('platform@splash.com', 'password', '192.0.2.11')['success'] === true && Auth::tenantId() === null, 'Platform admin has no tenant context');
Auth::logout();

finish('test_tenant_portal_login');
