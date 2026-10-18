<?php
// FILE: /cron/generate_owner_statements.php
// Monthly (1st): generate last month's statement for every owner and notify them.

require __DIR__ . '/cron_bootstrap.php';

forEachTenant('generate_owner_statements', function ($tenantId, $today) {
    $from = DateTimeHelper::addMonths(DateTimeHelper::startOfMonth($today), -1);
    $to = DateTimeHelper::endOfMonth($from);
    $owner = new Owner();
    $statements = new OwnerStatement();
    $count = 0;
    foreach ($owner->all() as $o) {
        $statements->generate($o['id'], $from, $to);
        $count++;
    }
    return "$count statement(s) for $from to $to";
});
