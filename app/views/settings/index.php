<?php
// FILE: /app/views/settings/index.php
$t = $tenant;
$v = function ($key) use ($t) {
    return View::old($key, $t[$key]);
};
$zones = timezone_identifiers_list();
?>
<h1>Company settings</h1>
<div class="card">
<form method="post" action="<?= View::url('/settings') ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="company_name">Company name</label><input type="text" id="company_name" name="company_name" value="<?= View::escape($v('company_name')) ?>" required maxlength="200"></div>
        <div class="field"><label for="contact_name">Contact name</label><input type="text" id="contact_name" name="contact_name" value="<?= View::escape($v('contact_name')) ?>" maxlength="100"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= View::escape($v('email')) ?>" maxlength="190"></div>
        <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= View::escape($v('phone')) ?>" maxlength="50"></div>
    </div>
    <div class="field"><label for="address">Address</label><textarea id="address" name="address" maxlength="1000"><?= View::escape($v('address')) ?></textarea></div>
    <div class="form-row">
        <div class="field"><label for="timezone">Timezone</label><select id="timezone" name="timezone"><?= View::options(array_combine($zones, $zones), $v('timezone')) ?></select>
            <span class="hint">All times are stored in UTC and shown in this timezone.</span></div>
        <div class="field"><label for="default_currency">Default currency</label><select id="default_currency" name="default_currency"><?= View::options(MoneyHelper::currencies(), $v('default_currency')) ?></select></div>
    </div>
    <button type="submit" class="btn">Save settings</button>
</form>
</div>
