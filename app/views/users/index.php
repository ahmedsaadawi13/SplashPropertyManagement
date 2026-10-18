<?php
// FILE: /app/views/users/index.php
$staffCount = 0;
foreach ($users as $u) {
    if ($u['is_active'] && !in_array($u['role'], array('tenant_user', 'owner_user'), true)) {
        $staffCount++;
    }
}
View::partial('page_header', array('heading' => 'Users',
    'subtitle' => $staffCount . ' of ' . ($subscription ? (int) $subscription['max_users'] : 0) . ' staff seats used. Portal users do not count towards the limit.',
    'actions' => array(array('/users/create', 'New user'))));
?>
<div class="card table-wrap">
<table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= View::escape($u['name']) ?></td>
            <td><?= View::escape($u['email']) ?></td>
            <td><?= View::escape(View::label($u['role'])) ?></td>
            <td><?= View::badge($u['is_active'] ? 'active' : 'canceled') ?></td>
            <td><?= $u['last_login_at'] ? View::datetime($u['last_login_at']) : '-' ?></td>
            <td><a class="btn btn-sm btn-secondary" href="<?= View::url('/users/' . (int) $u['id'] . '/edit') ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
