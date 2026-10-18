<?php
// FILE: /app/views/reports/aged_receivables.php
$t = array('bucket_0_30' => 0, 'bucket_31_60' => 0, 'bucket_61_90' => 0, 'bucket_90_plus' => 0, 'total' => 0);
?>
<div class="page-header"><h1>Aged receivables</h1><div class="actions"><?php View::partial('csv_link'); ?></div></div>
<form method="get" class="filters">
    <div class="field"><label for="as_of">As of</label><input type="date" id="as_of" name="as_of" value="<?= View::escape($asOf) ?>"></div>
    <button class="btn btn-secondary" type="submit">Run</button>
</form>
<p class="muted small">Buckets are days past the invoice due date. Not-yet-due balances fall in 0-30.</p>
<div class="card table-wrap">
<table>
    <thead><tr><th>Tenant</th><th>Lease</th><th>Unit</th><th class="num">0-30</th><th class="num">31-60</th><th class="num">61-90</th><th class="num">90+</th><th class="num">Total</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): foreach ($t as $k => $_) { $t[$k] += $r[$k]; } ?>
        <tr>
            <td><?= View::escape($r['renter_name']) ?></td>
            <td><?= View::escape($r['lease_number'] ?: '-') ?></td>
            <td><?= View::escape($r['property_name'] . ' ' . $r['unit_number']) ?></td>
            <td class="num"><?= View::money($r['bucket_0_30']) ?></td>
            <td class="num"><?= View::money($r['bucket_31_60']) ?></td>
            <td class="num"><?= View::money($r['bucket_61_90']) ?></td>
            <td class="num"><?= View::money($r['bucket_90_plus']) ?></td>
            <td class="num"><strong><?= View::money($r['total']) ?></strong></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">No outstanding balances.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td colspan="3">Totals</td>
        <td class="num"><?= View::money($t['bucket_0_30']) ?></td><td class="num"><?= View::money($t['bucket_31_60']) ?></td>
        <td class="num"><?= View::money($t['bucket_61_90']) ?></td><td class="num"><?= View::money($t['bucket_90_plus']) ?></td><td class="num"><?= View::money($t['total']) ?></td></tr></tfoot>
</table>
</div>
