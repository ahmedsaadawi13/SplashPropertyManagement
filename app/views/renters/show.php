<?php
// FILE: /app/views/renters/show.php
$r = $renter;
$actions = array();
if ($canManage) {
    $actions[] = array('/leases/create?tenant_renter_id=' . (int) $r['id'], 'New lease');
    $actions[] = array('/renters/' . (int) $r['id'] . '/edit', 'Edit', 'btn-secondary');
}
View::partial('page_header', array('heading' => $r['primary_contact_name'], 'actions' => $actions));
?>
<div class="grid">
    <div class="card">
        <h2>Contact</h2>
        <dl class="details">
            <dt>Email</dt><dd><?= View::escape($r['email'] ?: '-') ?></dd>
            <dt>Phone</dt><dd><?= View::escape($r['phone'] ?: '-') ?></dd>
            <dt>ID / passport</dt><dd><?= View::escape($r['national_id_or_passport'] ?: '-') ?></dd>
            <dt>Address</dt><dd><?= nl2br(View::escape($r['address'] ?: '-')) ?></dd>
            <dt>Notes</dt><dd><?= nl2br(View::escape($r['notes'] ?: '-')) ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Tenant portal</h2>
        <?php if ($portalUser): ?>
            <p><?= View::badge($portalUser['is_active'] ? 'active' : 'canceled') ?> Login: <?= View::escape($portalUser['email']) ?></p>
            <p class="muted small">Last login: <?= $portalUser['last_login_at'] ? View::datetime($portalUser['last_login_at']) : 'never' ?></p>
        <?php else: ?>
            <p class="muted">No portal access. The tenant can view leases, pay rent and submit maintenance requests once enabled.</p>
            <?php if ($canManage): View::partial('post_button', array('url' => '/renters/' . (int) $r['id'] . '/portal', 'label' => 'Enable portal access', 'class' => 'btn-secondary')); endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Additional occupants &amp; contacts</h2>
    <?php if ($contacts): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Relationship</th><th>Email</th><th>Phone</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($contacts as $c): ?>
            <tr>
                <td><?= View::escape($c['name']) ?></td><td><?= View::escape($c['relationship']) ?></td><td><?= View::escape($c['email']) ?></td><td><?= View::escape($c['phone']) ?></td>
                <?php if ($canManage): ?><td class="right"><?php View::partial('post_button', array('url' => '/renters/' . (int) $r['id'] . '/contacts/' . (int) $c['id'] . '/delete', 'label' => 'Remove', 'class' => 'btn-sm btn-secondary', 'confirm' => 'Remove this contact?')); ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?><p class="empty">No additional contacts.</p><?php endif; ?>
    <?php if ($canManage): ?>
    <form method="post" action="<?= View::url('/renters/' . (int) $r['id'] . '/contacts') ?>" class="filters">
        <?= CSRF::field() ?>
        <div class="field"><label for="c_name">Name</label><input type="text" id="c_name" name="name" required maxlength="150"></div>
        <div class="field"><label for="c_rel">Relationship</label><input type="text" id="c_rel" name="relationship" maxlength="50"></div>
        <div class="field"><label for="c_email">Email</label><input type="email" id="c_email" name="email"></div>
        <div class="field"><label for="c_phone">Phone</label><input type="text" id="c_phone" name="phone"></div>
        <button type="submit" class="btn btn-secondary">Add contact</button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Leases</h2>
    <?php if (!$leases): ?><p class="empty">No leases.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Lease</th><th>Unit</th><th>Term</th><th class="num">Rent</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($leases as $l): ?>
            <tr>
                <td><a href="<?= View::url('/leases/' . (int) $l['id']) ?>"><?= View::escape($l['lease_number']) ?></a></td>
                <td><?= View::escape($l['property_name'] . ' ' . $l['unit_number']) ?></td>
                <td><?= View::date($l['start_date']) ?> - <?= View::date($l['end_date']) ?></td>
                <td class="num"><?= View::money($l['rent_amount'], $l['rent_currency']) ?></td>
                <td><?= View::badge($l['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Recent invoices</h2>
    <?php if (!$invoices): ?><p class="empty">No invoices.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Due</th><th class="num">Total</th><th class="num">Paid</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $i): ?>
            <tr>
                <td><a href="<?= View::url('/invoices/' . (int) $i['id']) ?>"><?= View::escape($i['invoice_number']) ?></a></td>
                <td><?= View::date($i['due_date']) ?></td>
                <td class="num"><?= View::money($i['total_amount'], $i['currency']) ?></td>
                <td class="num"><?= View::money($i['amount_paid'], $i['currency']) ?></td>
                <td><?= View::badge($i['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php if (Auth::hasRole('tenant_admin') && !$leases): ?>
    <div class="actions"><?php View::partial('post_button', array('url' => '/renters/' . (int) $r['id'] . '/delete', 'label' => 'Delete tenant', 'class' => 'btn-danger', 'confirm' => 'Delete this tenant?')); ?></div>
<?php endif; ?>
