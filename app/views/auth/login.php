<?php
// FILE: /app/views/auth/login.php
?>
<div class="auth-box">
    <h2>Login to SplashProperty</h2>

    <form method="POST" action="<?= View::url('/login') ?>">
        <?= CSRF::field() ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn btn-primary">Login</button>
    </form>

    <p class="auth-link">
        Don't have an account? <a href="<?= View::url('/register') ?>">Register here</a>
    </p>

    <div class="demo-credentials">
        <h4>Demo Credentials:</h4>
        <p>Admin: admin@demo.com / password</p>
        <p>Tenant Portal: tenant@demo.com / password</p>
    </div>
</div>
