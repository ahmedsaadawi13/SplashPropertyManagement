<?php
// FILE: /app/views/units/form.php
$u = $unit ?: array();
$v = function ($key, $default = '') use ($u) {
    return View::old($key, isset($u[$key]) ? $u[$key] : $default);
};
$action = $unit ? '/units/' . (int) $unit['id'] : '/properties/' . (int) $property['id'] . '/units';
$statuses = Unit::statusOptions();
if (!$unit || $unit['status'] !== 'occupied') {
    unset($statuses['occupied']);
}
?>
<h1><?= View::escape($title) ?></h1>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="unit_number">Unit number</label><input type="text" id="unit_number" name="unit_number" value="<?= View::escape($v('unit_number')) ?>" required maxlength="50"></div>
        <div class="field"><label for="unit_type">Type</label><select id="unit_type" name="unit_type"><?= View::options(Unit::typeOptions(), $v('unit_type', 'apartment')) ?></select></div>
        <div class="field"><label for="building_id">Building</label><select id="building_id" name="building_id"><?= View::options($buildings, $v('building_id'), '- none -') ?></select></div>
        <div class="field"><label for="status">Status</label><select id="status" name="status"><?= View::options($statuses, $v('status', 'vacant')) ?></select>
            <span class="hint">Occupied is set automatically by an active lease.</span></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="bedrooms">Bedrooms</label><input type="number" id="bedrooms" name="bedrooms" min="0" max="50" value="<?= View::escape($v('bedrooms', 0)) ?>"></div>
        <div class="field"><label for="bathrooms">Bathrooms</label><input type="number" id="bathrooms" name="bathrooms" min="0" max="50" step="0.5" value="<?= View::escape($v('bathrooms', 1)) ?>"></div>
        <div class="field"><label for="area_sq_m">Area (m&sup2;)</label><input type="number" id="area_sq_m" name="area_sq_m" min="0" step="0.01" value="<?= View::escape($v('area_sq_m')) ?>"></div>
        <div class="field"><label for="floor">Floor</label><input type="number" id="floor" name="floor" value="<?= View::escape($v('floor')) ?>"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="market_rent_amount">Market rent</label><input type="number" id="market_rent_amount" name="market_rent_amount" min="0" step="0.01" value="<?= View::escape($v('market_rent_amount')) ?>"></div>
        <div class="field"><label for="market_rent_currency">Currency</label><select id="market_rent_currency" name="market_rent_currency"><?= View::options(MoneyHelper::currencies(), $v('market_rent_currency', Auth::currency())) ?></select></div>
    </div>
    <div class="field"><label class="checkbox"><input type="checkbox" name="is_active" value="1"<?= $v('is_active', 1) ? ' checked' : '' ?>> Active</label></div>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= View::url($unit ? '/units/' . (int) $unit['id'] : '/properties/' . (int) $property['id']) ?>">Cancel</a>
</form>
</div>
