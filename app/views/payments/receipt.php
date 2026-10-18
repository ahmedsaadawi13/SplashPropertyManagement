<?php
// FILE: /app/views/payments/receipt.php
$p = $payment;
?>
<p class="no-print"><a href="<?= View::url($backUrl) ?>">&larr; Back</a></p>
<div class="card receipt">
    <h1>Payment receipt</h1>
    <p class="muted"><?= View::escape(Session::get('company_name')) ?></p>
    <dl class="details">
        <dt>Receipt no.</dt><dd>RCPT-<?= str_pad((string) (int) $p['id'], 6, '0', STR_PAD_LEFT) ?></dd>
        <dt>Received from</dt><dd><?= View::escape($p['renter_name']) ?></dd>
        <dt>Amount</dt><dd><strong><?= View::money($p['amount'], $p['currency']) ?></strong></dd>
        <dt>Date</dt><dd><?= View::date($p['payment_date']) ?></dd>
        <dt>Method</dt><dd><?= View::escape(View::label($p['method'])) ?></dd>
        <dt>Reference</dt><dd><?= View::escape($p['reference_number'] ?: '-') ?></dd>
        <dt>Invoice</dt><dd><?= View::escape($p['invoice_number'] ?: '-') ?></dd>
        <dt>Lease</dt><dd><?= View::escape($p['lease_number']) ?></dd>
        <dt>Property</dt><dd><?= View::escape($p['property_name'] . ', unit ' . $p['unit_number']) ?><br><span class="muted small"><?= View::escape($p['address_line1'] . ', ' . $p['city']) ?></span></dd>
    </dl>
    <p class="muted small">Recorded <?= View::datetime($p['created_at']) ?>. Use your browser's Print to save this receipt as PDF.</p>
</div>
