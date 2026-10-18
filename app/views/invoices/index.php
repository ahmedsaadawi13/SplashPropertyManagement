<?php
// FILE: /app/views/invoices/index.php
$today = DateTimeHelper::today();
?>
<div class="page-header">
    <h1>Invoices</h1>
    <?php if ($canFinance): ?>
    <div class="actions">
        <a class="btn" href="<?= View::url('/invoices/create') ?>">New invoice</a>
        <?php View::partial('post_button', array('url' => '/invoices/generate', 'label' => 'Run billing now', 'class' => 'btn-secondary',
            'confirm' => 'Issue invoices for all rent due in the next ' . (int) config('invoice_lead_days') . ' days and apply late fees?')); ?>
    </div>
    <?php endif; ?>
</div>
<form method="get" class="filters">
    <div class="field"><label for="f_status">Status</label>
        <select id="f_status" name="status"><?= View::options(array('overdue' => 'Overdue') + Invoice::statusOptions(), $filters['status'], 'All') ?></select></div>
    <div class="field"><label for="f_property">Property</label>
        <select id="f_property" name="property_id"><?= View::options($propertyOptions, $filters['property_id'], 'All') ?></select></div>
    <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="card">
<?php if (!$invoices): ?><p class="empty">No invoices match.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Tenant</th><th>Unit</th><th>Due</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $i): ?>
            <tr>
                <td><a href="<?= View::url('/invoices/' . (int) $i['id']) ?>"><?= View::escape($i['invoice_number']) ?></a></td>
                <td><?= View::escape($i['renter_name']) ?></td>
                <td><?= View::escape($i['property_name'] . ' ' . $i['unit_number']) ?></td>
                <td><?= View::date($i['due_date']) ?></td>
                <td class="num"><?= View::money($i['total_amount'], $i['currency']) ?></td>
                <td class="num"><?= View::money($i['total_amount'] - $i['amount_paid'], $i['currency']) ?></td>
                <td><?= View::badge($i['status']) ?><?= in_array($i['status'], array('issued', 'partially_paid'), true) && $i['due_date'] < $today ? ' ' . View::badge('overdue') : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= $paginator->render() ?>
<?php endif; ?>
</div>
