<?php
// FILE: /app/views/owners/index.php
View::partial('page_header', array('heading' => 'Owners', 'actions' => Auth::hasRole('tenant_admin') ? array(array('/owners/create', 'New owner')) : array()));
?>
<div class="card">
<?php if (!$owners): ?><p class="empty">No owners yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Name</th><th>Type</th><th>Email</th><th>Phone</th><th class="num">Properties</th><th class="num">Mgmt fee</th><th>Portal</th></tr></thead>
        <tbody>
        <?php foreach ($owners as $o): ?>
            <tr>
                <td><a href="<?= View::url('/owners/' . (int) $o['id']) ?>"><?= View::escape($o['name']) ?></a></td>
                <td><?= View::escape(View::label($o['type'])) ?></td>
                <td><?= View::escape($o['email']) ?></td>
                <td><?= View::escape($o['phone']) ?></td>
                <td class="num"><?= (int) $o['property_count'] ?></td>
                <td class="num"><?= View::escape((float) $o['management_fee_percent']) ?>%</td>
                <td><?= $o['portal_user_id'] ? View::badge('active') : '<span class="muted">-</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</div>
