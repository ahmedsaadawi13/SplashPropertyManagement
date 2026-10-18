<?php
// FILE: /app/views/properties/index.php
View::partial('page_header', array('heading' => 'Properties', 'actions' => Auth::hasRole('tenant_admin') ? array(array('/properties/create', 'New property')) : array()));
?>
<form method="get" class="filters">
    <div class="field"><input type="search" name="q" placeholder="Search name, code or city" value="<?= View::escape($search) ?>"></div>
    <button class="btn btn-secondary" type="submit">Search</button>
</form>
<div class="card">
<?php if (!$properties): ?>
    <p class="empty">No properties yet.</p>
<?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Type</th><th>City</th><th>Manager</th><th>Owner</th><th class="num">Units</th><th class="num">Occupancy</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($properties as $p): ?>
            <tr>
                <td><a href="<?= View::url('/properties/' . (int) $p['id']) ?>"><?= View::escape($p['name']) ?></a> <span class="muted small"><?= View::escape($p['code']) ?></span></td>
                <td><?= View::escape(View::label($p['type'])) ?></td>
                <td><?= View::escape($p['city']) ?></td>
                <td><?= View::escape($p['manager_name'] ?: '-') ?></td>
                <td><?= View::escape($p['owner_name'] ?: '-') ?></td>
                <td class="num"><?= (int) $p['units_total'] ?></td>
                <td class="num"><?= $p['units_total'] ? round($p['units_occupied'] / $p['units_total'] * 100) . '%' : '-' ?></td>
                <td><?= View::badge($p['is_active'] ? 'active' : 'expired') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</div>
