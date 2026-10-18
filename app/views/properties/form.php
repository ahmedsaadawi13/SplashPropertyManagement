<?php
// FILE: /app/views/properties/form.php
$p = $property ?: array();
$v = function ($key, $default = '') use ($p) {
    return View::old($key, isset($p[$key]) ? $p[$key] : $default);
};
$action = $property ? '/properties/' . (int) $property['id'] : '/properties';
$zones = timezone_identifiers_list();
?>
<h1><?= View::escape($title) ?></h1>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= View::escape($v('name')) ?>" required maxlength="200"></div>
        <div class="field"><label for="code">Code</label><input type="text" id="code" name="code" value="<?= View::escape($v('code')) ?>" maxlength="50"></div>
        <div class="field"><label for="type">Type</label><select id="type" name="type"><?= View::options(Property::typeOptions(), $v('type', 'residential')) ?></select></div>
    </div>
    <div class="field"><label for="address_line1">Address line 1</label><input type="text" id="address_line1" name="address_line1" value="<?= View::escape($v('address_line1')) ?>" required maxlength="255"></div>
    <div class="field"><label for="address_line2">Address line 2</label><input type="text" id="address_line2" name="address_line2" value="<?= View::escape($v('address_line2')) ?>" maxlength="255"></div>
    <div class="form-row">
        <div class="field"><label for="city">City</label><input type="text" id="city" name="city" value="<?= View::escape($v('city')) ?>" required maxlength="100"></div>
        <div class="field"><label for="state">State / region</label><input type="text" id="state" name="state" value="<?= View::escape($v('state')) ?>" maxlength="100"></div>
        <div class="field"><label for="postal_code">Postal code</label><input type="text" id="postal_code" name="postal_code" value="<?= View::escape($v('postal_code')) ?>" maxlength="20"></div>
        <div class="field"><label for="country">Country</label><input type="text" id="country" name="country" value="<?= View::escape($v('country', 'USA')) ?>" required maxlength="100"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="timezone">Timezone</label><select id="timezone" name="timezone"><?= View::options(array_combine($zones, $zones), $v('timezone', Auth::timezone())) ?></select></div>
        <div class="field"><label for="manager_user_id">Property manager</label>
            <select id="manager_user_id" name="manager_user_id"<?= Auth::role() === 'property_manager' ? ' disabled' : '' ?>><?= View::options($managers, $v('manager_user_id'), '- none -') ?></select></div>
        <div class="field"><label for="owner_entity_id">Primary owner</label><select id="owner_entity_id" name="owner_entity_id"><?= View::options($owners, $v('owner_entity_id'), '- none -') ?></select></div>
    </div>
    <div class="field"><label class="checkbox"><input type="checkbox" name="is_active" value="1"<?= $v('is_active', 1) ? ' checked' : '' ?>> Active</label></div>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= View::url($property ? '/properties/' . (int) $property['id'] : '/properties') ?>">Cancel</a>
</form>
</div>
