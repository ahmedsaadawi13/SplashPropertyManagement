<?php
// FILE: /app/views/partials/post_button.php
// $url, $label, optional $class, optional $confirm (confirmation prompt)
?>
<form method="post" action="<?= View::url($url) ?>" class="inline"<?= !empty($confirm) ? ' data-confirm="' . View::escape($confirm) . '"' : '' ?>>
    <?= CSRF::field() ?>
    <button type="submit" class="btn <?= isset($class) ? View::escape($class) : '' ?>"><?= View::escape($label) ?></button>
</form>
