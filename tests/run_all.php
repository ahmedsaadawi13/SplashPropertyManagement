<?php
// FILE: /tests/run_all.php
// Runs every test script in its own process and reports a summary.

$tests = array('test_db_connection', 'test_create_property_and_unit', 'test_lease_and_rent_schedule', 'test_invoice_payment_flow',
    'test_maintenance_flow', 'test_tenant_portal_login', 'test_api_basic');
$failed = array();
foreach ($tests as $test) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $test . '.php'), $code);
    echo "\n";
    if ($code !== 0) {
        $failed[] = $test;
    }
}
echo $failed ? 'FAILED: ' . implode(', ', $failed) . "\n" : "All test files passed.\n";
exit($failed ? 1 : 0);
