<?php
// FILE: /app/views/settings/activity.php
$types = array('property', 'unit', 'lease', 'invoice', 'payment', 'maintenance', 'owner', 'tenant', 'user', 'vendor');
?>
<h1>Activity log</h1>
<form method="get" class="filters">
    <div class="field"><label for="entity_type">Entity</label><select id="entity_type" name="entity_type"><?= View::options(array_combine($types, array_map(array('View', 'label'), $types)), $entityType, 'All') ?></select></div>
    <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="card table-wrap">
<table>
    <thead><tr><th>When</th><th>User</th><th>Entity</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($entries as $e): ?>
        <tr>
            <td class="nowrap"><?= View::datetime($e['created_at']) ?></td>
            <td><?= View::escape($e['user_name'] ?: 'system') ?></td>
            <td><?= View::escape($e['entity_type']) ?><?= $e['entity_id'] ? ' #' . (int) $e['entity_id'] : '' ?></td>
            <td><?= View::escape($e['action']) ?></td>
            <td><?= View::escape($e['description']) ?></td>
            <td class="small muted"><?= View::escape($e['ip_address']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$entries): ?><tr><td colspan="6" class="empty">No activity.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
