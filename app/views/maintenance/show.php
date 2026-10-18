<?php
// FILE: /app/views/maintenance/show.php
$m = $request;
$id = (int) $m['id'];
$statusOptions = $isMaintenance ? array('in_progress' => 'In progress', 'completed' => 'Completed') : MaintenanceRequest::statusOptions();
$woStatuses = WorkOrder::statusOptions();
if ($isMaintenance) {
    unset($woStatuses['billed']);
}
?>
<div class="page-header">
    <div>
        <h1>#<?= $id ?> <?= View::escape($m['title']) ?></h1>
        <p class="muted"><?= View::escape($m['property_name'] . ($m['unit_number'] ? ' ' . $m['unit_number'] : '')) ?> &middot; <?= View::badge($m['priority']) ?> <?= View::badge($m['status']) ?></p>
    </div>
</div>
<div class="grid">
    <div class="card">
        <h2>Details</h2>
        <dl class="details">
            <dt>Category</dt><dd><?= View::escape(View::label($m['category'])) ?></dd>
            <dt>Tenant</dt><dd><?= $m['tenant_renter_id'] && !$isMaintenance ? '<a href="' . View::url('/renters/' . (int) $m['tenant_renter_id']) . '">' . View::escape($m['renter_name']) . '</a>' : View::escape($m['renter_name'] ?: '-') ?>
                <?= $m['renter_phone'] ? '<span class="muted small">' . View::escape($m['renter_phone']) . '</span>' : '' ?></dd>
            <dt>Requested by</dt><dd><?= View::escape($m['requested_by_name'] ?: '-') ?> via <?= View::escape(View::label($m['requested_via'])) ?></dd>
            <dt>Opened</dt><dd><?= View::datetime($m['created_at']) ?></dd>
            <?php if ($m['closed_at']): ?><dt>Closed</dt><dd><?= View::datetime($m['closed_at']) ?></dd><?php endif; ?>
        </dl>
        <p><?= nl2br(View::escape($m['description'])) ?></p>
        <?php if ($canManage || $isMaintenance): ?>
        <form method="post" action="<?= View::url("/maintenance/$id/status") ?>" class="filters">
            <?= CSRF::field() ?>
            <div class="field"><label for="status">Status</label><select id="status" name="status"><?= View::options($statusOptions, $m['status']) ?></select></div>
            <button type="submit" class="btn btn-secondary">Update status</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="card">
        <h2>Attachments</h2>
        <?php if (!$files): ?><p class="empty">No attachments.</p><?php else: ?>
        <ul>
            <?php foreach ($files as $f): ?>
                <li><a href="<?= View::url("/maintenance/$id/files/" . (int) $f['id']) ?>"><?= View::escape($f['original_name']) ?></a> <span class="muted small"><?= View::escape(FileUploadHelper::formatBytes($f['size_bytes'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($canManage || $isMaintenance): ?>
        <form method="post" action="<?= View::url("/maintenance/$id/files") ?>" enctype="multipart/form-data" class="filters">
            <?= CSRF::field() ?>
            <div class="field"><input type="file" name="file" required></div>
            <button type="submit" class="btn btn-secondary">Upload</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Work orders</h2>
    <?php foreach ($workOrders as $w): ?>
        <form method="post" action="<?= View::url('/work-orders/' . (int) $w['id']) ?>" class="card stack">
            <?= CSRF::field() ?>
            <h3>Work order #<?= (int) $w['id'] ?> <?= View::badge($w['status']) ?> <span class="muted small">total <?= View::money($w['total_cost'], $w['currency']) ?></span></h3>
            <?php $locked = in_array($w['status'], array('billed', 'canceled'), true); ?>
            <div class="form-row">
                <div class="field"><label>Vendor</label><select name="vendor_id"<?= $isMaintenance || $locked ? ' disabled' : '' ?>><?= View::options($vendors, $w['vendor_id'], '- none -') ?></select></div>
                <div class="field"><label>Assigned to</label><select name="assigned_to_user_id"<?= $isMaintenance || $locked ? ' disabled' : '' ?>><?= View::options($staff, $w['assigned_to_user_id'], '- unassigned -') ?></select></div>
                <div class="field"><label>Status</label><select name="status"<?= $locked ? ' disabled' : '' ?>><?= View::options($locked ? WorkOrder::statusOptions() : $woStatuses, $w['status']) ?></select></div>
            </div>
            <div class="form-row">
                <div class="field"><label>Scheduled</label><input type="date" name="scheduled_date" value="<?= View::escape($w['scheduled_date']) ?>"<?= $locked ? ' disabled' : '' ?>></div>
                <div class="field"><label>Completed</label><input type="date" name="completed_date" value="<?= View::escape($w['completed_date']) ?>"<?= $locked ? ' disabled' : '' ?>></div>
                <div class="field"><label>Labor cost</label><input type="number" name="labor_cost" min="0" step="0.01" value="<?= View::escape($w['labor_cost']) ?>"<?= $locked ? ' disabled' : '' ?>></div>
                <div class="field"><label>Materials cost</label><input type="number" name="materials_cost" min="0" step="0.01" value="<?= View::escape($w['materials_cost']) ?>"<?= $locked ? ' disabled' : '' ?>></div>
            </div>
            <div class="field"><label>Notes</label><textarea name="notes" maxlength="5000"<?= $locked ? ' disabled' : '' ?>><?= View::escape($w['notes']) ?></textarea></div>
            <?php if (!$locked): ?><button type="submit" class="btn btn-secondary">Save work order</button><?php endif; ?>
            <p class="hint small">Completing a work order posts its cost to Repairs &amp; Maintenance for this property.</p>
        </form>
    <?php endforeach; ?>
    <?php if (!$workOrders): ?><p class="empty">No work orders yet.</p><?php endif; ?>
    <?php if ($canManage): ?>
    <details>
        <summary class="btn btn-secondary">New work order</summary>
        <form method="post" action="<?= View::url("/maintenance/$id/work-orders") ?>" class="stack card">
            <?= CSRF::field() ?>
            <div class="form-row">
                <div class="field"><label for="wo_vendor">Vendor</label><select id="wo_vendor" name="vendor_id"><?= View::options($vendors, null, '- none -') ?></select></div>
                <div class="field"><label for="wo_user">Assign to</label><select id="wo_user" name="assigned_to_user_id"><?= View::options($staff, null, '- unassigned -') ?></select></div>
                <div class="field"><label for="wo_date">Scheduled</label><input type="date" id="wo_date" name="scheduled_date"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="wo_labor">Labor cost (estimate)</label><input type="number" id="wo_labor" name="labor_cost" min="0" step="0.01" value="0"></div>
                <div class="field"><label for="wo_mat">Materials cost (estimate)</label><input type="number" id="wo_mat" name="materials_cost" min="0" step="0.01" value="0"></div>
            </div>
            <input type="hidden" name="status" value="open">
            <div class="field"><label for="wo_notes">Notes</label><textarea id="wo_notes" name="notes" maxlength="5000"></textarea></div>
            <button type="submit" class="btn">Create work order</button>
        </form>
    </details>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Conversation</h2>
    <?php if (!$comments): ?><p class="empty">No comments yet.</p><?php endif; ?>
    <?php foreach ($comments as $c): ?>
        <div class="comment<?= $c['is_internal'] ? ' internal' : '' ?>">
            <div class="meta"><?= View::escape($c['user_name'] ?: 'System') ?> &middot; <?= View::datetime($c['created_at']) ?><?= $c['is_internal'] ? ' &middot; internal note' : '' ?></div>
            <?= nl2br(View::escape($c['comment'])) ?>
        </div>
    <?php endforeach; ?>
    <form method="post" action="<?= View::url("/maintenance/$id/comments") ?>" class="stack">
        <?= CSRF::field() ?>
        <div class="field"><label for="comment">Add a reply</label><textarea id="comment" name="comment" required maxlength="5000"></textarea></div>
        <div class="field"><label class="checkbox"><input type="checkbox" name="is_internal" value="1"> Internal note (hidden from the tenant)</label></div>
        <button type="submit" class="btn">Post</button>
    </form>
</div>
