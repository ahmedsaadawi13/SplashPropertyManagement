<?php
// FILE: /app/views/dashboard/index.php
?>
<h1>Dashboard</h1>

<div class="stats-grid">
    <div class="stat-card">
        <h3><?= $totalProperties ?></h3>
        <p>Total Properties</p>
    </div>
    <div class="stat-card">
        <h3><?= $totalUnits ?></h3>
        <p>Total Units</p>
    </div>
    <div class="stat-card">
        <h3><?= $activeLeases ?></h3>
        <p>Active Leases</p>
    </div>
    <div class="stat-card">
        <h3><?= MoneyHelper::format($monthlyIncome ?? 0) ?></h3>
        <p>Monthly Income</p>
    </div>
</div>

<div class="dashboard-alerts">
    <?php if ($overdueInvoices > 0): ?>
        <div class="alert alert-warning">
            <?= $overdueInvoices ?> overdue invoices totaling <?= MoneyHelper::format($overdueAmount ?? 0) ?>
        </div>
    <?php endif; ?>

    <?php if ($openMaintenanceRequests > 0): ?>
        <div class="alert alert-info">
            <?= $openMaintenanceRequests ?> open maintenance requests
        </div>
    <?php endif; ?>
</div>

<div class="dashboard-sections">
    <div class="section">
        <h2>Recent Invoices</h2>
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Due Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentInvoices as $invoice): ?>
                    <tr>
                        <td><?= View::escape($invoice['invoice_number']) ?></td>
                        <td><?= DateTimeHelper::formatDateForDisplay($invoice['due_date']) ?></td>
                        <td><?= MoneyHelper::format($invoice['total_amount'], $invoice['currency']) ?></td>
                        <td><?= View::escape($invoice['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
