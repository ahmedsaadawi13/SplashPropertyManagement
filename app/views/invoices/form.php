<?php
// FILE: /app/views/invoices/form.php
$descs = (array) View::old('item_description', array(''));
$amts = (array) View::old('item_amount', array(''));
$accts = (array) View::old('item_account', array('4000'));
?>
<h1>New invoice</h1>
<p class="muted">Use this for one-off charges (repairs, utilities, fees). Regular rent is invoiced automatically from the rent schedule.</p>
<div class="card">
<form method="post" action="<?= View::url('/invoices') ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="lease_id">Lease</label><select id="lease_id" name="lease_id" required><?= View::options($leases, View::old('lease_id', $presetLease), '- choose -') ?></select></div>
        <div class="field"><label for="issue_date">Issue date</label><input type="date" id="issue_date" name="issue_date" value="<?= View::escape(View::old('issue_date', $today)) ?>" required></div>
        <div class="field"><label for="due_date">Due date</label><input type="date" id="due_date" name="due_date" value="<?= View::escape(View::old('due_date', DateTimeHelper::addDays($today, 14))) ?>" required></div>
    </div>
    <h3>Line items</h3>
    <div class="table-wrap"><table class="line-items">
        <thead><tr><th>Description</th><th>Amount</th><th>Income account</th></tr></thead>
        <tbody id="items">
        <?php foreach ($descs as $i => $d): ?>
            <tr>
                <td><input type="text" name="item_description[]" value="<?= View::escape($d) ?>" maxlength="255"></td>
                <td><input type="number" name="item_amount[]" min="0.01" step="0.01" value="<?= View::escape(isset($amts[$i]) ? $amts[$i] : '') ?>"></td>
                <td><select name="item_account[]"><?= View::options($accounts, isset($accts[$i]) ? $accts[$i] : '4000') ?></select></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td class="right">Total</td><td id="items-total">0.00</td><td></td></tr></tfoot>
    </table></div>
    <p><button type="button" class="btn btn-secondary btn-sm" data-add-row="items">Add line</button></p>
    <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="2000"><?= View::escape(View::old('notes')) ?></textarea></div>
    <div class="field"><label class="checkbox"><input type="checkbox" name="issue_now" value="1" checked> Issue now and notify the tenant (otherwise saved as draft)</label></div>
    <button type="submit" class="btn">Create invoice</button>
    <a class="btn btn-secondary" href="<?= View::url('/invoices') ?>">Cancel</a>
</form>
</div>
