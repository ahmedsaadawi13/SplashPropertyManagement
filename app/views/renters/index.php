<?php
// FILE: /app/views/renters/index.php
View::partial('page_header', array('heading' => 'Tenants', 'subtitle' => 'People and companies renting your units.',
    'actions' => Auth::hasRole(array('tenant_admin', 'property_manager')) ? array(array('/renters/create', 'New tenant')) : array()));
?>
<form method="get" class="filters">
    <div class="field"><input type="search" name="q" placeholder="Search name, email or phone" value="<?= View::escape($search) ?>"></div>
    <button class="btn btn-secondary" type="submit">Search</button>
</form>
<div class="card">
<?php if (!$renters): ?><p class="empty">No tenants found.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th class="num">Active leases</th><th>Portal</th></tr></thead>
        <tbody>
        <?php foreach ($renters as $r): ?>
            <tr>
                <td><a href="<?= View::url('/renters/' . (int) $r['id']) ?>"><?= View::escape($r['primary_contact_name']) ?></a></td>
                <td><?= View::escape($r['email']) ?></td>
                <td><?= View::escape($r['phone']) ?></td>
                <td class="num"><?= (int) $r['active_leases'] ?></td>
                <td><?= $r['tenant_portal_user_id'] ? View::badge('active') : '<span class="muted">-</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?= $paginator->render() ?>
<?php endif; ?>
</div>
