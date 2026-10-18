<?php
// FILE: /tests/bootstrap.php
// Shared test harness. Tests run against a separate database (DB_TEST_DATABASE,
// default "<DB_DATABASE>_test") that is rebuilt from database.sql on every run.

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Run tests from the command line.\n");
}

$testDb = env('DB_TEST_DATABASE', env('DB_DATABASE', 'splashproperty') . '_test');
if (!preg_match('/^[A-Za-z0-9_]+$/', $testDb)) {
    exit("Invalid test database name.\n");
}
$_ENV['DB_DATABASE'] = $testDb;
putenv('DB_DATABASE=' . $testDb);

ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.cache_limiter', '');
session_save_path(sys_get_temp_dir());

function resetTestDatabase()
{
    $config = require BASE_PATH . '/config/database.php';
    $pdo = new PDO('mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';charset=utf8mb4', $config['username'], $config['password'],
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $config['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $config['database'] . '`');
    $sql = file_get_contents(BASE_PATH . '/database.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (preg_split('/;\s*\n/', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
    Tenant::clearCache();
}

$GLOBALS['__passed'] = 0;
$GLOBALS['__failed'] = 0;

function check($condition, $message)
{
    if ($condition) {
        $GLOBALS['__passed']++;
        echo "  PASS  $message\n";
    } else {
        $GLOBALS['__failed']++;
        echo "  FAIL  $message\n";
    }
}

function expectException($callback, $class, $message)
{
    try {
        $callback();
        check(false, $message . ' (no exception)');
    } catch (Exception $e) {
        check($e instanceof $class, $message . ($e instanceof $class ? '' : ' (got ' . get_class($e) . ': ' . $e->getMessage() . ')'));
    }
}

function db()
{
    return Database::getInstance()->getConnection();
}

function scalar($sql, $params = array())
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// Creates a second SaaS tenant with one property, for isolation checks.
function createOtherTenant()
{
    Auth::actAsTenant(null);
    $tenant = new Tenant();
    $ids = $tenant->register('Other Co', 'UTC', 'USD', 'Other Admin', 'other' . mt_rand() . '@example.com', 'secret123', 2, 14);
    Auth::actAsTenant($ids['tenant_id']);
    $property = new Property();
    $pid = $property->create(array('name' => 'Other Tower', 'type' => 'residential', 'address_line1' => '1 Other St', 'city' => 'Elsewhere',
        'country' => 'USA', 'timezone' => 'UTC', 'is_active' => 1));
    return array('tenant_id' => $ids['tenant_id'], 'property_id' => $pid);
}

function finish($name)
{
    $passed = $GLOBALS['__passed'];
    $failed = $GLOBALS['__failed'];
    echo "\n$name: $passed passed, $failed failed\n";
    exit($failed > 0 ? 1 : 0);
}

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
        echo "FATAL: {$error['message']} in {$error['file']}:{$error['line']}\n";
        exit(1);
    }
});
