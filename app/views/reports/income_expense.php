<?php
// FILE: /app/views/reports/income_expense.php
$ti = 0; $te = 0;
?>
<div class="page-header"><h1>Income &amp; expense</h1><div class="actions"><?php View::partial('csv_link'); ?></div></div>
<form method="get" class="filters">
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= View::escape($from) ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= View::escape($to) ?>"></div>
    <button class="btn btn-secondary" type="submit">Run</button>
</form>
<p class="muted small">Accrual basis: income is recognised when invoices are issued, expenses when work orders are completed.</p>
<div class="card table-wrap">
<table>
    <thead><tr><th>Property</th><th class="num">Income</th><th class="num">Expenses</th><th class="num">Net</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $ti += $r['income']; $te += $r['expenses']; ?>
        <tr><td><?= View::escape($r['property_name']) ?></td><td class="num"><?= View::money($r['income']) ?></td><td class="num"><?= View::money($r['expenses']) ?></td><td class="num"><?= View::money($r['net']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="empty">No properties.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td>Total</td><td class="num"><?= View::money($ti) ?></td><td class="num"><?= View::money($te) ?></td><td class="num"><?= View::money($ti - $te) ?></td></tr></tfoot>
</table>
</div>
