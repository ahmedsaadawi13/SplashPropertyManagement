<?php
// FILE: /app/views/reports/owner_statements.php
?>
<div class="page-header"><h1>Owner statements</h1><div class="actions"><?php View::partial('csv_link'); ?></div></div>
<form method="get" class="filters">
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= View::escape($from) ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= View::escape($to) ?>"></div>
    <button class="btn btn-secondary" type="submit">Run</button>
</form>
<p class="muted small">Cash basis: rent actually collected and completed maintenance in the period, scaled by ownership share, minus each owner's management fee.</p>
<div class="card table-wrap">
<table>
    <thead><tr><th>Owner</th><th class="num">Rent collected</th><th class="num">Maintenance</th><th class="num">Management fee</th><th class="num">Net to owner</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><a href="<?= View::url('/owners/' . (int) $r['owner']['id']) ?>"><?= View::escape($r['owner']['name']) ?></a></td>
            <td class="num"><?= View::money($r['total_income']) ?></td>
            <td class="num"><?= View::money($r['maintenance']) ?></td>
            <td class="num"><?= View::money($r['management_fee']) ?></td>
            <td class="num"><strong><?= View::money($r['net_income']) ?></strong></td>
            <td class="right">
                <form method="post" action="<?= View::url('/reports/owner-statements') ?>" class="inline">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="owner_id" value="<?= (int) $r['owner']['id'] ?>">
                    <input type="hidden" name="from" value="<?= View::escape($from) ?>">
                    <input type="hidden" name="to" value="<?= View::escape($to) ?>">
                    <button class="btn btn-sm" type="submit">Generate statement</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">No owners.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<div class="card">
    <h2>Generated statements</h2>
    <?php if (!$statements): ?><p class="empty">None yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Owner</th><th>Period</th><th class="num">Income</th><th class="num">Expenses</th><th class="num">Net</th><th>Generated</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($statements as $s): ?>
            <tr>
                <td><?= View::escape($s['owner_name']) ?></td>
                <td><?= View::date($s['period_start_date']) ?> - <?= View::date($s['period_end_date']) ?></td>
                <td class="num"><?= View::money($s['total_income'], $s['currency']) ?></td>
                <td class="num"><?= View::money($s['total_expenses'], $s['currency']) ?></td>
                <td class="num"><?= View::money($s['net_income'], $s['currency']) ?></td>
                <td><?= View::datetime($s['updated_at']) ?></td>
                <td class="nowrap"><a href="<?= View::url('/reports/owner-statements/' . (int) $s['id']) ?>">View</a> &middot; <a href="<?= View::url('/reports/owner-statements/' . (int) $s['id'] . '?download=1') ?>">Download</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
