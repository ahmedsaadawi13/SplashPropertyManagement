<?php
// FILE: /tests/test_lease_and_rent_schedule.php
require __DIR__ . '/bootstrap.php';

echo "Lease lifecycle and rent schedule generation\n";
resetTestDatabase();
Auth::actAsTenant(1);

// --- Pure schedule maths --------------------------------------------------
$base = array('rent_amount' => '1000.00', 'billing_day_of_month' => 5, 'rent_frequency' => 'monthly');

$rows = Lease::buildSchedule($base + array('start_date' => '2025-01-01', 'end_date' => '2025-12-31'));
check(count($rows) === 12, 'Monthly 12-month lease has 12 periods');
check($rows[0]['due_date'] === '2025-01-05' && $rows[11]['due_date'] === '2025-12-05', 'Due dates fall on the billing day');
check($rows[1]['period_start_date'] === '2025-02-01' && $rows[1]['period_end_date'] === '2025-02-28', 'February period ends on the 28th');
check(MoneyHelper::sum(array_map(function ($r) { return $r['amount_due']; }, $rows)) === '12000.00', 'Total rent equals 12 x monthly rent');

$rows = Lease::buildSchedule($base + array('start_date' => '2025-01-31', 'end_date' => '2025-04-30'));
check($rows[1]['period_start_date'] === '2025-02-28' && $rows[2]['period_start_date'] === '2025-03-31', 'Month-end start dates are clamped, not overflowed');
check($rows[0]['due_date'] === '2025-01-31', 'Due date never precedes the period start');

$rows = Lease::buildSchedule($base + array('start_date' => '2025-01-01', 'end_date' => '2025-02-14'));
check(count($rows) === 2 && $rows[1]['period_end_date'] === '2025-02-14', 'Lease ending mid-period gets a short final period');
check($rows[1]['amount_due'] === '500.00', 'Final partial period is prorated by days (14/28)');

$rows = Lease::buildSchedule(array('rent_amount' => '3000.00', 'billing_day_of_month' => 1, 'rent_frequency' => 'quarterly', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31'));
check(count($rows) === 4 && $rows[3]['period_start_date'] === '2025-10-01', 'Quarterly lease has 4 periods');
$rows = Lease::buildSchedule(array('rent_amount' => '12000.00', 'billing_day_of_month' => 1, 'rent_frequency' => 'yearly', 'start_date' => '2025-01-01', 'end_date' => '2026-12-31'));
check(count($rows) === 2, 'Two-year yearly lease has 2 periods');

// --- Activation -------------------------------------------------------------
$lease = new Lease();
$unit = new Unit();
$start = DateTimeHelper::startOfMonth(gmdate('Y-m-d'));
$end = DateTimeHelper::addDays(DateTimeHelper::addMonths($start, 6), -1);
$id = $lease->create(array('property_id' => 1, 'unit_id' => 2, 'tenant_renter_id' => 2, 'lease_number' => $lease->nextNumber(),
    'start_date' => $start, 'end_date' => $end, 'rent_amount' => '1450.00', 'rent_currency' => 'USD', 'rent_frequency' => 'monthly',
    'deposit_amount' => '1450.00', 'deposit_currency' => 'USD', 'billing_day_of_month' => 1, 'status' => 'draft',
    'late_fee_type' => 'fixed', 'late_fee_value' => '25.00'));
check($lease->find($id)['lease_number'] === 'LSE-000003', 'Lease numbers are sequential per tenant');

$lease->activate($id);
check($lease->find($id)['status'] === 'active', 'Draft lease activated');
check($unit->find(2)['status'] === 'occupied', 'Unit marked occupied on activation');
check((int) scalar('SELECT COUNT(*) FROM rent_schedules WHERE lease_id = ?', array($id)) === 6, 'Six schedule rows generated');
check((int) scalar("SELECT COUNT(*) FROM lease_deposits WHERE lease_id = ? AND status = 'held'", array($id)) === 1, 'Deposit recorded as held');
check(scalar("SELECT SUM(credit_amount) FROM gl_transactions WHERE source_type = 'deposit' AND lease_id = ? AND account_code = '2000'", array($id)) == 1450, 'Deposit posted to Security Deposits Held');

expectException(function () use ($lease, $id) { $lease->activate($id); }, 'DomainException', 'Activating twice is rejected');

$dup = $lease->create(array('property_id' => 1, 'unit_id' => 2, 'tenant_renter_id' => 1, 'lease_number' => $lease->nextNumber(),
    'start_date' => $start, 'end_date' => $end, 'rent_amount' => '1.00', 'rent_currency' => 'USD', 'rent_frequency' => 'monthly',
    'deposit_amount' => 0, 'deposit_currency' => 'USD', 'billing_day_of_month' => 1, 'status' => 'draft', 'late_fee_type' => 'none', 'late_fee_value' => 0));
expectException(function () use ($lease, $dup) { $lease->activate($dup); }, 'DomainException', 'Second active lease on the same unit is rejected');

// --- Termination & expiry ------------------------------------------------------
$termDate = DateTimeHelper::addMonths($start, 2);
$lease->terminate($id, $termDate);
$row = $lease->find($id);
check($row['status'] === 'terminated' && $row['termination_date'] === $termDate, 'Lease terminated with date');
check($unit->find(2)['status'] === 'vacant', 'Unit vacant after termination');
check((int) scalar("SELECT COUNT(*) FROM rent_schedules WHERE lease_id = ? AND status = 'written_off'", array($id)) === 3, 'Future uninvoiced periods written off');
expectException(function () use ($lease, $id) { $lease->terminate($id, gmdate('Y-m-d')); }, 'DomainException', 'Cannot terminate a non-active lease');

$lease->refundDeposit($id, scalar('SELECT id FROM lease_deposits WHERE lease_id = ?', array($id)), gmdate('Y-m-d'));
check(scalar('SELECT status FROM lease_deposits WHERE lease_id = ?', array($id)) === 'refunded', 'Deposit refunded');

db()->exec("UPDATE leases SET end_date = DATE_SUB(UTC_DATE(), INTERVAL 1 DAY), start_date = DATE_SUB(UTC_DATE(), INTERVAL 13 MONTH) WHERE id = 2");
check($lease->expireEnded(gmdate('Y-m-d')) === 1, 'Ended active lease is expired by the daily job');
check($lease->find(2)['status'] === 'expired' && $unit->find(4)['status'] === 'vacant', 'Expired lease frees its unit');

check(scalar('SELECT SUM(debit_amount) - SUM(credit_amount) FROM gl_transactions') == 0, 'Ledger still balanced');

finish('test_lease_and_rent_schedule');
