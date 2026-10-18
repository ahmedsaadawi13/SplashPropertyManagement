<?php
// FILE: /app/views/vendors/index.php
View::partial('page_header', array('heading' => 'Vendors', 'actions' => $canManage ? array(array('/vendors/create', 'New vendor')) : array()));
?>
<div class="card">
<?php if (!$vendors): ?><p class="empty">No vendors yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Type</th><th>Contact</th><th>Email</th><th>Phone</th><?php if ($canManage): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($vendors as $v): ?>
            <tr>
                <td><?= View::escape($v['name']) ?></td>
                <td><?= View::escape($v['vendor_type']) ?></td>
                <td><?= View::escape($v['contact_name']) ?></td>
                <td><?= View::escape($v['email']) ?></td>
                <td><?= View::escape($v['phone']) ?></td>
                <?php if ($canManage): ?>
                <td class="right nowrap"><a class="btn btn-sm btn-secondary" href="<?= View::url('/vendors/' . (int) $v['id'] . '/edit') ?>">Edit</a>
                    <?php if (Auth::hasRole('tenant_admin')): View::partial('post_button', array('url' => '/vendors/' . (int) $v['id'] . '/delete', 'label' => 'Delete', 'class' => 'btn-sm btn-danger', 'confirm' => 'Delete this vendor?')); endif; ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</div>
