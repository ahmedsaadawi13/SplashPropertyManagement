<?php
// FILE: /app/views/portal/owner/dashboard.php
$card = function ($label, $f) {
    if (!$f) {
        return '';
    }
    return '<div class="card"><h2>' . View::escape($label) . '</h2><dl class="details">'
        . '<dt>Rent collected (your share)</dt><dd>' . View::money($f['total_income']) . '</dd>'
        . '<dt>Maintenance</dt><dd>' . View::money($f['maintenance']) . '</dd>'
        . '<dt>Management fee</dt><dd>' . View::money($f['management_fee']) . '</dd>'
        . '<dt><strong>Net income</strong></dt><dd><strong>' . View::money($f['net_income']) . '</strong></dd></dl></div>';
};
?>
<h1><?= View::escape($owner['name']) ?></h1>
<div class="grid">
    <?= $card('This month to date', $thisMonth) ?>
    <?= $card('Last month', $lastMonth) ?>
</div>
<div class="card">
    <h2>Your properties</h2>
    <?php if (!$properties): ?><p class="empty">No properties linked to your account.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Property</th><th>Address</th><th class="num">Ownership</th><th class="num">Units</th><th class="num">Occupied</th><th class="num">Occupancy</th></tr></thead>
        <tbody>
        <?php foreach ($properties as $p): ?>
            <tr><td><?= View::escape($p['name']) ?></td><td><?= View::escape($p['address_line1'] . ', ' . $p['city']) ?></td>
                <td class="num"><?= View::escape((float) $p['ownership_percentage']) ?>%</td><td class="num"><?= (int) $p['units_total'] ?></td><td class="num"><?= (int) $p['units_occupied'] ?></td>
                <td class="num"><?= $p['units_total'] ? round($p['units_occupied'] / $p['units_total'] * 100) . '%' : '-' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<div class="card">
    <h2>Recent statements</h2>
    <?php if (!$statements): ?><p class="empty">No statements yet.</p><?php else: ?>
    <ul>
        <?php foreach ($statements as $s): ?>
            <li><a href="<?= View::url('/portal/owner/statements/' . (int) $s['id']) ?>"><?= View::date($s['period_start_date']) ?> - <?= View::date($s['period_end_date']) ?></a> &middot; net <?= View::money($s['net_income'], $s['currency']) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
