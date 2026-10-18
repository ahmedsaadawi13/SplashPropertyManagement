<?php
// FILE: /app/views/owners/form.php
$o = $owner ?: array();
$v = function ($key, $default = '') use ($o) {
    return View::old($key, isset($o[$key]) ? $o[$key] : $default);
};
$action = $owner ? '/owners/' . (int) $owner['id'] : '/owners';
?>
<h1><?= View::escape($title) ?></h1>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= View::escape($v('name')) ?>" required maxlength="200"></div>
        <div class="field"><label for="type">Type</label><select id="type" name="type"><?= View::options(array('individual' => 'Individual', 'company' => 'Company'), $v('type', 'individual')) ?></select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= View::escape($v('email')) ?>" maxlength="190"></div>
        <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= View::escape($v('phone')) ?>" maxlength="50"></div>
        <div class="field"><label for="tax_id">Tax ID</label><input type="text" id="tax_id" name="tax_id" value="<?= View::escape($v('tax_id')) ?>" maxlength="50"></div>
        <div class="field"><label for="management_fee_percent">Management fee %</label><input type="number" id="management_fee_percent" name="management_fee_percent" min="0" max="100" step="0.01" value="<?= View::escape($v('management_fee_percent', '8.00')) ?>" required></div>
    </div>
    <div class="field"><label for="address">Address</label><textarea id="address" name="address" maxlength="1000"><?= View::escape($v('address')) ?></textarea></div>
    <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="5000"><?= View::escape($v('notes')) ?></textarea></div>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= View::url($owner ? '/owners/' . (int) $owner['id'] : '/owners') ?>">Cancel</a>
</form>
</div>
