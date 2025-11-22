<?php
// FILE: /app/views/portal/tenant/dashboard.php
?>
<h1>Tenant Portal</h1>

<div class="portal-section">
    <h2>My Leases</h2>
    <?php if (empty($leases)): ?>
        <p>No active leases found.</p>
    <?php else: ?>
        <?php foreach ($leases as $lease): ?>
            <div class="lease-card">
                <h3><?= View::escape($lease['property_name']) ?> - Unit <?= View::escape($lease['unit_number']) ?></h3>
                <p>Lease Period: <?= DateTimeHelper::formatDateForDisplay($lease['start_date']) ?> - <?= DateTimeHelper::formatDateForDisplay($lease['end_date']) ?></p>
                <p>Monthly Rent: <?= MoneyHelper::format($lease['rent_amount'], $lease['rent_currency']) ?></p>
                <p>Status: <?= View::escape(ucfirst($lease['status'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="portal-section">
    <h2>Upcoming Payments</h2>
    <?php if (empty($upcomingInvoices)): ?>
        <p>No upcoming payments.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Due Date</th>
                    <th>Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($upcomingInvoices as $invoice): ?>
                    <tr>
                        <td><?= View::escape($invoice['invoice_number']) ?></td>
                        <td><?= DateTimeHelper::formatDateForDisplay($invoice['due_date']) ?></td>
                        <td><?= MoneyHelper::format($invoice['total_amount'], $invoice['currency']) ?></td>
                        <td><a href="<?= View::url('/portal/tenant/payments') ?>" class="btn btn-sm">Pay Now</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="portal-section">
    <h2>Recent Maintenance Requests</h2>
    <?php if (empty($recentMaintenance)): ?>
        <p>No maintenance requests.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($recentMaintenance as $request): ?>
                <li>
                    <?= View::escape($request['title']) ?> -
                    <span class="status"><?= View::escape($request['status']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a href="<?= View::url('/portal/tenant/maintenance') ?>" class="btn">View All / Submit New</a>
</div>
