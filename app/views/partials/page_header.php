<?php
// FILE: /app/views/partials/page_header.php
// $heading, optional $actions: [ [url, label, class], ... ], optional $subtitle
?>
<div class="page-header">
    <div>
        <h1><?= View::escape($heading) ?></h1>
        <?php if (!empty($subtitle)): ?><p class="muted"><?= View::escape($subtitle) ?></p><?php endif; ?>
    </div>
    <?php if (!empty($actions)): ?>
        <div class="actions">
            <?php foreach ($actions as $a): ?>
                <a class="btn <?= isset($a[2]) ? View::escape($a[2]) : '' ?>" href="<?= View::url($a[0]) ?>"><?= View::escape($a[1]) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
