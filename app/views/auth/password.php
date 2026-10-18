<?php
// FILE: /app/views/auth/password.php
?>
<h1>Change password</h1>
<div class="card receipt">
    <form method="post" action="<?= View::url('/account/password') ?>" class="stack">
        <?= CSRF::field() ?>
        <div class="field"><label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
        <div class="field"><label for="password">New password</label>
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <span class="hint">At least 8 characters with letters and numbers.</span></div>
        <div class="field"><label for="password_confirm">Confirm new password</label>
            <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
        <button type="submit" class="btn">Update password</button>
    </form>
</div>
