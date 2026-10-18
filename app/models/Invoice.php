<?php
// FILE: /app/models/Invoice.php
// Rent invoices. Issuing posts Dr Accounts Receivable / Cr income; payments are in PaymentHelper.

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $fillable = array('lease_id', 'rent_schedule_id', 'late_fee_for_invoice_id', 'property_id', 'unit_id', 'tenant_renter_id',
        'invoice_number', 'issue_date', 'due_date', 'total_amount', 'amount_paid', 'currency', 'status', 'notes');

    public static function statusOptions()
    {
        return array('draft' => 'Draft', 'issued' => 'Issued', 'partially_paid' => 'Partially paid', 'paid' => 'Paid', 'canceled' => 'Canceled');
    }

    public function listFiltered($filters, $scope, $limit, $offset)
    {
        list($sql, $params) = $this->filterSql($filters, $scope);
        return $this->query("SELECT i.*, p.name AS property_name, u.unit_number, r.primary_contact_name AS renter_name $sql
                             ORDER BY i.due_date DESC, i.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $params)->fetchAll();
    }

    public function countFiltered($filters, $scope)
    {
        list($sql, $params) = $this->filterSql($filters, $scope);
        return (int) $this->query("SELECT COUNT(*) $sql", $params)->fetchColumn();
    }

    private function filterSql($filters, $scope)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'FROM invoices i JOIN properties p ON p.id = i.property_id JOIN units u ON u.id = i.unit_id
                JOIN tenant_renters r ON r.id = i.tenant_renter_id WHERE i.tenant_id = :t';
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'overdue') {
                $sql .= " AND i.status IN ('issued','partially_paid') AND i.due_date < UTC_DATE()";
            } else {
                $sql .= ' AND i.status = :status';
                $params[':status'] = $filters['status'];
            }
        }
        if (!empty($filters['property_id'])) {
            $sql .= ' AND i.property_id = :pid';
            $params[':pid'] = (int) $filters['property_id'];
        }
        if (!empty($filters['lease_id'])) {
            $sql .= ' AND i.lease_id = :lid';
            $params[':lid'] = (int) $filters['lease_id'];
        }
        if (!empty($filters['tenant_renter_id'])) {
            $sql .= ' AND i.tenant_renter_id = :rid';
            $params[':rid'] = (int) $filters['tenant_renter_id'];
        }
        if ($scope !== null) {
            $sql .= $scope ? ' AND i.property_id IN (' . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
        }
        return array($sql, $params);
    }

    public function detail($id)
    {
        $stmt = $this->query('SELECT i.*, p.name AS property_name, p.address_line1, p.city, u.unit_number, l.lease_number,
                                     r.primary_contact_name AS renter_name, r.email AS renter_email, r.address AS renter_address
                              FROM invoices i
                              JOIN properties p ON p.id = i.property_id
                              JOIN units u ON u.id = i.unit_id
                              JOIN tenant_renters r ON r.id = i.tenant_renter_id
                              LEFT JOIN leases l ON l.id = i.lease_id
                              WHERE i.id = :id AND i.tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return $stmt->fetch() ?: null;
    }

    public function items($invoiceId)
    {
        return $this->query('SELECT * FROM invoice_items WHERE invoice_id = :i AND tenant_id = :t ORDER BY id',
            array(':i' => $invoiceId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function payments($invoiceId)
    {
        return $this->query('SELECT p.*, pa.amount_applied FROM payment_applications pa JOIN payments_lease p ON p.id = pa.payment_id
                             WHERE pa.invoice_id = :i AND pa.tenant_id = :t ORDER BY p.payment_date, p.id',
            array(':i' => $invoiceId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function nextNumber()
    {
        $stmt = $this->query("SELECT MAX(CAST(SUBSTRING(invoice_number, 5) AS UNSIGNED)) FROM invoices WHERE tenant_id = :t AND invoice_number LIKE 'INV-%'",
            array(':t' => $this->tenantId()));
        return 'INV-' . str_pad((string) ((int) $stmt->fetchColumn() + 1), 6, '0', STR_PAD_LEFT);
    }

    // Creates an invoice with line items. $items: [['description','amount','account_code'], ...]
    public function createWithItems($header, $items, $issue)
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        return $db->transaction(function () use ($header, $items, $issue, $tenantId) {
            $total = MoneyHelper::sum(array_map(function ($i) { return $i['amount']; }, $items));
            if (MoneyHelper::toCents($total) <= 0) {
                throw new DomainException('Invoice total must be greater than zero.');
            }
            $header['invoice_number'] = $this->nextNumber();
            $header['total_amount'] = $total;
            $header['amount_paid'] = '0.00';
            $header['status'] = 'draft';
            $id = $this->create($header);

            $stmt = $this->db->prepare('INSERT INTO invoice_items (tenant_id, invoice_id, description, amount, currency, account_code, created_at, updated_at)
                                        VALUES (:t, :i, :d, :a, :c, :acct, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            foreach ($items as $item) {
                $stmt->execute(array(':t' => $tenantId, ':i' => $id, ':d' => mb_substr($item['description'], 0, 255),
                    ':a' => MoneyHelper::fromCents(MoneyHelper::toCents($item['amount'])), ':c' => $header['currency'], ':acct' => $item['account_code']));
            }
            if ($issue) {
                $this->issue($id, false);
            }
            ActivityLog::record($tenantId, Auth::id(), 'invoice', $id, 'created', 'Invoice ' . $header['invoice_number'] . ' created');
            return $id;
        });
    }

    // draft -> issued; posts each line item to its income account.
    public function issue($id, $notify = true)
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        $invoice = $db->transaction(function () use ($id, $tenantId) {
            $invoice = $this->query('SELECT * FROM invoices WHERE id = :id AND tenant_id = :t FOR UPDATE', array(':id' => $id, ':t' => $tenantId))->fetch();
            if (!$invoice || $invoice['status'] !== 'draft') {
                throw new DomainException('Only draft invoices can be issued.');
            }
            $this->update($id, array('status' => 'issued'));
            $ctx = array('property_id' => $invoice['property_id'], 'unit_id' => $invoice['unit_id'], 'lease_id' => $invoice['lease_id']);
            foreach ($this->items($id) as $item) {
                GlTransaction::post($tenantId, $invoice['issue_date'], 'Invoice ' . $invoice['invoice_number'] . ': ' . $item['description'],
                    ChartOfAccount::RECEIVABLE, $item['account_code'] ?: ChartOfAccount::RENT_INCOME, $item['amount'], $ctx, 'invoice', $id);
            }
            return $invoice;
        });
        ActivityLog::record($tenantId, Auth::id(), 'invoice', $id, 'status_changed', 'Invoice ' . $invoice['invoice_number'] . ' issued');
        if ($notify) {
            NotificationHelper::invoiceIssued($tenantId, $id);
        }
    }

    // Only unpaid invoices can be canceled; issued ones get their ledger entries reversed.
    public function cancel($id)
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        $invoice = $db->transaction(function () use ($id, $tenantId) {
            $invoice = $this->query('SELECT * FROM invoices WHERE id = :id AND tenant_id = :t FOR UPDATE', array(':id' => $id, ':t' => $tenantId))->fetch();
            if (!$invoice || !in_array($invoice['status'], array('draft', 'issued'), true) || MoneyHelper::toCents($invoice['amount_paid']) > 0) {
                throw new DomainException('Only draft or unpaid issued invoices can be canceled.');
            }
            if ($invoice['status'] === 'issued') {
                GlTransaction::reverse($tenantId, 'invoice', $id, gmdate('Y-m-d'), 'Void invoice ' . $invoice['invoice_number']);
            }
            // rent_schedule_id is unique, so detach it to allow the period to be re-invoiced.
            $this->query('UPDATE invoices SET status = \'canceled\', rent_schedule_id = NULL, updated_at = UTC_TIMESTAMP() WHERE id = :id AND tenant_id = :t',
                array(':id' => $id, ':t' => $tenantId));
            if ($invoice['rent_schedule_id']) {
                $this->query('UPDATE rent_schedules SET status = \'pending\', updated_at = UTC_TIMESTAMP() WHERE id = :id AND tenant_id = :t',
                    array(':id' => $invoice['rent_schedule_id'], ':t' => $tenantId));
            }
            return $invoice;
        });
        ActivityLog::record($tenantId, Auth::id(), 'invoice', $id, 'status_changed', 'Invoice ' . $invoice['invoice_number'] . ' canceled');
    }

    // Creates and issues invoices for rent schedule rows due within $leadDays of $asOf.
    // Idempotent: the unique key on rent_schedule_id prevents double-billing a period.
    public function generateDue($asOf, $leadDays)
    {
        $tenantId = $this->tenantId();
        $until = DateTimeHelper::addDays($asOf, $leadDays);
        $rows = $this->query("SELECT rs.*, l.property_id, l.unit_id, l.tenant_renter_id FROM rent_schedules rs
                              JOIN leases l ON l.id = rs.lease_id
                              LEFT JOIN invoices i ON i.rent_schedule_id = rs.id
                              WHERE rs.tenant_id = :t AND l.status = 'active' AND rs.status IN ('pending','overdue')
                                AND rs.due_date <= :until AND i.id IS NULL
                              ORDER BY rs.due_date", array(':t' => $tenantId, ':until' => $until))->fetchAll();
        $created = 0;
        foreach ($rows as $rs) {
            $issueDate = $asOf < $rs['due_date'] ? $asOf : $rs['due_date'];
            $label = 'Rent ' . DateTimeHelper::formatDate($rs['period_start_date']) . ' - ' . DateTimeHelper::formatDate($rs['period_end_date']);
            $id = $this->createWithItems(array(
                'lease_id' => $rs['lease_id'], 'rent_schedule_id' => $rs['id'], 'property_id' => $rs['property_id'], 'unit_id' => $rs['unit_id'],
                'tenant_renter_id' => $rs['tenant_renter_id'], 'issue_date' => $issueDate, 'due_date' => $rs['due_date'], 'currency' => $rs['currency'],
            ), array(array('description' => $label, 'amount' => $rs['amount_due'], 'account_code' => ChartOfAccount::RENT_INCOME)), true);
            NotificationHelper::invoiceIssued($tenantId, $id);
            $created++;
        }
        return $created;
    }

    // Marks schedules overdue and charges one late-fee invoice per overdue rent invoice.
    public function applyLateFees($asOf, $graceDays = 5)
    {
        $tenantId = $this->tenantId();
        $this->query("UPDATE rent_schedules rs JOIN invoices i ON i.rent_schedule_id = rs.id
                      SET rs.status = 'overdue', rs.updated_at = UTC_TIMESTAMP()
                      WHERE rs.tenant_id = :t AND i.status IN ('issued','partially_paid') AND i.due_date < :d AND rs.status IN ('pending','partially_paid')",
            array(':t' => $tenantId, ':d' => $asOf));

        $cutoff = DateTimeHelper::addDays($asOf, -1 * $graceDays);
        $rows = $this->query("SELECT i.*, l.late_fee_type, l.late_fee_value FROM invoices i
                              JOIN leases l ON l.id = i.lease_id
                              LEFT JOIN invoices fee ON fee.late_fee_for_invoice_id = i.id
                              WHERE i.tenant_id = :t AND i.status IN ('issued','partially_paid') AND i.due_date < :cutoff
                                AND i.rent_schedule_id IS NOT NULL AND l.late_fee_type <> 'none' AND l.late_fee_value > 0 AND fee.id IS NULL",
            array(':t' => $tenantId, ':cutoff' => $cutoff))->fetchAll();
        $created = 0;
        foreach ($rows as $inv) {
            $balance = MoneyHelper::subtract($inv['total_amount'], $inv['amount_paid']);
            $fee = $inv['late_fee_type'] === 'fixed' ? $inv['late_fee_value'] : MoneyHelper::percentage($balance, $inv['late_fee_value']);
            if (MoneyHelper::toCents($fee) <= 0) {
                continue;
            }
            $this->createWithItems(array(
                'lease_id' => $inv['lease_id'], 'late_fee_for_invoice_id' => $inv['id'], 'property_id' => $inv['property_id'], 'unit_id' => $inv['unit_id'],
                'tenant_renter_id' => $inv['tenant_renter_id'], 'issue_date' => $asOf, 'due_date' => DateTimeHelper::addDays($asOf, 7),
                'currency' => $inv['currency'], 'notes' => 'Late fee for ' . $inv['invoice_number'],
            ), array(array('description' => 'Late fee for ' . $inv['invoice_number'], 'amount' => $fee, 'account_code' => ChartOfAccount::LATE_FEE_INCOME)), true);
            NotificationHelper::rentOverdue($tenantId, $inv['id']);
            $created++;
        }
        return $created;
    }

    public function overdueIds($asOf)
    {
        return $this->query("SELECT id FROM invoices WHERE tenant_id = :t AND status IN ('issued','partially_paid') AND due_date < :d",
            array(':t' => $this->tenantId(), ':d' => $asOf))->fetchAll(PDO::FETCH_COLUMN);
    }

    // Tenant portal ledger: invoices and payments for one renter in date order.
    public function ledgerForRenter($renterId)
    {
        return $this->query("SELECT * FROM (
                                SELECT 'invoice' AS kind, i.id, i.issue_date AS date, i.invoice_number AS reference, i.total_amount AS charge, 0 AS payment, i.status, i.due_date
                                FROM invoices i WHERE i.tenant_renter_id = :r AND i.tenant_id = :t AND i.status IN ('issued','partially_paid','paid')
                                UNION ALL
                                SELECT 'payment', p.id, p.payment_date, p.reference_number, 0, p.amount, p.method, NULL
                                FROM payments_lease p WHERE p.tenant_renter_id = :r2 AND p.tenant_id = :t2
                             ) x ORDER BY date, kind DESC, id", array(':r' => $renterId, ':t' => $this->tenantId(), ':r2' => $renterId, ':t2' => $this->tenantId()))->fetchAll();
    }

    public function openForRenter($renterId)
    {
        return $this->query("SELECT i.*, p.name AS property_name, u.unit_number FROM invoices i
                             JOIN properties p ON p.id = i.property_id JOIN units u ON u.id = i.unit_id
                             WHERE i.tenant_renter_id = :r AND i.tenant_id = :t AND i.status IN ('issued','partially_paid')
                             ORDER BY i.due_date", array(':r' => $renterId, ':t' => $this->tenantId()))->fetchAll();
    }
}
