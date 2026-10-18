<?php
// FILE: /app/views/portal/tenant/payments.php
?>
<h1>Payments</h1>
<?php if ($openInvoices && $onlinePayments): ?>
<div class="card">
    <h2>Make a payment</h2>
    <form method="post" action="<?= View::url('/portal/tenant/payments') ?>" class="stack" data-confirm="Submit this payment?">
        <?= CSRF::field() ?>
        <div class="form-row">
            <div class="field"><label for="pay-invoice">Invoice</label>
                <select id="pay-invoice" name="invoice_id" required>
                    <?php foreach ($openInvoices as $i): $bal = MoneyHelper::subtract($i['total_amount'], $i['amount_paid']); ?>
                        <option value="<?= (int) $i['id'] ?>" data-balance="<?= View::escape($bal) ?>"<?= $preselect === (int) $i['id'] ? ' selected' : '' ?>>
                            <?= View::escape($i['invoice_number'] . ' - due ' . DateTimeHelper::formatDate($i['due_date']) . ' - ' . MoneyHelper::format($bal, $i['currency'])) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="pay-amount">Amount</label><input type="number" id="pay-amount" name="amount" min="0.01" step="0.01" required>
                <span class="hint">You can pay part of the balance.</span></div>
        </div>
        <div class="form-row">
            <div class="field"><label for="card_name">Name on card</label><input type="text" id="card_name" name="card_name" required maxlength="100" autocomplete="cc-name"></div>
            <div class="field"><label for="card_number">Card number</label><input type="text" id="card_number" name="card_number" required maxlength="30" inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242"></div>
        </div>
        <p class="muted small">Demo mode: no real charge is made. Card numbers ending in 0002 are declined.</p>
        <button type="submit" class="btn">Pay now</button>
    </form>
</div>
<?php elseif ($openInvoices): ?>
    <div class="alert alert-info">Online payments are not available. Please contact the office to pay.</div>
<?php endif; ?>

<div class="card">
    <h2>Ledger</h2>
    <?php if (!$ledger): ?><p class="empty">No transactions yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Description</th><th class="num">Charge</th><th class="num">Payment</th><th class="num">Balance</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($ledger as $row): ?>
            <tr>
                <td><?= View::date($row['date']) ?></td>
                <td><?= $row['kind'] === 'invoice' ? 'Invoice ' . View::escape($row['reference']) . ' (due ' . View::date($row['due_date']) . ')' : 'Payment ' . View::escape($row['reference']) . ' &middot; ' . View::escape(View::label($row['status'])) ?></td>
                <td class="num"><?= $row['charge'] > 0 ? View::money($row['charge']) : '' ?></td>
                <td class="num"><?= $row['payment'] > 0 ? View::money($row['payment']) : '' ?></td>
                <td class="num"><?= View::money($row['balance']) ?></td>
                <td><?= $row['kind'] === 'payment' ? '<a href="' . View::url('/portal/tenant/payments/' . (int) $row['id'] . '/receipt') . '">Receipt</a>' : View::badge($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
