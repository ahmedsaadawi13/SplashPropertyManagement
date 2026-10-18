<?php
// FILE: /app/views/units/show.php
$u = $unit;
$actions = array();
if ($canManage) {
    if ($u['status'] !== 'occupied') {
        $actions[] = array('/leases/create?unit_id=' . (int) $u['id'], 'New lease');
    }
    $actions[] = array('/units/' . (int) $u['id'] . '/edit', 'Edit', 'btn-secondary');
}
View::partial('page_header', array('heading' => 'Unit ' . $u['unit_number'], 'subtitle' => $u['property_name'] . ($u['building_name'] ? ' / ' . $u['building_name'] : ''), 'actions' => $actions));
?>
<p><a href="<?= View::url('/properties/' . (int) $u['property_id']) ?>">&larr; Back to property</a></p>
<div class="grid">
    <div class="card">
        <h2>Details</h2>
        <dl class="details">
            <dt>Type</dt><dd><?= View::escape(View::label($u['unit_type'])) ?></dd>
            <dt>Status</dt><dd><?= View::badge($u['status']) ?><?= $u['is_active'] ? '' : ' (inactive)' ?></dd>
            <dt>Bedrooms</dt><dd><?= (int) $u['bedrooms'] ?></dd>
            <dt>Bathrooms</dt><dd><?= View::escape((float) $u['bathrooms']) ?></dd>
            <dt>Area</dt><dd><?= $u['area_sq_m'] !== null ? View::escape((float) $u['area_sq_m']) . ' m&sup2;' : '-' ?></dd>
            <dt>Floor</dt><dd><?= View::escape($u['floor'] !== null ? $u['floor'] : '-') ?></dd>
            <dt>Market rent</dt><dd><?= $u['market_rent_amount'] !== null ? View::money($u['market_rent_amount'], $u['market_rent_currency']) : '-' ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Photos &amp; floor plans</h2>
        <?php if (!$files): ?><p class="empty">No files uploaded.</p><?php else: ?>
        <ul>
            <?php foreach ($files as $f): ?>
                <li>
                    <a href="<?= View::url('/units/' . (int) $u['id'] . '/files/' . (int) $f['id']) ?>"><?= View::escape($f['original_name']) ?></a>
                    <span class="muted small"><?= View::escape(FileUploadHelper::formatBytes($f['size_bytes'])) ?></span>
                    <?php if ($canManage): View::partial('post_button', array('url' => '/units/' . (int) $u['id'] . '/files/' . (int) $f['id'] . '/delete', 'label' => 'Delete', 'class' => 'btn-sm btn-secondary', 'confirm' => 'Delete this file?')); endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($canManage): ?>
        <form method="post" action="<?= View::url('/units/' . (int) $u['id'] . '/files') ?>" enctype="multipart/form-data" class="filters">
            <?= CSRF::field() ?>
            <div class="field"><input type="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf" required></div>
            <button type="submit" class="btn btn-secondary">Upload</button>
        </form>
        <p class="hint small">Images or PDF, up to <?= View::escape(FileUploadHelper::formatBytes(config('upload_max_bytes'))) ?>.</p>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <h2>Lease history</h2>
    <?php if (!$leases): ?><p class="empty">No leases for this unit.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Lease</th><th>Tenant</th><th>Term</th><th class="num">Rent</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($leases as $l): ?>
            <tr>
                <td><a href="<?= View::url('/leases/' . (int) $l['id']) ?>"><?= View::escape($l['lease_number']) ?></a></td>
                <td><?= View::escape($l['renter_name']) ?></td>
                <td><?= View::date($l['start_date']) ?> - <?= View::date($l['end_date']) ?></td>
                <td class="num"><?= View::money($l['rent_amount'], $l['rent_currency']) ?></td>
                <td><?= View::badge($l['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php if (Auth::hasRole('tenant_admin')): ?>
    <div class="actions"><?php View::partial('post_button', array('url' => '/units/' . (int) $u['id'] . '/delete', 'label' => 'Delete unit', 'class' => 'btn-danger', 'confirm' => 'Delete this unit? This cannot be undone.')); ?></div>
<?php endif; ?>
