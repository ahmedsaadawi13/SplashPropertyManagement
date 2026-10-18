<?php
// FILE: /app/views/payments/index.php
?>
<h1>Payments</h1>
<form method="get" class="filters">
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= View::escape(isset($filters['from']) ? $filters['from'] : '') ?>"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= View::escape(isset($filters['to']) ? $filters['to'] : '') ?>"></div>
    <div class="field"><label for="method">Method</label><select id="method" name="method"><?= View::options(PaymentHelper::methodOptions(), isset($filters['method']) ? $filters['method'] : null, 'All') ?></select></div>
    <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="card">
<?php if (!$payments): ?><p class="empty">No payments match.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Tenant</th><th>Unit</th><th>Invoice</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td><a href="<?= View::url('/payments/' . (int) $p['id']) ?>"><?= View::date($p['payment_date']) ?></a></td>
                <td><?= View::escape($p['renter_name']) ?></td>
                <td><?= View::escape($p['property_name'] . ' ' . $p['unit_number']) ?></td>
                <td><?= $p['invoice_id'] ? '<a href="' . View::url('/invoices/' . (int) $p['invoice_id']) . '">' . View::escape($p['invoice_number']) . '</a>' : '-' ?></td>
                <td><?= View::escape(View::label($p['method'])) ?></td>
                <td><?= View::escape($p['reference_number']) ?></td>
                <td class="num"><?= View::money($p['amount'], $p['currency']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= $paginator->render() ?>
<?php endif; ?>
</div>
