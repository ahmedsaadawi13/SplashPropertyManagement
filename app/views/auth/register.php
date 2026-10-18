<?php
// FILE: /app/views/auth/register.php
$planOptions = array();
foreach ($plans as $p) {
    $planOptions[$p['id']] = $p['name'] . ' - ' . MoneyHelper::format($p['price']) . '/' . ($p['billing_cycle'] === 'yearly' ? 'yr' : 'mo')
        . ' (' . $p['max_properties'] . ' properties, ' . $p['max_units'] . ' units)';
}
$zones = timezone_identifiers_list();
?>
<div class="card">
    <h2><?= View::escape($title) ?></h2>
    <form method="post" action="<?= View::url('/register') ?>" class="stack">
        <?= CSRF::field() ?>
        <div class="field"><label for="company_name">Company name</label>
            <input type="text" id="company_name" name="company_name" value="<?= View::escape(View::old('company_name')) ?>" required maxlength="200"></div>
        <div class="form-row">
            <div class="field"><label for="timezone">Timezone</label>
                <select id="timezone" name="timezone"><?= View::options(array_combine($zones, $zones), View::old('timezone', 'UTC')) ?></select></div>
            <div class="field"><label for="default_currency">Currency</label>
                <select id="default_currency" name="default_currency"><?= View::options(MoneyHelper::currencies(), View::old('default_currency', 'USD')) ?></select></div>
        </div>
        <div class="field"><label for="plan_id">Plan</label>
            <select id="plan_id" name="plan_id"><?= View::options($planOptions, View::old('plan_id')) ?></select></div>
        <div class="field"><label for="name">Your name</label>
            <input type="text" id="name" name="name" value="<?= View::escape(View::old('name')) ?>" required maxlength="100"></div>
        <div class="field"><label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= View::escape(View::old('email')) ?>" required maxlength="190"></div>
        <div class="form-row">
            <div class="field"><label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                <span class="hint">At least 8 characters with letters and numbers.</span></div>
            <div class="field"><label for="password_confirm">Confirm password</label>
                <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
        </div>
        <button type="submit" class="btn">Create account</button>
    </form>
    <p class="small">Already have an account? <a href="<?= View::url('/login') ?>">Log in</a></p>
</div>
