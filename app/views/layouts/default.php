<?php
// FILE: /app/views/layouts/default.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::escape($title ?? 'SplashProperty') ?></title>
    <?= CSRF::meta() ?>
    <link rel="stylesheet" href="<?= View::asset('assets/css/style.css') ?>">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo">SplashProperty</h1>
            <nav class="nav">
                <a href="<?= View::url('/dashboard') ?>">Dashboard</a>
                <a href="<?= View::url('/properties') ?>">Properties</a>
                <a href="<?= View::url('/leases') ?>">Leases</a>
                <span>Welcome, <?= View::escape(Session::get('name')) ?></span>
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
