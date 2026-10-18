<?php
// FILE: /cron/cron_bootstrap.php
// Shared setup for scheduled jobs: runs a callback once per active tenant with
// that tenant's context, isolating failures so one tenant cannot stop the rest.

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function cronLog($job, $message)
{
    $line = '[' . gmdate('Y-m-d H:i:s') . " UTC] [$job] $message";
    echo $line . PHP_EOL;
    file_put_contents(STORAGE_PATH . '/logs/cron.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function forEachTenant($job, $callback)
{
    $tenantModel = new Tenant();
    foreach ($tenantModel->activeIds() as $tenantId) {
        Auth::actAsTenant($tenantId);
        $tenant = $tenantModel->find($tenantId);
        $today = DateTimeHelper::today($tenant['timezone']);
        try {
            $summary = $callback($tenantId, $today, $tenant);
            if ($summary) {
                cronLog($job, "tenant $tenantId: $summary");
            }
        } catch (Exception $e) {
            Database::getInstance()->rollback();
            cronLog($job, "tenant $tenantId FAILED: " . $e->getMessage());
        }
    }
    Auth::actAsTenant(null);
}
