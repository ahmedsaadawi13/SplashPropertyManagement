<?php
// FILE: /app/views/properties/index.php
?>
<div class="page-header">
    <h1>Properties</h1>
    <a href="<?= View::url('/properties/create') ?>" class="btn btn-primary">Add New Property</a>
</div>

<?php if (empty($properties)): ?>
    <div class="empty-state">
        <p>No properties found. Create your first property to get started.</p>
    </div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Type</th>
                <th>Address</th>
                <th>Units</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($properties as $property): ?>
                <tr>
                    <td><?= View::escape($property['name']) ?></td>
                    <td><?= View::escape(ucfirst($property['type'])) ?></td>
                    <td><?= View::escape($property['city']) ?>, <?= View::escape($property['state']) ?></td>
                    <td>-</td>
                    <td><?= $property['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td>
                        <a href="<?= View::url("/properties/{$property['id']}") ?>">View</a> |
                        <a href="<?= View::url("/properties/{$property['id']}/edit") ?>">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?= $paginator->render(View::url('/properties')) ?>
<?php endif; ?>
