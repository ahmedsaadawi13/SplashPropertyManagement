<?php
// FILE: /app/views/reports/index.php
$reports = array(
    array('/reports/rent-roll', 'Rent roll', 'Every unit with its tenant, lease term, rent and open balance on a given date.'),
    array('/reports/aged-receivables', 'Aged receivables', 'Unpaid balances by tenant and lease, bucketed 0-30, 31-60, 61-90 and 90+ days.'),
    array('/reports/income-expense', 'Income & expense', 'Income versus expenses per property for a period (accrual basis, from the ledger).'),
    array('/reports/occupancy', 'Occupancy', 'Occupied, vacant and reserved units with occupancy and vacancy rates per property.'),
);
if (Auth::hasRole(array('tenant_admin', 'accountant'))) {
    $reports[] = array('/reports/owner-statements', 'Owner statements', 'Rent collected, maintenance and management fees per owner; generate statements.');
}
?>
<h1>Reports</h1>
<div class="grid">
    <?php foreach ($reports as $r): ?>
        <div class="card"><h2><a href="<?= View::url($r[0]) ?>"><?= View::escape($r[1]) ?></a></h2><p class="muted"><?= View::escape($r[2]) ?></p></div>
    <?php endforeach; ?>
</div>
