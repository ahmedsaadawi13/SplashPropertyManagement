<?php
// FILE: /app/views/invoices/show.php
$i = $invoice;
$id = (int) $i['id'];
$open = in_array($i['status'], array('issued', 'partially_paid'), true);
?>
<div class="page-header">
    <div>
        <h1>Invoice <?= View::escape($i['invoice_number']) ?> <?= View::badge($i['status']) ?><?= $open && $i['due_date'] < $today ? ' ' . View::badge('overdue') : '' ?></h1>
        <p class="muted"><?= View::escape($i['renter_name']) ?> &middot; <?= View::escape($i['property_name'] . ' ' . $i['unit_number']) ?>
            <?php if ($i['lease_id']): ?> &middot; <a href="<?= View::url('/leases/' . (int) $i['lease_id']) ?>"><?= View::escape($i['lease_number']) ?></a><?php endif; ?></p>
    </div>
    <div class="actions">
        <?php if ($canFinance && $i['status'] === 'draft'): View::partial('post_button', array('url' => "/invoices/$id/issue", 'label' => 'Issue invoice', 'class' => 'btn-success')); endif; ?>
        <?php if ($canFinance && in_array($i['status'], array('draft', 'issued'), true) && (float) $i['amount_paid'] == 0): ?>
            <?php View::partial('post_button', array('url' => "/invoices/$id/cancel", 'label' => 'Cancel invoice', 'class' => 'btn-danger', 'confirm' => 'Cancel this invoice? Ledger entries are reversed.')); ?>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="grid">
        <dl class="details">
            <dt>Bill to</dt><dd><?= View::escape($i['renter_name']) ?><br><span class="muted small"><?= nl2br(View::escape($i['renter_address'])) ?></span></dd>
            <dt>Property</dt><dd><?= View::escape($i['property_name']) ?>, unit <?= View::escape($i['unit_number']) ?><br><span class="muted small"><?= View::escape($i['address_line1'] . ', ' . $i['city']) ?></span></dd>
        </dl>
        <dl class="details">
            <dt>Issued</dt><dd><?= View::date($i['issue_date']) ?></dd>
            <dt>Due</dt><dd><?= View::date($i['due_date']) ?></dd>
            <dt>Total</dt><dd><?= View::money($i['total_amount'], $i['currency']) ?></dd>
            <dt>Paid</dt><dd><?= View::money($i['amount_paid'], $i['currency']) ?></dd>
            <dt>Balance</dt><dd><strong><?= View::money($balance, $i['currency']) ?></strong></dd>
        </dl>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Description</th><th>Account</th><th class="num">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr><td><?= View::escape($item['description']) ?></td><td><?= View::escape($item['account_code']) ?></td><td class="num"><?= View::money($item['amount'], $item['currency']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="2" class="right">Total</td><td class="num"><?= View::money($i['total_amount'], $i['currency']) ?></td></tr></tfoot>
    </table></div>
    <?php if ($i['notes']): ?><p class="muted"><?= nl2br(View::escape($i['notes'])) ?></p><?php endif; ?>
</div>

<div class="grid">
    <div class="card">
        <h2>Payments</h2>
        <?php if (!$payments): ?><p class="empty">No payments yet.</p><?php else: ?>
        <table>
            <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><a href="<?= View::url('/payments/' . (int) $p['id']) ?>"><?= View::date($p['payment_date']) ?></a></td>
                    <td><?= View::escape(View::label($p['method'])) ?></td>
                    <td><?= View::escape($p['reference_number']) ?></td>
                    <td class="num"><?= View::money($p['amount_applied'], $p['currency']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php if ($canFinance && $open && $i['lease_id']): ?>
    <div class="card no-print">
        <h2>Record payment</h2>
        <form method="post" action="<?= View::url("/invoices/$id/payments") ?>" class="stack">
            <?= CSRF::field() ?>
            <div class="form-row">
                <div class="field"><label for="amount">Amount</label><input type="number" id="amount" name="amount" min="0.01" max="<?= View::escape($balance) ?>" step="0.01" value="<?= View::escape($balance) ?>" required></div>
                <div class="field"><label for="payment_date">Date</label><input type="date" id="payment_date" name="payment_date" value="<?= View::escape($today) ?>" required></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="method">Method</label><select id="method" name="method"><?= View::options($methods, 'bank_transfer') ?></select></div>
                <div class="field"><label for="reference_number">Reference</label><input type="text" id="reference_number" name="reference_number" maxlength="100"></div>
            </div>
            <div class="field"><label for="p_notes">Notes</label><input type="text" id="p_notes" name="notes" maxlength="2000"></div>
            <button type="submit" class="btn">Record payment</button>
        </form>
    </div>
    <?php endif; ?>
</div>
