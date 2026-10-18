<?php
// FILE: /tests/test_api_basic.php
// Starts PHP's built-in server against the test database and exercises the REST API over HTTP.
// Optional: php tests/test_api_basic.php http://your-host  (uses an existing server instead).
require __DIR__ . '/bootstrap.php';

echo "REST API\n";
resetTestDatabase();

$base = isset($argv[1]) ? rtrim($argv[1], '/') : null;
$server = null;
if (!$base) {
    $port = mt_rand(18000, 18999);
    $router = sys_get_temp_dir() . '/splash_api_router_' . $port . '.php';
    file_put_contents($router, "<?php\nrequire " . var_export(BASE_PATH . '/public/index.php', true) . ";\n");
    $env = array_merge($_ENV, array('DB_DATABASE' => $_ENV['DB_DATABASE'], 'API_RATE_LIMIT_PER_MINUTE' => '20', 'BASE_URL' => "http://127.0.0.1:$port", 'APP_DEBUG' => 'false'));
    $cmd = 'exec ' . escapeshellarg(PHP_BINARY) . ' -S ' . escapeshellarg("127.0.0.1:$port") . ' ' . escapeshellarg($router);
    $server = proc_open($cmd, array(1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes, BASE_PATH . '/public', $env);
    $base = "http://127.0.0.1:$port";
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
        usleep(100000);
    }
    register_shutdown_function(function () use ($server, $router) {
        proc_terminate($server);
        @unlink($router);
    });
}

function api($method, $path, $key = 'demo_api_key_12345', $body = null)
{
    global $base;
    $headers = array('Accept: application/json');
    if ($key !== null) {
        $headers[] = 'X-API-KEY: ' . $key;
    }
    $opts = array('http' => array('method' => $method, 'ignore_errors' => true, 'header' => $headers));
    if ($body !== null) {
        $opts['http']['header'][] = 'Content-Type: application/json';
        $opts['http']['content'] = is_string($body) ? $body : json_encode($body);
    }
    $raw = file_get_contents($base . $path, false, stream_context_create($opts));
    preg_match('#HTTP/\S+ (\d+)#', $http_response_header[0], $m);
    $setCookie = (bool) preg_grep('/^Set-Cookie:/i', $http_response_header);
    return array('code' => (int) $m[1], 'body' => json_decode($raw, true), 'cookie' => $setCookie);
}

$r = api('GET', '/api/properties', null);
check($r['code'] === 401 && $r['body']['status'] === 'error' && $r['body']['code'] === 401, 'Missing API key returns 401 in the error format');
check(api('GET', '/api/properties', 'wrong-key-123456')['code'] === 401, 'Invalid API key returns 401');

$r = api('GET', '/api/properties');
check($r['code'] === 200 && count($r['body']['data']) === 2, 'GET /api/properties lists the tenant properties');
check(!$r['cookie'], 'API responses never set a session cookie');

$r = api('GET', '/api/properties/1/units');
check($r['code'] === 200 && count($r['body']['data']) === 3, 'GET /api/properties/{id}/units lists units');
check(api('GET', '/api/properties/999/units')['code'] === 404, 'Unknown property returns 404');

$lease = array('property_id' => 1, 'unit_id' => 2, 'tenant' => array('name' => 'John Doe', 'email' => 'john@example.com', 'phone' => '+123456'),
    'lease' => array('start_date' => gmdate('Y-m-01'), 'end_date' => gmdate('Y-m-d', strtotime(gmdate('Y-m-01') . ' +1 year -1 day')),
        'rent_amount' => 1000, 'currency' => 'USD', 'billing_day_of_month' => 1));
check(api('POST', '/api/leases/create', 'demo_api_key_12345', '{bad json')['code'] === 400, 'Malformed JSON returns 400');
$bad = $lease;
$bad['tenant']['email'] = 'not-an-email';
$r = api('POST', '/api/leases/create', 'demo_api_key_12345', $bad);
check($r['code'] === 422 && stripos($r['body']['message'], 'email') !== false, 'Validation errors return 422 with a message');
$bad = $lease;
$bad['unit_id'] = 4;
check(api('POST', '/api/leases/create', 'demo_api_key_12345', $bad)['code'] === 404, 'Unit from another property is rejected');

$r = api('POST', '/api/leases/create', 'demo_api_key_12345', $lease);
check($r['code'] === 201 && $r['body']['data']['status'] === 'draft' && $r['body']['data']['lease_id'] > 0, 'POST /api/leases/create creates a draft lease and tenant');
$leaseId = $r['body']['data']['lease_id'];
check(scalar('SELECT tenant_id FROM leases WHERE id = ?', array($leaseId)) == 1, 'Lease is owned by the API key tenant');

$lease['activate'] = true;
$lease['unit_id'] = 5;
$lease['property_id'] = 2;
$r = api('POST', '/api/leases/create', 'demo_api_key_12345', $lease);
check($r['code'] === 201 && $r['body']['data']['status'] === 'active', 'Lease can be created and activated in one call');
check(api('POST', '/api/leases/create', 'demo_api_key_12345', $lease)['code'] === 409, 'Unit with an active lease returns 409');

$r = api('GET', '/api/leases/1/balance');
check($r['code'] === 200 && $r['body']['data']['balance'] === '2500.00', 'GET /api/leases/{id}/balance returns the open balance');

$r = api('POST', '/api/maintenance/create', 'demo_api_key_12345', array('property_id' => 1, 'unit_id' => 1, 'title' => 'Broken window',
    'description' => 'Cracked pane in bedroom', 'category' => 'general', 'priority' => 'high'));
check($r['code'] === 201 && $r['body']['data']['request_id'] > 0, 'POST /api/maintenance/create creates a request');
check(scalar('SELECT tenant_renter_id FROM maintenance_requests WHERE id = ?', array($r['body']['data']['request_id'])) == 1, 'Request is linked to the unit current tenant');

// Second tenant must not see tenant 1 data with its own key.
Auth::actAsTenant(1);
$other = createOtherTenant();
$keys = new TenantApiKey();
list(, $otherKey) = $keys->generate('test');
check(count(api('GET', '/api/properties', $otherKey)['body']['data']) === 1, 'Another tenant key only sees its own properties');
check(api('GET', '/api/leases/1/balance', $otherKey)['code'] === 404, "Another tenant cannot read this tenant's lease");
check(api('GET', '/api/properties/1/units', $otherKey)['code'] === 404, "Another tenant cannot list this tenant's units");

db()->exec("UPDATE plans SET features_json = '{\"api_access\":false}' WHERE id = 1");
db()->exec("UPDATE tenant_subscriptions SET plan_id = 1 WHERE tenant_id = " . (int) $other['tenant_id']);
check(api('GET', '/api/properties', $otherKey)['code'] === 403, 'Plans without api_access are refused');

$calls = (int) scalar('SELECT api_calls_this_month FROM tenant_usage WHERE tenant_id = 1');
check($calls >= 10, 'API calls are counted in tenant_usage');

$codes = array();
for ($i = 0; $i < 45; $i++) {
    $codes[] = api('GET', '/api/properties')['code'];
}
check(in_array(429, $codes, true), 'Per-tenant rate limit returns 429');

finish('test_api_basic');
