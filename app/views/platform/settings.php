<?php
// FILE: /app/views/platform/settings.php
?>
<h1>Platform settings</h1>
<div class="card">
<form method="post" action="<?= View::url('/platform/settings') ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="trial_days">Trial length (days)</label><input type="number" id="trial_days" name="trial_days" min="0" max="365" value="<?= View::escape(isset($settings['trial_days']) ? $settings['trial_days'] : 14) ?>" required></div>
        <div class="field"><label for="support_email">Support email</label><input type="email" id="support_email" name="support_email" value="<?= View::escape(isset($settings['support_email']) ? $settings['support_email'] : '') ?>" required></div>
    </div>
    <button type="submit" class="btn">Save</button>
</form>
</div>
