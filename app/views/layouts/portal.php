<?php
// FILE: /app/views/layouts/portal.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::escape($title ?? 'Tenant Portal - SplashProperty') ?></title>
    <?= CSRF::meta() ?>
    <link rel="stylesheet" href="<?= View::asset('assets/css/style.css') ?>">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo">SplashProperty - Tenant Portal</h1>
            <nav class="nav">
                <a href="<?= View::url('/portal/tenant/dashboard') ?>">Dashboard</a>
                <a href="<?= View::url('/portal/tenant/leases') ?>">My Leases</a>
                <a href="<?= View::url('/portal/tenant/payments') ?>">Payments</a>
                <a href="<?= View::url('/portal/tenant/maintenance') ?>">Maintenance</a>
                <a href="<?= View::url('/logout') ?>">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <?php if (Session::hasFlash('success')): ?>
                <div class="alert alert-success"><?= View::escape(Session::flash('success')) ?></div>
            <?php endif; ?>

            <?php if (Session::hasFlash('error')): ?>
                <div class="alert alert-error"><?= View::escape(Session::flash('error')) ?></div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> SplashProperty. All rights reserved.</p>
        </div>
    </footer>

    <script src="<?= View::asset('assets/js/main.js') ?>"></script>
</body>
</html>
