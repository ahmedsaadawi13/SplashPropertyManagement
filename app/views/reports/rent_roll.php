<?php
// FILE: /app/views/reports/rent_roll.php
$totalRent = 0;
$totalBalance = 0;
?>
<div class="page-header"><h1>Rent roll</h1><div class="actions"><?php View::partial('csv_link'); ?></div></div>
<form method="get" class="filters">
    <div class="field"><label for="as_of">As of</label><input type="date" id="as_of" name="as_of" value="<?= View::escape($asOf) ?>"></div>
    <div class="field"><label for="property_id">Property</label><select id="property_id" name="property_id"><?= View::options($propertyOptions, $propertyId ?: null, 'All') ?></select></div>
    <button class="btn btn-secondary" type="submit">Run</button>
</form>
<div class="card table-wrap">
<table>
    <thead><tr><th>Property</th><th>Unit</th><th>Status</th><th>Tenant</th><th>Lease</th><th>Term</th><th class="num">Rent</th><th class="num">Market rent</th><th class="num">Balance</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $totalRent += $r['rent_amount']; $totalBalance += $r['balance']; ?>
        <tr>
            <td><?= View::escape($r['property_name']) ?></td>
            <td><?= View::escape($r['unit_number']) ?></td>
            <td><?= View::badge($r['lease_id'] ? 'occupied' : $r['unit_status']) ?></td>
            <td><?= View::escape($r['renter_name'] ?: '-') ?></td>
            <td><?= $r['lease_id'] ? '<a href="' . View::url('/leases/' . (int) $r['lease_id']) . '">' . View::escape($r['lease_number']) . '</a>' : '-' ?></td>
            <td class="nowrap"><?= $r['lease_id'] ? View::date($r['start_date']) . ' - ' . View::date($r['end_date']) : '-' ?></td>
            <td class="num"><?= $r['lease_id'] ? View::money($r['rent_amount'], $r['rent_currency']) . ' <span class="muted small">' . View::escape($r['rent_frequency']) . '</span>' : '-' ?></td>
            <td class="num"><?= $r['market_rent_amount'] !== null ? View::money($r['market_rent_amount'], $r['market_rent_currency']) : '-' ?></td>
            <td class="num"><?= View::money($r['balance']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="empty">No units.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td colspan="6">Totals (<?= count($rows) ?> units)</td><td class="num"><?= View::money($totalRent) ?></td><td></td><td class="num"><?= View::money($totalBalance) ?></td></tr></tfoot>
</table>
</div>
