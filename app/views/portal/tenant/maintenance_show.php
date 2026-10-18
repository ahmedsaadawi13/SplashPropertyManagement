<?php
// FILE: /app/views/portal/tenant/maintenance_show.php
$m = $request;
?>
<p><a href="<?= View::url('/portal/tenant/maintenance') ?>">&larr; All requests</a></p>
<h1><?= View::escape($m['title']) ?> <?= View::badge($m['status']) ?></h1>
<div class="card">
    <p class="muted"><?= View::escape(View::label($m['category'])) ?> &middot; <?= View::badge($m['priority']) ?> &middot; submitted <?= View::datetime($m['created_at']) ?></p>
    <p><?= nl2br(View::escape($m['description'])) ?></p>
</div>
<div class="card">
    <h2>Updates</h2>
    <?php if (!$comments): ?><p class="empty">No replies yet. We will post updates here.</p><?php endif; ?>
    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <div class="meta"><?= View::escape($c['user_role'] === 'tenant_user' ? 'You' : ($c['user_name'] ?: 'Management')) ?> &middot; <?= View::datetime($c['created_at']) ?></div>
            <?= nl2br(View::escape($c['comment'])) ?>
        </div>
    <?php endforeach; ?>
    <?php if (!in_array($m['status'], array('closed', 'canceled'), true)): ?>
    <form method="post" action="<?= View::url('/portal/tenant/maintenance/' . (int) $m['id'] . '/comments') ?>" class="stack">
        <?= CSRF::field() ?>
        <div class="field"><label for="comment">Reply</label><textarea id="comment" name="comment" required maxlength="5000"></textarea></div>
        <button type="submit" class="btn">Send</button>
    </form>
    <?php endif; ?>
</div>
