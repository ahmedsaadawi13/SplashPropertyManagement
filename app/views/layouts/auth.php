<?php
// FILE: /app/views/layouts/auth.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::escape(isset($title) ? $title . ' - ' : '') ?>SplashProperty</title>
    <link rel="stylesheet" href="<?= View::asset('assets/css/style.css') ?>">
</head>
<body class="auth-body">
<main class="auth-container">
    <h1 class="auth-brand">SplashProperty</h1>
    <?php View::partial('flash'); ?>
    <?= $content ?>
</main>
</body>
</html>
