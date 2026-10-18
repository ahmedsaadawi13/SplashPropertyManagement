<?php
// FILE: /app/views/leases/form.php
$l = $lease ?: array();
$v = function ($key, $default = '') use ($l) {
    return View::old($key, isset($l[$key]) ? $l[$key] : $default);
};
$action = $lease ? '/leases/' . (int) $lease['id'] : '/leases';
?>
<h1><?= View::escape($title) ?></h1>
<?php if (!$units): ?><div class="alert alert-info">There are no vacant units. Add a unit or end an existing lease first.</div><?php endif; ?>
<?php if (!$renters): ?><div class="alert alert-info">Add a <a href="<?= View::url('/renters/create') ?>">tenant</a> before creating a lease.</div><?php endif; ?>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="unit_id">Unit</label><select id="unit_id" name="unit_id" required><?= View::options($units, $v('unit_id', $presetUnit), '- choose -') ?></select></div>
        <div class="field"><label for="tenant_renter_id">Tenant</label><select id="tenant_renter_id" name="tenant_renter_id" required><?= View::options($renters, $v('tenant_renter_id', $presetRenter), '- choose -') ?></select>
            <span class="hint"><a href="<?= View::url('/renters/create') ?>">Add a new tenant</a></span></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="start_date">Start date</label><input type="date" id="start_date" name="start_date" value="<?= View::escape($v('start_date')) ?>" required></div>
        <div class="field"><label for="end_date">End date</label><input type="date" id="end_date" name="end_date" value="<?= View::escape($v('end_date')) ?>" required></div>
        <div class="field"><label for="billing_day_of_month">Billing day of month</label><input type="number" id="billing_day_of_month" name="billing_day_of_month" min="1" max="28" value="<?= View::escape($v('billing_day_of_month', 1)) ?>" required></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="rent_amount">Rent amount</label><input type="number" id="rent_amount" name="rent_amount" min="0.01" step="0.01" value="<?= View::escape($v('rent_amount')) ?>" required></div>
        <div class="field"><label for="rent_currency">Currency</label><select id="rent_currency" name="rent_currency"><?= View::options(MoneyHelper::currencies(), $v('rent_currency', Auth::currency())) ?></select></div>
        <div class="field"><label for="rent_frequency">Frequency</label><select id="rent_frequency" name="rent_frequency"><?= View::options(Lease::frequencyOptions(), $v('rent_frequency', 'monthly')) ?></select></div>
        <div class="field"><label for="deposit_amount">Security deposit</label><input type="number" id="deposit_amount" name="deposit_amount" min="0" step="0.01" value="<?= View::escape($v('deposit_amount', '0')) ?>"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="late_fee_type">Late fee</label><select id="late_fee_type" name="late_fee_type"><?= View::options(Lease::lateFeeOptions(), $v('late_fee_type', 'none')) ?></select></div>
        <div class="field"><label for="late_fee_value">Late fee value</label><input type="number" id="late_fee_value" name="late_fee_value" min="0" step="0.01" value="<?= View::escape($v('late_fee_value', '0')) ?>">
            <span class="hint">Amount, or % of the unpaid balance. Charged once per invoice after a 5-day grace period.</span></div>
    </div>
    <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="5000"><?= View::escape($v('notes')) ?></textarea></div>
    <p class="muted small">Leases are saved as drafts. Activating a lease marks the unit occupied, builds the rent schedule and records the deposit.</p>
    <button type="submit" class="btn">Save draft</button>
    <a class="btn btn-secondary" href="<?= View::url($lease ? '/leases/' . (int) $lease['id'] : '/leases') ?>">Cancel</a>
</form>
</div>
