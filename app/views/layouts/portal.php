<?php
// FILE: /app/views/layouts/portal.php
$role = Auth::role();
$unread = 0;
if (Auth::tenantId()) {
    $notificationModel = new Notification();
    $unread = $notificationModel->unreadCount(Auth::id());
}
$links = $role === 'owner_user'
    ? array('/portal/owner/dashboard' => 'Dashboard', '/portal/owner/statements' => 'Statements')
    : array('/portal/tenant/dashboard' => 'Home', '/portal/tenant/leases' => 'My leases', '/portal/tenant/payments' => 'Payments', '/portal/tenant/maintenance' => 'Maintenance');
$uri = Request::uri();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::escape(isset($title) ? $title . ' - ' : '') ?>SplashProperty</title>
    <?= CSRF::meta() ?>
    <link rel="stylesheet" href="<?= View::asset('assets/css/style.css') ?>">
</head>
<body class="portal">
<header class="topbar">
    <a class="brand" href="<?= View::url('/') ?>">SplashProperty</a>
    <span class="company"><?= View::escape(Session::get('company_name')) ?> &middot; <?= $role === 'owner_user' ? 'Owner portal' : 'Tenant portal' ?></span>
    <div class="topbar-right">
        <a class="notif" href="<?= View::url('/notifications') ?>">Notifications<?php if ($unread): ?> <span class="count"><?= (int) $unread ?></span><?php endif; ?></a>
        <a href="<?= View::url('/account/password') ?>"><?= View::escape(Session::get('name')) ?></a>
        <form method="post" action="<?= View::url('/logout') ?>" class="inline"><?= CSRF::field() ?><button class="link" type="submit">Log out</button></form>
    </div>
</header>
<nav class="portal-nav">
    <?php foreach ($links as $path => $label): ?>
        <a href="<?= View::url($path) ?>"<?= strpos($uri, $path) === 0 ? ' class="active"' : '' ?>><?= View::escape($label) ?></a>
    <?php endforeach; ?>
</nav>
<main class="content narrow">
    <?php View::partial('flash'); ?>
    <?= $content ?>
</main>
<script src="<?= View::asset('assets/js/main.js') ?>"></script>
</body>
</html>
