<?php
// FILE: /app/views/vendors/form.php
$r = $vendor ?: array();
$v = function ($key) use ($r) {
    return View::old($key, isset($r[$key]) ? $r[$key] : '');
};
$action = $vendor ? '/vendors/' . (int) $vendor['id'] : '/vendors';
?>
<h1><?= View::escape($title) ?></h1>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= View::escape($v('name')) ?>" required maxlength="200"></div>
        <div class="field"><label for="vendor_type">Type</label><input type="text" id="vendor_type" name="vendor_type" value="<?= View::escape($v('vendor_type')) ?>" maxlength="100" placeholder="plumbing, electrical..."></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="contact_name">Contact name</label><input type="text" id="contact_name" name="contact_name" value="<?= View::escape($v('contact_name')) ?>" maxlength="100"></div>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= View::escape($v('email')) ?>" maxlength="190"></div>
        <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= View::escape($v('phone')) ?>" maxlength="50"></div>
    </div>
    <div class="field"><label for="address">Address</label><textarea id="address" name="address" maxlength="1000"><?= View::escape($v('address')) ?></textarea></div>
    <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="5000"><?= View::escape($v('notes')) ?></textarea></div>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= View::url('/vendors') ?>">Cancel</a>
</form>
</div>
