<?php
// FILE: /tests/test_invoice_payment_flow.php
require __DIR__ . '/bootstrap.php';

echo "Invoices, payments, late fees and the ledger\n";
resetTestDatabase();
Auth::actAsTenant(1);
$invoice = new Invoice();
$lease = new Lease();
$today = gmdate('Y-m-d');

$before = $lease->balance(1);
check($before['total_invoiced'] === '6000.00' && $before['total_paid'] === '3500.00' && $before['balance'] === '2500.00',
    'Lease balance = invoiced - paid with no join double counting');

$created = $invoice->generateDue($today, 40);
check($created === 2, 'Billing run invoices the next due period of each active lease');
check($invoice->generateDue($today, 40) === 0, 'Billing run is idempotent');

$openId = (int) scalar("SELECT id FROM invoices WHERE lease_id = 1 AND status = 'issued' ORDER BY due_date LIMIT 1");
$total = scalar('SELECT total_amount FROM invoices WHERE id = ?', array($openId));

expectException(function () use ($openId) { PaymentHelper::recordPayment(1, $openId, '-5', 'cash', 'NEG', gmdate('Y-m-d')); }, 'DomainException', 'Negative payment rejected');
expectException(function () use ($openId) { PaymentHelper::recordPayment(1, $openId, '999999', 'cash', 'BIG', gmdate('Y-m-d')); }, 'DomainException', 'Overpayment rejected');
expectException(function () use ($openId) { PaymentHelper::recordPayment(1, $openId, '10', 'bitcoin', 'X', gmdate('Y-m-d')); }, 'DomainException', 'Unknown payment method rejected');

$p1 = PaymentHelper::recordPayment(1, $openId, '400.00', 'check', 'CHK-1', $today);
check(scalar('SELECT status FROM invoices WHERE id = ?', array($openId)) === 'partially_paid', 'Partial payment marks invoice partially paid');
$p2 = PaymentHelper::recordPayment(1, $openId, MoneyHelper::subtract($total, '400.00'), 'bank_transfer', 'TRF-1', $today);
check(scalar('SELECT status FROM invoices WHERE id = ?', array($openId)) === 'paid', 'Remaining payment marks invoice paid');
check(scalar('SELECT amount_paid FROM invoices WHERE id = ?', array($openId)) == $total, 'amount_paid equals total');
check((int) scalar('SELECT COUNT(*) FROM payment_applications WHERE invoice_id = ?', array($openId)) === 2, 'Each payment has an application row');
check(scalar('SELECT rs.status FROM rent_schedules rs JOIN invoices i ON i.rent_schedule_id = rs.id WHERE i.id = ?', array($openId)) === 'paid', 'Rent schedule row marked paid');
expectException(function () use ($openId) { PaymentHelper::recordPayment(1, $openId, '1', 'cash', 'LATE', gmdate('Y-m-d')); }, 'DomainException', 'Paid invoice no longer accepts payments');

$online = (int) scalar("SELECT id FROM invoices WHERE lease_id = 2 AND status = 'issued' ORDER BY due_date LIMIT 1");
expectException(function () use ($online) { PaymentHelper::payInvoiceOnline(1, $online, '100', '4000000000000002'); }, 'DomainException', 'Declined card raises an error');
check(scalar('SELECT amount_paid FROM invoices WHERE id = ?', array($online)) == 0, 'Declined card records nothing');
PaymentHelper::payInvoiceOnline(1, $online, '100.00', '4242 4242 4242 4242');
check(scalar('SELECT amount_paid FROM invoices WHERE id = ?', array($online)) == 100, 'Simulated online payment applied');
$log = file_get_contents(STORAGE_PATH . '/logs/payments_log.txt');
check(strpos($log, '4242424242424242') === false && strpos($log, '"card_last4":"4242"') !== false, 'Payment log stores only the last 4 card digits');

// Late fees: lease 2 has an overdue unpaid invoice from last month and a 5% late fee.
$fees = $invoice->applyLateFees($today, 5);
check($fees >= 1, 'Late fee invoice created for overdue rent');
check($invoice->applyLateFees($today, 5) === 0, 'Late fees are charged only once per invoice');
$fee = db()->query("SELECT f.total_amount, o.total_amount - o.amount_paid AS bal FROM invoices f JOIN invoices o ON o.id = f.late_fee_for_invoice_id
                    WHERE o.lease_id = 2 ORDER BY f.id LIMIT 1")->fetch();
check($fee && MoneyHelper::compare($fee['total_amount'], MoneyHelper::percentage($fee['bal'] + 0, 5)) === 0, 'Percentage late fee = 5% of the unpaid balance');
check(scalar("SELECT rs.status FROM rent_schedules rs JOIN invoices i ON i.rent_schedule_id = rs.id WHERE i.lease_id = 2 ORDER BY rs.due_date LIMIT 1") === 'overdue', 'Overdue schedule rows are flagged');

// Manual invoice: draft, issue, cancel.
$manual = $invoice->createWithItems(array('lease_id' => 1, 'property_id' => 1, 'unit_id' => 1, 'tenant_renter_id' => 1,
    'issue_date' => $today, 'due_date' => $today, 'currency' => 'USD'),
    array(array('description' => 'Key replacement', 'amount' => '35.00', 'account_code' => '4200'),
          array('description' => 'Cleaning', 'amount' => '65.50', 'account_code' => '4200')), false);
check(scalar('SELECT total_amount FROM invoices WHERE id = ?', array($manual)) == 100.50, 'Manual invoice total = sum of line items');
check(!GlTransaction::isPosted(1, 'invoice', $manual), 'Draft invoice is not posted to the ledger');
$invoice->issue($manual, false);
check(GlTransaction::isPosted(1, 'invoice', $manual), 'Issued invoice is posted to the ledger');
expectException(function () use ($invoice, $manual) { $invoice->issue($manual); }, 'DomainException', 'Issuing twice is rejected');
$invoice->cancel($manual);
check(scalar('SELECT status FROM invoices WHERE id = ?', array($manual)) === 'canceled', 'Unpaid invoice canceled');
check(scalar("SELECT SUM(debit_amount) - SUM(credit_amount) FROM gl_transactions WHERE source_id = ? AND source_type IN ('invoice','invoice_void') AND account_code = '1100'", array($manual)) == 0,
    'Cancellation reverses the receivable');
expectException(function () use ($invoice, $openId) { $invoice->cancel($openId); }, 'DomainException', 'Paid invoices cannot be canceled');

check(scalar('SELECT SUM(debit_amount) - SUM(credit_amount) FROM gl_transactions') == 0, 'Ledger balanced after all postings');
$ar = scalar("SELECT SUM(debit_amount) - SUM(credit_amount) FROM gl_transactions WHERE tenant_id = 1 AND account_code = '1100'");
$open = scalar("SELECT SUM(total_amount - amount_paid) FROM invoices WHERE tenant_id = 1 AND status IN ('issued','partially_paid')");
check(MoneyHelper::compare($ar, $open) === 0, 'Accounts receivable in the ledger equals open invoice balances');

$report = new Report();
$aging = $report->agedReceivables($today, null);
$agingTotal = MoneyHelper::sum(array_map(function ($r) { return $r['total']; }, $aging));
check(MoneyHelper::compare($agingTotal, $open) === 0, 'Aged receivables total matches open balances');

finish('test_invoice_payment_flow');
