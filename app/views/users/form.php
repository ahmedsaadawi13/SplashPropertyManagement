<?php
// FILE: /app/views/users/form.php
$u = $user ?: array();
$v = function ($key, $default = '') use ($u) {
    return View::old($key, isset($u[$key]) ? $u[$key] : $default);
};
$isPortal = $user && in_array($user['role'], array('tenant_user', 'owner_user'), true);
$action = $user ? '/users/' . (int) $user['id'] : '/users';
?>
<h1><?= View::escape($title) ?></h1>
<div class="card">
<form method="post" action="<?= View::url($action) ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= View::escape($v('name')) ?>" required maxlength="100"></div>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= View::escape($v('email')) ?>" required maxlength="190"></div>
        <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= View::escape($v('phone')) ?>" maxlength="50"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="role">Role</label>
            <?php if ($isPortal): ?><input type="text" value="<?= View::escape(View::label($user['role'])) ?>" disabled>
            <?php else: ?><select id="role" name="role"><?= View::options(User::roleOptions(), $v('role', 'property_manager')) ?></select><?php endif; ?></div>
        <div class="field"><label for="password"><?= $user ? 'New password (leave blank to keep)' : 'Password' ?></label>
            <input type="password" id="password" name="password" autocomplete="new-password"<?= $user ? '' : ' required' ?>>
            <span class="hint">At least 8 characters with letters and numbers.</span></div>
    </div>
    <?php if ($user): ?>
        <div class="field"><label class="checkbox"><input type="checkbox" name="is_active" value="1"<?= $v('is_active', 1) ? ' checked' : '' ?>> Active (inactive users cannot log in)</label></div>
    <?php endif; ?>
    <button type="submit" class="btn">Save</button>
    <a class="btn btn-secondary" href="<?= View::url('/users') ?>">Cancel</a>
</form>
</div>
