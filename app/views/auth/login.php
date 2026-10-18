<?php
// FILE: /app/views/auth/login.php
?>
<div class="card">
    <h2><?= View::escape($title) ?></h2>
    <form method="post" action="<?= View::url('/login') ?>" class="stack">
        <?= CSRF::field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= View::escape(View::old('email')) ?>" required autofocus autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn">Log in</button>
    </form>
    <?php if (!$portal): ?>
        <p class="small">New company? <a href="<?= View::url('/register') ?>">Start a free trial</a></p>
    <?php endif; ?>
    <?php if (env('APP_ENV', 'production') !== 'production'): ?>
        <div class="demo-box">
            <strong>Demo accounts</strong> (password <code>password</code>)<br>
            <code>admin@demo.com</code> tenant admin &middot; <code>manager@demo.com</code> property manager<br>
            <code>accountant@demo.com</code> &middot; <code>maintenance@demo.com</code><br>
            <code>tenant@demo.com</code> tenant portal &middot; <code>owner@demo.com</code> owner portal<br>
            <code>platform@splash.com</code> platform admin
        </div>
    <?php endif; ?>
</div>
