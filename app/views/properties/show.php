<?php
// FILE: /app/views/properties/show.php
$p = $property;
$actions = array();
if ($canManage) {
    $actions[] = array('/properties/' . (int) $p['id'] . '/units/create', 'Add unit');
    $actions[] = array('/properties/' . (int) $p['id'] . '/edit', 'Edit', 'btn-secondary');
}
View::partial('page_header', array('heading' => $p['name'], 'subtitle' => $p['address_line1'] . ', ' . $p['city'] . ($p['state'] ? ', ' . $p['state'] : ''), 'actions' => $actions));
?>
<div class="grid">
    <div class="card">
        <h2>Details</h2>
        <dl class="details">
            <dt>Code</dt><dd><?= View::escape($p['code'] ?: '-') ?></dd>
            <dt>Type</dt><dd><?= View::escape(View::label($p['type'])) ?></dd>
            <dt>Manager</dt><dd><?= View::escape($p['manager_name'] ?: '-') ?></dd>
            <dt>Owner</dt><dd><?= $p['owner_entity_id'] ? '<a href="' . View::url('/owners/' . (int) $p['owner_entity_id']) . '">' . View::escape($p['owner_name']) . '</a>' : '-' ?></dd>
            <dt>Timezone</dt><dd><?= View::escape($p['timezone']) ?></dd>
            <dt>Status</dt><dd><?= View::badge($p['is_active'] ? 'active' : 'expired') ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Occupancy</h2>
        <?php if ($occupancy): ?>
        <dl class="details">
            <dt>Units</dt><dd><?= (int) $occupancy['total_units'] ?></dd>
            <dt>Occupied</dt><dd><?= (int) $occupancy['occupied'] ?></dd>
            <dt>Vacant</dt><dd><?= (int) $occupancy['vacant'] ?></dd>
            <dt>Reserved</dt><dd><?= (int) $occupancy['reserved'] ?></dd>
            <dt>Occupancy rate</dt><dd><?= View::escape($occupancy['occupancy_rate']) ?>%</dd>
        </dl>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Units</h2>
    <?php if (!$units): ?><p class="empty">No units yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Unit</th><th>Building</th><th>Type</th><th class="num">Beds / baths</th><th class="num">Area m&sup2;</th><th class="num">Market rent</th><th>Status</th><th>Current lease</th></tr></thead>
        <tbody>
        <?php foreach ($units as $u): ?>
            <tr>
                <td><a href="<?= View::url('/units/' . (int) $u['id']) ?>"><?= View::escape($u['unit_number']) ?></a><?= $u['is_active'] ? '' : ' <span class="muted small">(inactive)</span>' ?></td>
                <td><?= View::escape($u['building_name'] ?: '-') ?></td>
                <td><?= View::escape(View::label($u['unit_type'])) ?></td>
                <td class="num"><?= (int) $u['bedrooms'] ?> / <?= View::escape((float) $u['bathrooms']) ?></td>
                <td class="num"><?= View::escape($u['area_sq_m'] !== null ? (float) $u['area_sq_m'] : '-') ?></td>
                <td class="num"><?= $u['market_rent_amount'] !== null ? View::money($u['market_rent_amount'], $u['market_rent_currency']) : '-' ?></td>
                <td><?= View::badge($u['status']) ?></td>
                <td><?= $u['lease_id'] ? '<a href="' . View::url('/leases/' . (int) $u['lease_id']) . '">' . View::escape($u['lease_number']) . '</a> ' . View::escape($u['renter_name']) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Buildings</h2>
    <?php if ($buildings): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Code</th><th class="num">Floors</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($buildings as $b): ?>
            <tr>
                <td><?= View::escape($b['name']) ?></td><td><?= View::escape($b['code']) ?></td><td class="num"><?= (int) $b['floors_count'] ?></td>
                <?php if ($canManage): ?><td class="right"><?php View::partial('post_button', array('url' => '/properties/' . (int) $p['id'] . '/buildings/' . (int) $b['id'] . '/delete', 'label' => 'Remove', 'class' => 'btn-sm btn-secondary', 'confirm' => 'Remove this building? Units are kept.')); ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?><p class="empty">No buildings. Buildings are optional and group units in multi-building complexes.</p><?php endif; ?>
    <?php if ($canManage): ?>
    <form method="post" action="<?= View::url('/properties/' . (int) $p['id'] . '/buildings') ?>" class="filters">
        <?= CSRF::field() ?>
        <div class="field"><label for="b_name">Name</label><input type="text" id="b_name" name="name" required maxlength="200"></div>
        <div class="field"><label for="b_code">Code</label><input type="text" id="b_code" name="code" maxlength="50"></div>
        <div class="field"><label for="b_floors">Floors</label><input type="number" id="b_floors" name="floors_count" min="1" max="300" value="1"></div>
        <button type="submit" class="btn btn-secondary">Add building</button>
    </form>
    <?php endif; ?>
</div>

<?php if (Auth::hasRole('tenant_admin')): ?>
    <div class="actions"><?php View::partial('post_button', array('url' => '/properties/' . (int) $p['id'] . '/delete', 'label' => 'Delete property', 'class' => 'btn-danger', 'confirm' => 'Delete this property and all its units? This cannot be undone.')); ?></div>
<?php endif; ?>
