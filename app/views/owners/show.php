<?php
// FILE: /app/views/owners/show.php
$o = $owner;
View::partial('page_header', array('heading' => $o['name'], 'subtitle' => View::label($o['type']),
    'actions' => $canManage ? array(array('/owners/' . (int) $o['id'] . '/edit', 'Edit', 'btn-secondary')) : array()));
?>
<div class="grid">
    <div class="card">
        <h2>Details</h2>
        <dl class="details">
            <dt>Email</dt><dd><?= View::escape($o['email'] ?: '-') ?></dd>
            <dt>Phone</dt><dd><?= View::escape($o['phone'] ?: '-') ?></dd>
            <dt>Tax ID</dt><dd><?= View::escape($o['tax_id'] ?: '-') ?></dd>
            <dt>Management fee</dt><dd><?= View::escape((float) $o['management_fee_percent']) ?>% of collected rent</dd>
            <dt>Address</dt><dd><?= nl2br(View::escape($o['address'] ?: '-')) ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Owner portal</h2>
        <?php if ($o['portal_user_id']): ?>
            <p><?= View::badge('active') ?> The owner can log in to view properties and statements.</p>
        <?php else: ?>
            <p class="muted">No portal access yet.</p>
            <?php if ($canManage): View::partial('post_button', array('url' => '/owners/' . (int) $o['id'] . '/portal', 'label' => 'Enable portal access', 'class' => 'btn-secondary')); endif; ?>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <h2>Properties</h2>
    <?php if ($properties): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Property</th><th class="num">Ownership</th><th class="num">Units</th><th class="num">Occupied</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($properties as $p): ?>
            <tr>
                <td><a href="<?= View::url('/properties/' . (int) $p['id']) ?>"><?= View::escape($p['name']) ?></a></td>
                <td class="num"><?= View::escape((float) $p['ownership_percentage']) ?>%</td>
                <td class="num"><?= (int) $p['units_total'] ?></td>
                <td class="num"><?= (int) $p['units_occupied'] ?></td>
                <?php if ($canManage): ?><td class="right"><?php View::partial('post_button', array('url' => '/owners/' . (int) $o['id'] . '/properties/' . (int) $p['link_id'] . '/delete', 'label' => 'Unlink', 'class' => 'btn-sm btn-secondary', 'confirm' => 'Unlink this property from the owner?')); ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?><p class="empty">No properties linked.</p><?php endif; ?>
    <?php if ($canManage): ?>
    <form method="post" action="<?= View::url('/owners/' . (int) $o['id'] . '/properties') ?>" class="filters">
        <?= CSRF::field() ?>
        <div class="field"><label for="op_property">Property</label><select id="op_property" name="property_id" required><?= View::options($propertyOptions, null, '- choose -') ?></select></div>
        <div class="field"><label for="op_pct">Ownership %</label><input type="number" id="op_pct" name="ownership_percentage" min="0.01" max="100" step="0.01" value="100" required></div>
        <button type="submit" class="btn btn-secondary">Link property</button>
    </form>
    <?php endif; ?>
</div>
<div class="card">
    <h2>Statements</h2>
    <?php if (!$statements): ?><p class="empty">No statements generated yet. Generate them from <a href="<?= View::url('/reports/owner-statements') ?>">Reports &rarr; Owner statements</a>.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Period</th><th class="num">Income</th><th class="num">Expenses</th><th class="num">Net</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($statements as $s): ?>
            <tr>
                <td><?= View::date($s['period_start_date']) ?> - <?= View::date($s['period_end_date']) ?></td>
                <td class="num"><?= View::money($s['total_income'], $s['currency']) ?></td>
                <td class="num"><?= View::money($s['total_expenses'], $s['currency']) ?></td>
                <td class="num"><?= View::money($s['net_income'], $s['currency']) ?></td>
                <td><?php if (Auth::hasRole(array('tenant_admin', 'accountant'))): ?><a href="<?= View::url('/reports/owner-statements/' . (int) $s['id']) ?>">View</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php if ($canManage): ?>
    <div class="actions"><?php View::partial('post_button', array('url' => '/owners/' . (int) $o['id'] . '/delete', 'label' => 'Delete owner', 'class' => 'btn-danger', 'confirm' => 'Delete this owner and their statements?')); ?></div>
<?php endif; ?>
