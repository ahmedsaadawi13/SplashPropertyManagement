<?php
// FILE: /app/views/renters/form.php
$r = $renter ?: array();
$v = function ($key) use ($r) {
    return View::old($key, isset($r[$key]) ? $r[$key] : '');
};
$action = $renter ? '/renters/' . (int) $renter['id'] : '/renters';
?>
<h1><?= View::escape($title) ?></h1>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="field"><label for="primary_contact_name">Name</label><input type="text" id="primary_contact_name" name="primary_contact_name" value="<?= View::escape($v('primary_contact_name')) ?>" required maxlength="150"></div>
    <div class="form-row">
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= View::escape($v('email')) ?>" maxlength="190"></div>
        <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= View::escape($v('phone')) ?>" maxlength="50"></div>
        <div class="field"><label for="national_id_or_passport">National ID / passport</label><input type="text" id="national_id_or_passport" name="national_id_or_passport" value="<?= View::escape($v('national_id_or_passport')) ?>" maxlength="100"></div>
    </div>
    <div class="field"><label for="address">Address</label><textarea id="address" name="address" maxlength="1000"><?= View::escape($v('address')) ?></textarea></div>
    <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="5000"><?= View::escape($v('notes')) ?></textarea></div>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= View::url($renter ? '/renters/' . (int) $renter['id'] : '/renters') ?>">Cancel</a>
</form>
</div>
