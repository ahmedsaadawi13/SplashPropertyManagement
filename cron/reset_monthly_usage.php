<?php
// FILE: /cron/reset_monthly_usage.php
// Monthly (1st): reset per-month usage counters and purge old throttling data.

require __DIR__ . '/cron_bootstrap.php';

$db = Database::getInstance()->getConnection();
$reset = $db->exec('UPDATE tenant_usage SET api_calls_this_month = 0, maintenance_requests_this_month = 0, updated_at = UTC_TIMESTAMP()');
$attempts = $db->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)');
$windows = $db->exec('DELETE FROM api_rate_limits WHERE window_start < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)');

$tenant = new Tenant();
foreach ($tenant->activeIds() as $id) {
    $tenant->refreshUsage($id);
}
cronLog('reset_monthly_usage', "$reset tenant counter(s) reset, $attempts old login attempt(s) and $windows rate-limit window(s) purged");
