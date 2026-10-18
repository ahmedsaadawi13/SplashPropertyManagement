<?php
// FILE: /app/views/settings/api_keys.php
?>
<h1>API keys</h1>
<?php if (!$apiEnabled): ?>
    <div class="alert alert-warning">API access is not included in your current plan. <a href="<?= View::url('/settings/billing') ?>">See plans</a></div>
<?php endif; ?>
<?php if ($newKey): ?>
    <div class="alert alert-info"><strong>Your new API key:</strong><br><code><?= View::escape($newKey) ?></code><br>Copy it now. Only a hash is stored, so it cannot be shown again.</div>
<?php endif; ?>
<div class="card">
    <p>Send the key in the <code>X-API-KEY</code> header. Limit: <?= (int) config('api_rate_limit_per_minute') ?> requests per minute.
        API calls this month: <strong><?= (int) $usage['api_calls_this_month'] ?></strong>.</p>
    <div class="table-wrap"><table>
        <thead><tr><th>Label</th><th>Key</th><th>Created</th><th>Last used</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($keys as $k): ?>
            <tr>
                <td><?= View::escape($k['label']) ?></td>
                <td><code><?= View::escape($k['key_prefix']) ?>&hellip;</code></td>
                <td><?= View::datetime($k['created_at']) ?></td>
                <td><?= $k['last_used_at'] ? View::datetime($k['last_used_at']) : '-' ?></td>
                <td><?= View::badge($k['is_active'] ? 'active' : 'canceled') ?></td>
                <td><?php if ($k['is_active']): View::partial('post_button', array('url' => '/settings/api-keys/' . (int) $k['id'] . '/revoke', 'label' => 'Revoke', 'class' => 'btn-sm btn-danger', 'confirm' => 'Revoke this key? Integrations using it will stop working.')); endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$keys): ?><tr><td colspan="6" class="empty">No keys yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php if ($apiEnabled): ?>
    <form method="post" action="<?= View::url('/settings/api-keys') ?>" class="filters">
        <?= CSRF::field() ?>
        <div class="field"><label for="label">Label</label><input type="text" id="label" name="label" required maxlength="100" placeholder="e.g. Website integration"></div>
        <button type="submit" class="btn">Create key</button>
    </form>
    <?php endif; ?>
</div>
