<?php
// FILE: /tests/test_maintenance_flow.php
require __DIR__ . '/bootstrap.php';

echo "Maintenance requests and work orders\n";
resetTestDatabase();
Auth::actAsTenant(1);
$model = new MaintenanceRequest();
$wo = new WorkOrder();

$id = $model->createRequest(array('property_id' => 1, 'unit_id' => 2, 'category' => 'hvac', 'priority' => 'high',
    'title' => 'No heating', 'description' => 'Radiators are cold.', 'requested_via' => 'phone'));
$row = $model->find($id);
check($row && $row['status'] === 'new', 'Request created with status new');
check((int) scalar('SELECT maintenance_requests_this_month FROM tenant_usage WHERE tenant_id = 1') >= 1, 'Monthly maintenance counter incremented');
check((int) scalar("SELECT COUNT(*) FROM notifications WHERE type = 'maintenance_new' AND message LIKE '%No heating%'") >= 1, 'Managers notified of new request');

$model->addComment($id, 3, 'Technician booked for tomorrow.', false);
$model->addComment($id, 3, 'Boiler is under warranty.', true);
check(count($model->comments($id, true)) === 2, 'Staff see all comments');
check(count($model->comments($id, false)) === 1, 'Internal notes are hidden from tenants');

$woId = $wo->save(null, array('maintenance_request_id' => $id, 'vendor_id' => 1, 'assigned_to_user_id' => 5, 'scheduled_date' => gmdate('Y-m-d'),
    'labor_cost' => '150.00', 'materials_cost' => '49.99', 'status' => 'open', 'currency' => 'USD'));
check(scalar('SELECT total_cost FROM work_orders WHERE id = ?', array($woId)) == 199.99, 'Work order total = labor + materials');
check(!GlTransaction::isPosted(1, 'work_order', $woId), 'Open work order is not expensed');
check(count($wo->assignedTo(5)) === 2, 'Work order appears in the assignee queue');

$wo->save($woId, array('vendor_id' => 1, 'assigned_to_user_id' => 5, 'scheduled_date' => gmdate('Y-m-d'), 'completed_date' => null,
    'labor_cost' => '150.00', 'materials_cost' => '49.99', 'status' => 'completed', 'notes' => 'Replaced valve'));
check(scalar('SELECT completed_date FROM work_orders WHERE id = ?', array($woId)) === gmdate('Y-m-d'), 'Completion date defaults to today');
check(scalar("SELECT debit_amount FROM gl_transactions WHERE source_type = 'work_order' AND source_id = ? AND account_code = '5000'", array($woId)) == 199.99,
    'Completed work order expensed to Repairs & Maintenance');
$wo->save($woId, array('vendor_id' => 1, 'assigned_to_user_id' => 5, 'scheduled_date' => null, 'completed_date' => gmdate('Y-m-d'),
    'labor_cost' => '150.00', 'materials_cost' => '49.99', 'status' => 'billed', 'notes' => null));
check((int) scalar("SELECT COUNT(*) FROM gl_transactions WHERE source_type = 'work_order' AND source_id = ?", array($woId)) === 2, 'Work order cost is posted only once');

$model->changeStatus($id, 'completed');
$row = $model->find($id);
check($row['status'] === 'completed' && $row['closed_at'] !== null, 'Completing a request sets closed_at');
$model->changeStatus($id, 'in_progress');
check($model->find($id)['closed_at'] === null, 'Reopening clears closed_at');

$report = new Report();
$ie = $report->incomeExpense(gmdate('Y-01-01', strtotime('-1 year')), gmdate('Y-m-d'), null);
$sunset = array_values(array_filter($ie, function ($r) { return (int) $r['id'] === 1; }))[0];
check(MoneyHelper::compare($sunset['expenses'], '199.99') === 0, 'Income & expense report picks up the work order cost');

db()->exec('UPDATE plans SET max_maintenance_requests_per_month = 1 WHERE id = 2');
Tenant::clearCache();
expectException(function () use ($model) {
    $model->createRequest(array('property_id' => 1, 'category' => 'general', 'priority' => 'low', 'title' => 'Over quota', 'description' => 'x', 'requested_via' => 'internal'));
}, 'DomainException', 'Monthly maintenance quota blocks new requests');

$other = createOtherTenant();
check($model->find($id) === null, 'Other tenant cannot see the request');
check(count($wo->assignedTo(5)) === 0, 'Other tenant cannot see the work order queue');

finish('test_maintenance_flow');
