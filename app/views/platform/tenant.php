<?php
// FILE: /app/views/platform/tenant.php
$t = $tenant;
$s = $subscription;
$planOptions = array();
foreach ($plans as $p) {
    $planOptions[$p['id']] = $p['name'] . ($p['is_active'] ? '' : ' (retired)');
}
?>
<p><a href="<?= View::url('/platform') ?>">&larr; All tenants</a></p>
<h1><?= View::escape($t['company_name']) ?></h1>
<div class="grid">
    <div class="card">
        <h2>Subscription</h2>
        <form method="post" action="<?= View::url('/platform/tenants/' . (int) $t['id']) ?>" class="stack">
            <?= CSRF::field() ?>
            <div class="field"><label for="plan_id">Plan</label><select id="plan_id" name="plan_id"><?= View::options($planOptions, $s ? $s['plan_id'] : null) ?></select></div>
            <div class="field"><label for="status">Status</label><select id="status" name="status"><?= View::options(array('trialing' => 'Trialing', 'active' => 'Active', 'past_due' => 'Past due', 'canceled' => 'Canceled'), $s ? $s['status'] : 'trialing') ?></select>
                <span class="hint">Past due and canceled put the tenant in read-only mode.</span></div>
            <div class="field"><label for="renewal_date">Renewal / trial end</label><input type="date" id="renewal_date" name="renewal_date" value="<?= View::escape($s ? $s['renewal_date'] : gmdate('Y-m-d')) ?>" required></div>
            <div class="field"><label class="checkbox"><input type="checkbox" name="is_active" value="1"<?= $t['is_active'] ? ' checked' : '' ?>> Tenant enabled (unchecking blocks all logins and API keys)</label></div>
            <button type="submit" class="btn">Save</button>
        </form>
    </div>
    <div class="card">
        <h2>Usage</h2>
        <dl class="details">
            <dt>Properties</dt><dd><?= (int) $usage['properties_count'] ?><?= $s ? ' / ' . (int) $s['max_properties'] : '' ?></dd>
            <dt>Units</dt><dd><?= (int) $usage['units_count'] ?><?= $s ? ' / ' . (int) $s['max_units'] : '' ?></dd>
            <dt>Active leases</dt><dd><?= (int) $usage['active_leases_count'] ?></dd>
            <dt>Maintenance this month</dt><dd><?= (int) $usage['maintenance_requests_this_month'] ?></dd>
            <dt>Storage</dt><dd><?= View::escape(FileUploadHelper::formatBytes($usage['storage_bytes_used'])) ?></dd>
            <dt>API calls this month</dt><dd><?= (int) $usage['api_calls_this_month'] ?></dd>
            <dt>Timezone</dt><dd><?= View::escape($t['timezone']) ?></dd>
            <dt>Created</dt><dd><?= View::datetime($t['created_at']) ?></dd>
        </dl>
    </div>
</div>
<div class="card">
    <h2>Users</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr><td><?= View::escape($u['name']) ?></td><td><?= View::escape($u['email']) ?></td><td><?= View::escape(View::label($u['role'])) ?></td>
                <td><?= View::badge($u['is_active'] ? 'active' : 'canceled') ?></td><td><?= $u['last_login_at'] ? View::datetime($u['last_login_at']) : '-' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<div class="card">
    <h2>SaaS invoices</h2>
    <?php if (!$invoices): ?><p class="empty">No invoices.</p><?php else: ?>
    <table>
        <thead><tr><th>#</th><th>Description</th><th>Due</th><th class="num">Amount</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $i): ?>
            <tr><td><?= (int) $i['id'] ?></td><td><?= View::escape($i['description']) ?></td><td><?= View::date($i['due_date']) ?></td>
                <td class="num"><?= View::money($i['amount'], $i['currency']) ?></td><td><?= View::badge($i['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
