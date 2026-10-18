<?php
// FILE: /app/views/partials/flash.php
foreach (array('success', 'error') as $type):
    $message = Session::flash($type);
    if ($message): ?>
    <div class="alert alert-<?= $type ?>" role="alert"><?= View::escape($message) ?></div>
<?php endif; endforeach; ?>
