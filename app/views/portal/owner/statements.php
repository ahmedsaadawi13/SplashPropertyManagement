<?php
// FILE: /app/views/portal/owner/statements.php
?>
<h1>Statements</h1>
<div class="card">
<?php if (!$statements): ?><p class="empty">No statements yet. Your property manager publishes them monthly.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Period</th><th class="num">Income</th><th class="num">Expenses</th><th class="num">Net</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($statements as $s): ?>
            <tr>
                <td><?= View::date($s['period_start_date']) ?> - <?= View::date($s['period_end_date']) ?></td>
                <td class="num"><?= View::money($s['total_income'], $s['currency']) ?></td>
                <td class="num"><?= View::money($s['total_expenses'], $s['currency']) ?></td>
                <td class="num"><strong><?= View::money($s['net_income'], $s['currency']) ?></strong></td>
                <td class="nowrap"><a href="<?= View::url('/portal/owner/statements/' . (int) $s['id']) ?>">View</a> &middot; <a href="<?= View::url('/portal/owner/statements/' . (int) $s['id'] . '?download=1') ?>">Download</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</div>
