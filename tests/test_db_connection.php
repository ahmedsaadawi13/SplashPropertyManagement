<?php
// FILE: /tests/test_db_connection.php
require __DIR__ . '/bootstrap.php';

echo "Database connection and schema\n";
resetTestDatabase();

$pdo = db();
check($pdo instanceof PDO, 'PDO connection established');
check(scalar('SELECT 1') == 1, 'Simple query works');
check(scalar("SELECT @@session.time_zone") === '+00:00', 'Session time zone is UTC');

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$required = array('tenants', 'users', 'plans', 'tenant_subscriptions', 'tenant_usage', 'properties', 'buildings', 'units', 'unit_files',
    'owners', 'owner_properties', 'tenant_renters', 'tenant_contacts', 'leases', 'rent_schedules', 'lease_files', 'invoices', 'invoice_items',
    'payments_lease', 'payment_applications', 'lease_deposits', 'maintenance_requests', 'maintenance_files', 'maintenance_comments', 'vendors',
    'work_orders', 'chart_of_accounts', 'gl_transactions', 'owner_statements', 'notifications', 'tenant_api_keys', 'saas_invoices',
    'saas_payments', 'activity_logs', 'login_attempts', 'api_rate_limits', 'platform_settings');
$missing = array_diff($required, $tables);
check(!$missing, 'All required tables exist' . ($missing ? ' (missing: ' . implode(', ', $missing) . ')' : ''));

$engines = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND engine <> 'InnoDB'")->fetchColumn();
check((int) $engines === 0, 'Every table uses InnoDB');

$noTenant = $pdo->query("SELECT t.table_name FROM information_schema.tables t
    WHERE t.table_schema = DATABASE() AND t.table_name NOT IN ('tenants','plans','login_attempts','platform_settings')
    AND NOT EXISTS (SELECT 1 FROM information_schema.columns c WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name AND c.column_name = 'tenant_id')")
    ->fetchAll(PDO::FETCH_COLUMN);
check(!$noTenant, 'Every business table has tenant_id' . ($noTenant ? ' (' . implode(', ', $noTenant) . ')' : ''));

check((int) scalar('SELECT COUNT(*) FROM users') === 7, 'Seed users present');
check(scalar("SELECT role FROM users WHERE email = 'platform@splash.com'") === 'platform_admin', 'Platform admin seeded');
check(password_verify('password', scalar("SELECT password FROM users WHERE email = 'admin@demo.com'")), 'Demo password hash is valid');
check((int) scalar('SELECT COUNT(*) FROM rent_schedules') === 24, 'Seed rent schedules present');
check(scalar('SELECT SUM(debit_amount) - SUM(credit_amount) FROM gl_transactions') == 0, 'Seed general ledger is balanced');
check((int) scalar("SELECT COUNT(*) FROM tenant_api_keys WHERE api_key = SHA2('demo_api_key_12345', 256)") === 1, 'Demo API key stored as SHA-256 hash');

finish('test_db_connection');
