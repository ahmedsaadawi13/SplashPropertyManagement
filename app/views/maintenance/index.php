<?php
// FILE: /app/views/maintenance/index.php
View::partial('page_header', array('heading' => 'Maintenance', 'actions' => $canManage ? array(array('/maintenance/create', 'New request')) : array()));
?>
<form method="get" class="filters">
    <div class="field"><label for="f_status">Status</label>
        <select id="f_status" name="status"><?= View::options(array('open' => 'All open') + MaintenanceRequest::statusOptions(), $filters['status'], 'Any') ?></select></div>
    <div class="field"><label for="f_priority">Priority</label>
        <select id="f_priority" name="priority"><?= View::options(MaintenanceRequest::priorityOptions(), $filters['priority'], 'Any') ?></select></div>
    <div class="field"><label for="f_property">Property</label>
        <select id="f_property" name="property_id"><?= View::options($propertyOptions, $filters['property_id'], 'All') ?></select></div>
    <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="card">
<?php if (!$requests): ?><p class="empty">No requests match.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Title</th><th>Location</th><th>Tenant</th><th>Category</th><th>Priority</th><th>Status</th><th>Opened</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $m): ?>
            <tr>
                <td><?= (int) $m['id'] ?></td>
                <td><a href="<?= View::url('/maintenance/' . (int) $m['id']) ?>"><?= View::escape($m['title']) ?></a></td>
                <td><?= View::escape($m['property_name'] . ($m['unit_number'] ? ' ' . $m['unit_number'] : '')) ?></td>
                <td><?= View::escape($m['renter_name'] ?: '-') ?></td>
                <td><?= View::escape(View::label($m['category'])) ?></td>
                <td><?= View::badge($m['priority']) ?></td>
                <td><?= View::badge($m['status']) ?></td>
                <td class="nowrap"><?= View::datetime($m['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= $paginator->render() ?>
<?php endif; ?>
</div>
