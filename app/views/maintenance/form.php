<?php
// FILE: /app/views/maintenance/form.php
?>
<h1>New maintenance request</h1>
<div class="card">
<form method="post" action="<?= View::url('/maintenance') ?>" class="stack">
    <?= CSRF::field() ?>
    <div class="form-row">
        <div class="field"><label for="property_id">Property</label><select id="property_id" name="property_id" required><?= View::options($propertyOptions, View::old('property_id'), '- choose -') ?></select></div>
        <div class="field"><label for="unit_id">Unit (optional)</label><select id="unit_id" name="unit_id"><?= View::options($units, View::old('unit_id'), '- common area -') ?></select>
            <span class="hint">The unit must belong to the selected property.</span></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="category">Category</label><select id="category" name="category"><?= View::options(MaintenanceRequest::categoryOptions(), View::old('category', 'general')) ?></select></div>
        <div class="field"><label for="priority">Priority</label><select id="priority" name="priority"><?= View::options(MaintenanceRequest::priorityOptions(), View::old('priority', 'normal')) ?></select></div>
        <div class="field"><label for="requested_via">Received via</label><select id="requested_via" name="requested_via"><?= View::options(array('internal' => 'Internal', 'phone' => 'Phone', 'email' => 'Email'), View::old('requested_via', 'internal')) ?></select></div>
    </div>
    <div class="field"><label for="title">Title</label><input type="text" id="title" name="title" value="<?= View::escape(View::old('title')) ?>" required maxlength="255"></div>
    <div class="field"><label for="description">Description</label><textarea id="description" name="description" required maxlength="5000"><?= View::escape(View::old('description')) ?></textarea></div>
    <button type="submit" class="btn">Create request</button>
    <a class="btn btn-secondary" href="<?= View::url('/maintenance') ?>">Cancel</a>
</form>
</div>
