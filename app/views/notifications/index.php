<?php
// FILE: /app/views/notifications/index.php
?>
<div class="page-header">
    <h1>Notifications</h1>
    <div class="actions"><?php View::partial('post_button', array('url' => '/notifications/read-all', 'label' => 'Mark all as read', 'class' => 'btn-secondary')); ?></div>
</div>
<div class="card">
<?php if (!$notifications): ?><p class="empty">No notifications.</p><?php endif; ?>
<?php foreach ($notifications as $n): ?>
    <div class="comment<?= $n['is_read'] ? '' : ' internal' ?>">
        <div class="meta"><?= View::datetime($n['created_at']) ?> &middot; <?= View::escape(View::label($n['type'])) ?></div>
        <strong><?= View::escape($n['title']) ?></strong><br><?= View::escape($n['message']) ?>
        <?php if (!$n['is_read']): ?> <?php View::partial('post_button', array('url' => '/notifications/' . (int) $n['id'] . '/read', 'label' => 'Mark read', 'class' => 'btn-sm btn-secondary')); ?><?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
