<?php
// FILE: /app/views/layouts/default.php
$role = Auth::role();
$isPlatform = $role === 'platform_admin';
$readOnly = false;
$unread = 0;
if (!$isPlatform && Auth::tenantId()) {
    $tenantModel = new Tenant();
    $readOnly = $tenantModel->isReadOnly(Auth::tenantId());
    $notificationModel = new Notification();
    $unread = $notificationModel->unreadCount(Auth::id());
}
$uri = Request::uri();
$nav = function ($path, $label, $roles = null) use ($role, $uri) {
    if ($roles !== null && !in_array($role, $roles, true)) {
        return '';
    }
    $active = ($uri === $path || ($path !== '/dashboard' && strpos($uri, $path . '/') === 0)) ? ' class="active"' : '';
    return '<li><a' . $active . ' href="' . View::url($path) . '">' . View::escape($label) . '</a></li>';
};
$office = array('tenant_admin', 'property_manager', 'accountant');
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
<body>
<header class="topbar">
    <button class="nav-toggle" type="button" data-toggle="sidebar" aria-label="Menu">&#9776;</button>
    <a class="brand" href="<?= View::url('/') ?>">SplashProperty</a>
    <span class="company"><?= View::escape($isPlatform ? 'Platform administration' : Session::get('company_name')) ?></span>
    <div class="topbar-right">
        <?php if (!$isPlatform): ?>
            <a class="notif" href="<?= View::url('/notifications') ?>">Notifications<?php if ($unread): ?> <span class="count"><?= (int) $unread ?></span><?php endif; ?></a>
        <?php endif; ?>
        <a href="<?= View::url('/account/password') ?>"><?= View::escape(Session::get('name')) ?></a>
        <form method="post" action="<?= View::url('/logout') ?>" class="inline"><?= CSRF::field() ?><button class="link" type="submit">Log out</button></form>
    </div>
</header>
<div class="shell">
    <nav class="sidebar" id="sidebar">
        <ul>
        <?php if ($isPlatform): ?>
            <?= $nav('/platform', 'Tenants') ?>
            <?= $nav('/platform/plans', 'Plans') ?>
            <?= $nav('/platform/settings', 'Settings') ?>
        <?php else: ?>
            <?= $nav('/dashboard', 'Dashboard') ?>
            <?= $nav('/properties', 'Properties', $office) ?>
            <?= $nav('/renters', 'Tenants', $office) ?>
            <?= $nav('/owners', 'Owners', $office) ?>
            <?= $nav('/leases', 'Leases', $office) ?>
            <?= $nav('/invoices', 'Invoices', $office) ?>
            <?= $nav('/payments', 'Payments', $office) ?>
            <?= $nav('/maintenance', 'Maintenance') ?>
            <?= $nav('/vendors', 'Vendors', $office) ?>
            <?= $nav('/reports', 'Reports', $office) ?>
            <?php if (in_array($role, array('tenant_admin', 'accountant'), true)): ?><li class="nav-heading">Account</li><?php endif; ?>
            <?= $nav('/users', 'Users', array('tenant_admin')) ?>
            <?= $nav('/settings', 'Company', array('tenant_admin')) ?>
            <?= $nav('/settings/api-keys', 'API keys', array('tenant_admin')) ?>
            <?= $nav('/settings/billing', 'Billing', array('tenant_admin', 'accountant')) ?>
            <?= $nav('/settings/activity', 'Activity log', array('tenant_admin')) ?>
        <?php endif; ?>
        </ul>
    </nav>
    <main class="content">
        <?php if ($readOnly): ?>
            <div class="alert alert-warning">Your subscription is not active, so the account is read-only. <a href="<?= View::url('/settings/billing') ?>">Go to billing</a></div>
        <?php endif; ?>
        <?php View::partial('flash'); ?>
        <?= $content ?>
    </main>
</div>
<script src="<?= View::asset('assets/js/main.js') ?>"></script>
</body>
</html>
