<?php
// FILE: /app/views/dashboard/maintenance.php
?>
<h1>My work orders</h1>
<div class="card">
    <?php if (!$workOrders): ?><p class="empty">No open work orders are assigned to you.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Request</th><th>Location</th><th>Priority</th><th>Scheduled</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($workOrders as $w): ?>
            <tr>
                <td><?= (int) $w['id'] ?></td>
                <td><a href="<?= View::url('/maintenance/' . (int) $w['maintenance_request_id']) ?>"><?= View::escape($w['title']) ?></a></td>
                <td><?= View::escape($w['property_name'] . ($w['unit_number'] ? ' ' . $w['unit_number'] : '')) ?></td>
                <td><?= View::badge($w['priority']) ?></td>
                <td><?= View::date($w['scheduled_date']) ?: '-' ?></td>
                <td><?= View::badge($w['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
