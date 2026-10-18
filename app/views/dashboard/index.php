<?php
// FILE: /app/views/dashboard/index.php
$occupancy = $stats['units'] > 0 ? round($stats['occupied'] / $stats['units'] * 100) : 0;
?>
<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <?php if ($subscription): ?>
            <p class="muted"><?= View::escape($subscription['plan_name']) ?> plan &middot; <?= View::badge($subscription['status']) ?>
            <?php if ($subscription['status'] === 'trialing'): ?> trial ends <?= View::date($subscription['renewal_date']) ?><?php endif; ?></p>
        <?php endif; ?>
    </div>
    <div class="actions">
        <?php if (Auth::hasRole(array('tenant_admin', 'property_manager'))): ?>
            <a class="btn" href="<?= View::url('/leases/create') ?>">New lease</a>
            <a class="btn btn-secondary" href="<?= View::url('/maintenance/create') ?>">New request</a>
        <?php endif; ?>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="value"><?= (int) $stats['properties'] ?></div><div class="label">Properties</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['units'] ?></div><div class="label">Units (<?= $occupancy ?>% occupied)</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['active_leases'] ?></div><div class="label">Active leases</div></div>
    <div class="stat"><div class="value"><?= View::money($stats['collected_this_month']) ?></div><div class="label">Collected this month</div></div>
    <div class="stat<?= $stats['overdue_count'] ? ' warn' : '' ?>"><div class="value"><?= View::money($stats['overdue_amount']) ?></div><div class="label"><?= (int) $stats['overdue_count'] ?> overdue invoice(s)</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['open_maintenance'] ?></div><div class="label">Open maintenance requests</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['leases_ending_60'] ?></div><div class="label">Leases ending in 60 days</div></div>
</div>

<div class="grid">
    <div class="card">
        <h2>Overdue invoices</h2>
        <?php if (!$overdueInvoices): ?><p class="empty">Nothing overdue.</p><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Invoice</th><th>Tenant</th><th>Due</th><th class="num">Balance</th></tr></thead>
            <tbody>
            <?php foreach ($overdueInvoices as $i): ?>
                <tr>
                    <td><a href="<?= View::url('/invoices/' . (int) $i['id']) ?>"><?= View::escape($i['invoice_number']) ?></a></td>
                    <td><?= View::escape($i['renter_name']) ?></td>
                    <td><?= View::date($i['due_date']) ?></td>
                    <td class="num"><?= View::money($i['total_amount'] - $i['amount_paid'], $i['currency']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
        <p><a href="<?= View::url('/invoices?status=overdue') ?>">All overdue invoices</a></p>
    </div>
    <div class="card">
        <h2>Open maintenance</h2>
        <?php if (!$openRequests): ?><p class="empty">No open requests.</p><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Request</th><th>Property</th><th>Priority</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($openRequests as $m): ?>
                <tr>
                    <td><a href="<?= View::url('/maintenance/' . (int) $m['id']) ?>"><?= View::escape($m['title']) ?></a></td>
                    <td><?= View::escape($m['property_name'] . ($m['unit_number'] ? ' ' . $m['unit_number'] : '')) ?></td>
                    <td><?= View::badge($m['priority']) ?></td>
                    <td><?= View::badge($m['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
        <p><a href="<?= View::url('/maintenance') ?>">All requests</a></p>
    </div>
</div>
