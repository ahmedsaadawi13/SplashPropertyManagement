<?php
// FILE: /app/views/portal/tenant/leases.php
?>
<h1>My leases</h1>
<?php if (!$leases): ?><div class="card"><p class="empty">No leases.</p></div><?php endif; ?>
<?php foreach ($leases as $l): ?>
    <div class="card">
        <h2><?= View::escape($l['property_name']) ?> &middot; unit <?= View::escape($l['unit_number']) ?> <?= View::badge($l['status']) ?></h2>
        <dl class="details">
            <dt>Lease number</dt><dd><?= View::escape($l['lease_number']) ?></dd>
            <dt>Address</dt><dd><?= View::escape($l['address_line1'] . ', ' . $l['city']) ?></dd>
            <dt>Term</dt><dd><?= View::date($l['start_date']) ?> - <?= View::date($l['end_date']) ?></dd>
            <?php if ($l['termination_date']): ?><dt>Terminated</dt><dd><?= View::date($l['termination_date']) ?></dd><?php endif; ?>
            <dt>Rent</dt><dd><?= View::money($l['rent_amount'], $l['rent_currency']) ?> <?= View::escape($l['rent_frequency']) ?>, due on day <?= (int) $l['billing_day_of_month'] ?></dd>
            <dt>Deposit</dt><dd><?= View::money($l['deposit_amount'], $l['deposit_currency']) ?></dd>
        </dl>
        <h3>Documents</h3>
        <?php if (empty($files[$l['id']])): ?><p class="empty">No documents shared yet.</p><?php else: ?>
        <ul>
            <?php foreach ($files[$l['id']] as $f): ?>
                <li><a href="<?= View::url('/portal/tenant/leases/' . (int) $l['id'] . '/files/' . (int) $f['id']) ?>"><?= View::escape($f['original_name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
