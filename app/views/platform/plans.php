<?php
// FILE: /app/views/platform/plans.php
$rows = $plans;
$rows[] = null;
?>
<h1>Plans</h1>
<?php foreach ($rows as $p):
    $enabled = $p ? Plan::features($p) : array(); ?>
    <form method="post" action="<?= View::url('/platform/plans') ?>" class="card stack">
        <?= CSRF::field() ?>
        <h2><?= $p ? View::escape($p['name']) : 'New plan' ?></h2>
        <?php if ($p): ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><?php endif; ?>
        <div class="form-row">
            <div class="field"><label>Name</label><input type="text" name="name" value="<?= View::escape($p ? $p['name'] : '') ?>" required maxlength="100"></div>
            <div class="field"><label>Price (USD)</label><input type="number" name="price" min="0" step="0.01" value="<?= View::escape($p ? $p['price'] : '0') ?>" required></div>
            <div class="field"><label>Billing cycle</label><select name="billing_cycle"><?= View::options(array('monthly' => 'Monthly', 'yearly' => 'Yearly'), $p ? $p['billing_cycle'] : 'monthly') ?></select></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Max properties</label><input type="number" name="max_properties" min="0" value="<?= (int) ($p ? $p['max_properties'] : 5) ?>" required></div>
            <div class="field"><label>Max units</label><input type="number" name="max_units" min="0" value="<?= (int) ($p ? $p['max_units'] : 50) ?>" required></div>
            <div class="field"><label>Max staff users</label><input type="number" name="max_users" min="1" value="<?= (int) ($p ? $p['max_users'] : 5) ?>" required></div>
            <div class="field"><label>Storage (MB)</label><input type="number" name="max_storage_mb" min="0" value="<?= (int) ($p ? $p['max_storage_bytes'] / 1048576 : 1024) ?>" required></div>
            <div class="field"><label>Maintenance / month</label><input type="number" name="max_maintenance_requests_per_month" min="0" value="<?= (int) ($p ? $p['max_maintenance_requests_per_month'] : 50) ?>" required></div>
        </div>
        <div class="field">
            <?php foreach ($features as $f): ?>
                <label class="checkbox"><input type="checkbox" name="features[]" value="<?= View::escape($f) ?>"<?= !empty($enabled[$f]) ? ' checked' : '' ?>> <?= View::escape(View::label($f)) ?></label>
            <?php endforeach; ?>
        </div>
        <div class="field"><label class="checkbox"><input type="checkbox" name="is_active" value="1"<?= !$p || $p['is_active'] ? ' checked' : '' ?>> Available for new sign-ups</label></div>
        <button type="submit" class="btn"><?= $p ? 'Save plan' : 'Create plan' ?></button>
    </form>
<?php endforeach; ?>
