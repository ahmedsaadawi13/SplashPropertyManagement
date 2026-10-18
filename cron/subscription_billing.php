<?php
// FILE: /cron/subscription_billing.php
// Daily: invoice SaaS subscriptions on their renewal date, move tenants with
// invoices unpaid 7+ days past due to past_due (read-only), end expired trials.

require __DIR__ . '/cron_bootstrap.php';

$db = Database::getInstance()->getConnection();
$today = gmdate('Y-m-d');

$due = $db->prepare("SELECT s.*, p.price, p.billing_cycle, p.name AS plan_name FROM tenant_subscriptions s JOIN plans p ON p.id = s.plan_id
                     JOIN tenants t ON t.id = s.tenant_id
                     WHERE s.status = 'active' AND s.renewal_date <= :d AND t.is_active = 1
                       AND s.id IN (SELECT MAX(id) FROM tenant_subscriptions GROUP BY tenant_id)");
$due->execute(array(':d' => $today));
foreach ($due->fetchAll() as $s) {
    $months = $s['billing_cycle'] === 'yearly' ? 12 : 1;
    $next = DateTimeHelper::addMonths($s['renewal_date'], $months);
    Database::getInstance()->transaction(function () use ($db, $s, $next) {
        $db->prepare('INSERT INTO saas_invoices (tenant_id, subscription_id, amount, currency, due_date, status, description, created_at, updated_at)
                      VALUES (:t, :s, :a, \'USD\', DATE_ADD(:d, INTERVAL 7 DAY), \'unpaid\', :desc, UTC_TIMESTAMP(), UTC_TIMESTAMP())')
            ->execute(array(':t' => $s['tenant_id'], ':s' => $s['id'], ':a' => $s['price'], ':d' => $s['renewal_date'],
                ':desc' => $s['plan_name'] . ' plan ' . $s['renewal_date'] . ' - ' . DateTimeHelper::addDays($next, -1)));
        $db->prepare('UPDATE tenant_subscriptions SET renewal_date = :n, updated_at = UTC_TIMESTAMP() WHERE id = :id')
            ->execute(array(':n' => $next, ':id' => $s['id']));
    });
    cronLog('subscription_billing', "tenant {$s['tenant_id']}: invoiced {$s['price']} USD, next renewal $next");
}

$db->exec("UPDATE saas_invoices SET status = 'overdue', updated_at = UTC_TIMESTAMP() WHERE status = 'unpaid' AND due_date < UTC_DATE()");

$pastDue = $db->exec("UPDATE tenant_subscriptions s SET s.status = 'past_due', s.updated_at = UTC_TIMESTAMP()
                      WHERE s.status = 'active' AND EXISTS (SELECT 1 FROM saas_invoices i WHERE i.tenant_id = s.tenant_id
                        AND i.status = 'overdue' AND i.due_date < DATE_SUB(UTC_DATE(), INTERVAL 7 DAY))");
cronLog('subscription_billing', "$pastDue subscription(s) moved to past_due");

$trials = $db->exec("UPDATE tenant_subscriptions SET status = 'past_due', updated_at = UTC_TIMESTAMP() WHERE status = 'trialing' AND renewal_date < UTC_DATE()");
cronLog('subscription_billing', "$trials expired trial(s) moved to past_due");
