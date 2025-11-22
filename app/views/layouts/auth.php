<?php
// FILE: /app/views/layouts/auth.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::escape($title ?? 'Login - SplashProperty') ?></title>
    <?= CSRF::meta() ?>
    <link rel="stylesheet" href="<?= View::asset('assets/css/style.css') ?>">
</head>
<body class="auth-body">
    <div class="auth-container">
        <?php if (Session::hasFlash('success')): ?>
            <div class="alert alert-success"><?= View::escape(Session::flash('success')) ?></div>
        <?php endif; ?>

        <?php if (Session::hasFlash('error')): ?>
            <div class="alert alert-error"><?= View::escape(Session::flash('error')) ?></div>
        <?php endif; ?>

        <?= $content ?>
    </div>
</body>
</html>
