<?php
// FILE: /app/views/portal/tenant/maintenance.php
?>
<h1>Maintenance requests</h1>
<?php if ($leaseOptions): ?>
<div class="card">
    <h2>Submit a request</h2>
    <form method="post" action="<?= View::url('/portal/tenant/maintenance') ?>" enctype="multipart/form-data" class="stack">
        <?= CSRF::field() ?>
        <div class="form-row">
            <div class="field"><label for="lease_id">Unit</label><select id="lease_id" name="lease_id"><?= View::options($leaseOptions, View::old('lease_id')) ?></select></div>
            <div class="field"><label for="category">Category</label><select id="category" name="category"><?= View::options(MaintenanceRequest::categoryOptions(), View::old('category', 'general')) ?></select></div>
            <div class="field"><label for="priority">Urgency</label><select id="priority" name="priority"><?= View::options(MaintenanceRequest::priorityOptions(), View::old('priority', 'normal')) ?></select></div>
        </div>
        <div class="field"><label for="title">Short summary</label><input type="text" id="title" name="title" value="<?= View::escape(View::old('title')) ?>" required maxlength="255"></div>
        <div class="field"><label for="description">Details</label><textarea id="description" name="description" required maxlength="5000"><?= View::escape(View::old('description')) ?></textarea></div>
        <div class="field"><label for="photo">Photo (optional)</label><input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf"></div>
        <p class="muted small">For emergencies such as gas leaks, fire or flooding, call emergency services first.</p>
        <button type="submit" class="btn">Submit request</button>
    </form>
</div>
<?php endif; ?>
<div class="card">
    <h2>Your requests</h2>
    <?php if (!$requests): ?><p class="empty">No requests yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Request</th><th>Unit</th><th>Submitted</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $m): ?>
            <tr><td><a href="<?= View::url('/portal/tenant/maintenance/' . (int) $m['id']) ?>"><?= View::escape($m['title']) ?></a></td>
                <td><?= View::escape($m['property_name'] . ($m['unit_number'] ? ' ' . $m['unit_number'] : '')) ?></td>
                <td><?= View::datetime($m['created_at']) ?></td><td><?= View::badge($m['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
