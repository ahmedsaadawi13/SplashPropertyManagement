<?php
// FILE: /app/views/leases/index.php
View::partial('page_header', array('heading' => 'Leases',
    'actions' => Auth::hasRole(array('tenant_admin', 'property_manager')) ? array(array('/leases/create', 'New lease')) : array()));
?>
<form method="get" class="filters">
    <div class="field"><label for="f_status">Status</label>
        <select id="f_status" name="status"><?= View::options(array('draft' => 'Draft', 'active' => 'Active', 'terminated' => 'Terminated', 'expired' => 'Expired'), $filters['status'], 'All') ?></select></div>
    <div class="field"><label for="f_property">Property</label>
        <select id="f_property" name="property_id"><?= View::options($propertyOptions, $filters['property_id'], 'All') ?></select></div>
    <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="card">
<?php if (!$leases): ?><p class="empty">No leases match.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Lease</th><th>Tenant</th><th>Unit</th><th>Term</th><th class="num">Rent</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($leases as $l): ?>
            <tr>
                <td><a href="<?= View::url('/leases/' . (int) $l['id']) ?>"><?= View::escape($l['lease_number']) ?></a></td>
                <td><?= View::escape($l['renter_name']) ?></td>
                <td><?= View::escape($l['property_name'] . ' ' . $l['unit_number']) ?></td>
                <td class="nowrap"><?= View::date($l['start_date']) ?> - <?= View::date($l['end_date']) ?></td>
                <td class="num"><?= View::money($l['rent_amount'], $l['rent_currency']) ?> <span class="muted small"><?= View::escape($l['rent_frequency']) ?></span></td>
                <td><?= View::badge($l['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= $paginator->render() ?>
<?php endif; ?>
</div>
