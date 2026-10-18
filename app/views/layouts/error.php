<?php
// FILE: /app/views/layouts/error.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::escape(isset($title) ? $title : 'Error') ?> - SplashProperty</title>
    <link rel="stylesheet" href="<?= View::asset('assets/css/style.css') ?>">
</head>
<body class="auth-body">
<main class="auth-container"><?= $content ?></main>
</body>
</html>
