<?php
// FILE: /app/views/settings/billing.php
$s = $subscription;
$bar = function ($used, $max) {
    return (int) $used . ' / ' . (int) $max;
};
?>
<h1>Subscription &amp; billing</h1>
<?php if ($readOnly): ?><div class="alert alert-warning">Your account is read-only until outstanding invoices are paid or the subscription is reactivated.</div><?php endif; ?>
<div class="grid">
    <div class="card">
        <h2>Current plan</h2>
        <?php if ($s): ?>
        <dl class="details">
            <dt>Plan</dt><dd><?= View::escape($s['plan_name']) ?> &middot; <?= View::money($s['price'], 'USD') ?>/<?= $s['billing_cycle'] === 'yearly' ? 'year' : 'month' ?></dd>
            <dt>Status</dt><dd><?= View::badge($s['status']) ?></dd>
            <dt><?= $s['status'] === 'trialing' ? 'Trial ends' : 'Renews' ?></dt><dd><?= View::date($s['renewal_date']) ?></dd>
        </dl>
        <?php else: ?><p class="empty">No subscription.</p><?php endif; ?>
        <p class="muted small">To change plans, contact support. Plan changes are applied by the platform team.</p>
    </div>
    <div class="card">
        <h2>Usage</h2>
        <?php if ($s): ?>
        <dl class="details">
            <dt>Properties</dt><dd><?= $bar($usage['properties_count'], $s['max_properties']) ?></dd>
            <dt>Units</dt><dd><?= $bar($usage['units_count'], $s['max_units']) ?></dd>
            <dt>Maintenance this month</dt><dd><?= $bar($usage['maintenance_requests_this_month'], $s['max_maintenance_requests_per_month']) ?></dd>
            <dt>Storage</dt><dd><?= View::escape(FileUploadHelper::formatBytes($usage['storage_bytes_used'])) ?> / <?= View::escape(FileUploadHelper::formatBytes($s['max_storage_bytes'])) ?></dd>
            <dt>Active leases</dt><dd><?= (int) $usage['active_leases_count'] ?></dd>
            <dt>API calls this month</dt><dd><?= (int) $usage['api_calls_this_month'] ?></dd>
        </dl>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <h2>Invoices</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Description</th><th>Due</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $inv): ?>
            <tr>
                <td><?= (int) $inv['id'] ?></td>
                <td><?= View::escape($inv['description']) ?></td>
                <td><?= View::date($inv['due_date']) ?></td>
                <td class="num"><?= View::money($inv['amount'], $inv['currency']) ?></td>
                <td><?= View::badge($inv['status']) ?></td>
                <td>
                    <?php if ($inv['status'] !== 'paid'): ?>
                    <form method="post" action="<?= View::url('/settings/billing/' . (int) $inv['id'] . '/pay') ?>" class="inline">
                        <?= CSRF::field() ?>
                        <input type="text" name="card_number" placeholder="Card number (test: 4242 4242 4242 4242)" required maxlength="30" autocomplete="cc-number">
                        <button type="submit" class="btn btn-sm">Pay</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$invoices): ?><tr><td colspan="6" class="empty">No invoices.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <p class="muted small">Payments are simulated. Card numbers ending in 0002 are declined.</p>
</div>
<div class="card">
    <h2>Payment history</h2>
    <?php if (!$payments): ?><p class="empty">No payments.</p><?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Invoice</th><th>Reference</th><th class="num">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr><td><?= View::datetime($p['paid_at']) ?></td><td>#<?= (int) $p['invoice_id'] ?></td><td><?= View::escape($p['transaction_reference']) ?></td><td class="num"><?= View::money($p['amount'], $p['currency']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<div class="card">
    <h2>Available plans</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Plan</th><th class="num">Price</th><th class="num">Properties</th><th class="num">Units</th><th class="num">Users</th><th>Features</th></tr></thead>
        <tbody>
        <?php foreach ($plans as $p): $features = array_keys(array_filter(Plan::features($p))); ?>
            <tr>
                <td><?= View::escape($p['name']) ?></td>
                <td class="num"><?= View::money($p['price'], 'USD') ?>/<?= $p['billing_cycle'] === 'yearly' ? 'yr' : 'mo' ?></td>
                <td class="num"><?= (int) $p['max_properties'] ?></td><td class="num"><?= (int) $p['max_units'] ?></td><td class="num"><?= (int) $p['max_users'] ?></td>
                <td class="small"><?= View::escape(implode(', ', array_map(array('View', 'label'), $features))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
