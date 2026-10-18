<?php
// FILE: /app/views/errors/error.php
?>
<div class="card error-page">
    <p class="error-code"><?= (int) $code ?></p>
    <h2><?= View::escape($title) ?></h2>
    <p><?= View::escape($message) ?></p>
    <p><a class="btn" href="<?= View::url('/') ?>">Go to start page</a></p>
</div>
