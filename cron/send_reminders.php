<?php
// FILE: /cron/send_reminders.php
// Daily: expire ended leases, send lease start/end reminders and late notices.
// Late notices go out 1, 7, 14 and 30 days after the due date (not every day).

require __DIR__ . '/cron_bootstrap.php';

forEachTenant('send_reminders', function ($tenantId, $today) {
    $lease = new Lease();
    $invoice = new Invoice();

    $expired = $lease->expireEnded($today);

    $starting = $lease->startingOn(DateTimeHelper::addDays($today, 7));
    foreach ($starting as $id) {
        NotificationHelper::leaseStartingSoon($tenantId, $id);
    }

    $ending = 0;
    foreach (array(60, 30, 7) as $days) {
        $date = DateTimeHelper::addDays($today, $days);
        foreach ($lease->endingBetween($date, $date) as $id) {
            NotificationHelper::leaseEndingSoon($tenantId, $id);
            $ending++;
        }
    }

    $late = 0;
    $db = Database::getInstance()->getConnection();
    foreach (array(1, 7, 14, 30) as $days) {
        $stmt = $db->prepare("SELECT id FROM invoices WHERE tenant_id = :t AND status IN ('issued','partially_paid') AND due_date = :d");
        $stmt->execute(array(':t' => $tenantId, ':d' => DateTimeHelper::addDays($today, -$days)));
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            NotificationHelper::rentOverdue($tenantId, $id);
            $late++;
        }
    }
    return "$expired lease(s) expired, " . count($starting) . " start reminder(s), $ending end reminder(s), $late late notice(s)";
});
