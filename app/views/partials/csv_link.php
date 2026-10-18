<?php
// FILE: /app/views/partials/csv_link.php
$query = $_GET;
$query['export'] = 'csv';
?>
<a class="btn btn-secondary" href="<?= View::escape(View::url(Request::uri()) . '?' . http_build_query($query)) ?>">Export CSV</a>
