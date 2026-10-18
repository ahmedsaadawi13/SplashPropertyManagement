<?php
// FILE: /app/views/platform/index.php
?>
<h1>Tenants</h1>
<div class="stats">
    <div class="stat"><div class="value"><?= (int) $stats['active_tenants'] ?> / <?= (int) $stats['tenants'] ?></div><div class="label">Active tenants</div></div>
    <div class="stat"><div class="value"><?= View::money($stats['mrr'], 'USD') ?></div><div class="label">Monthly recurring revenue</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['units'] ?></div><div class="label">Units managed</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['api_calls'] ?></div><div class="label">API calls this month</div></div>
    <div class="stat"><div class="value"><?= (int) $stats['open_invoices'] ?></div><div class="label">Unpaid SaaS invoices</div></div>
</div>
<div class="card table-wrap">
<table>
    <thead><tr><th>Company</th><th>Plan</th><th>Subscription</th><th>Renewal</th><th class="num">Properties</th><th class="num">Units</th><th class="num">Leases</th><th class="num">Storage</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($tenants as $t): ?>
        <tr>
            <td><a href="<?= View::url('/platform/tenants/' . (int) $t['id']) ?>"><?= View::escape($t['company_name']) ?></a><br><span class="muted small"><?= View::escape($t['email']) ?></span></td>
            <td><?= View::escape($t['plan_name'] ?: '-') ?></td>
            <td><?= $t['subscription_status'] ? View::badge($t['subscription_status']) : '-' ?></td>
            <td><?= View::date($t['renewal_date']) ?></td>
            <td class="num"><?= (int) $t['properties_count'] ?></td>
            <td class="num"><?= (int) $t['units_count'] ?></td>
            <td class="num"><?= (int) $t['active_leases_count'] ?></td>
            <td class="num"><?= View::escape(FileUploadHelper::formatBytes($t['storage_bytes_used'])) ?></td>
            <td><?= View::badge($t['is_active'] ? 'active' : 'canceled') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
