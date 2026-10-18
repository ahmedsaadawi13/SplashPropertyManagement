<?php
// FILE: /app/models/Lease.php
// Lifecycle: draft -> active -> terminated | expired.

class Lease extends Model
{
    protected $table = 'leases';
    protected $fillable = array('property_id', 'unit_id', 'tenant_renter_id', 'lease_number', 'start_date', 'end_date', 'rent_amount',
        'rent_currency', 'rent_frequency', 'deposit_amount', 'deposit_currency', 'billing_day_of_month', 'status', 'termination_date',
        'late_fee_type', 'late_fee_value', 'notes', 'contract_file_path');

    public static function frequencyMonths($frequency)
    {
        $map = array('monthly' => 1, 'quarterly' => 3, 'yearly' => 12);
        return $map[$frequency];
    }

    public static function frequencyOptions()
    {
        return array('monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly');
    }

    public static function lateFeeOptions()
    {
        return array('none' => 'None', 'fixed' => 'Fixed amount', 'percentage' => 'Percentage of balance');
    }

    public function listFiltered($filters, $scope, $limit, $offset)
    {
        list($sql, $params) = $this->filterSql($filters, $scope);
        return $this->query("SELECT l.*, p.name AS property_name, u.unit_number, r.primary_contact_name AS renter_name $sql
                             ORDER BY l.start_date DESC, l.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $params)->fetchAll();
    }

    public function countFiltered($filters, $scope)
    {
        list($sql, $params) = $this->filterSql($filters, $scope);
        return (int) $this->query("SELECT COUNT(*) $sql", $params)->fetchColumn();
    }

    private function filterSql($filters, $scope)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'FROM leases l JOIN properties p ON p.id = l.property_id JOIN units u ON u.id = l.unit_id
                JOIN tenant_renters r ON r.id = l.tenant_renter_id WHERE l.tenant_id = :t';
        if (!empty($filters['status'])) {
            $sql .= ' AND l.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['property_id'])) {
            $sql .= ' AND l.property_id = :pid';
            $params[':pid'] = (int) $filters['property_id'];
        }
        if (!empty($filters['unit_id'])) {
            $sql .= ' AND l.unit_id = :uid';
            $params[':uid'] = (int) $filters['unit_id'];
        }
        if (!empty($filters['tenant_renter_id'])) {
            $sql .= ' AND l.tenant_renter_id = :rid';
            $params[':rid'] = (int) $filters['tenant_renter_id'];
        }
        if ($scope !== null) {
            $sql .= $scope ? ' AND l.property_id IN (' . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
        }
        return array($sql, $params);
    }

    public function detail($id)
    {
        $stmt = $this->query('SELECT l.*, p.name AS property_name, p.address_line1, p.city, u.unit_number,
                                     r.primary_contact_name AS renter_name, r.email AS renter_email, r.phone AS renter_phone
                              FROM leases l
                              JOIN properties p ON p.id = l.property_id
                              JOIN units u ON u.id = l.unit_id
                              JOIN tenant_renters r ON r.id = l.tenant_renter_id
                              WHERE l.id = :id AND l.tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return $stmt->fetch() ?: null;
    }

    public function nextNumber()
    {
        $stmt = $this->query("SELECT MAX(CAST(SUBSTRING(lease_number, 5) AS UNSIGNED)) FROM leases WHERE tenant_id = :t AND lease_number LIKE 'LSE-%'",
            array(':t' => $this->tenantId()));
        return 'LSE-' . str_pad((string) ((int) $stmt->fetchColumn() + 1), 6, '0', STR_PAD_LEFT);
    }

    // Balance = issued (non-draft, non-canceled) invoice totals minus amounts paid. Single
    // aggregate over invoices, so payments are never double-counted by a join fan-out.
    public function balance($leaseId)
    {
        $stmt = $this->query("SELECT COALESCE(SUM(total_amount), 0) AS invoiced, COALESCE(SUM(amount_paid), 0) AS paid
                              FROM invoices WHERE lease_id = :l AND tenant_id = :t AND status IN ('issued','partially_paid','paid')",
            array(':l' => $leaseId, ':t' => $this->tenantId()));
        $row = $stmt->fetch();
        $overdue = $this->query("SELECT COALESCE(SUM(total_amount - amount_paid), 0) FROM invoices
                                 WHERE lease_id = :l AND tenant_id = :t AND status IN ('issued','partially_paid') AND due_date < UTC_DATE()",
            array(':l' => $leaseId, ':t' => $this->tenantId()))->fetchColumn();
        return array(
            'total_invoiced' => MoneyHelper::fromCents(MoneyHelper::toCents($row['invoiced'])),
            'total_paid' => MoneyHelper::fromCents(MoneyHelper::toCents($row['paid'])),
            'balance' => MoneyHelper::subtract($row['invoiced'], $row['paid']),
            'overdue' => MoneyHelper::fromCents(MoneyHelper::toCents($overdue)),
        );
    }

    public function schedules($leaseId)
    {
        return $this->query('SELECT rs.*, i.id AS invoice_id, i.invoice_number FROM rent_schedules rs
                             LEFT JOIN invoices i ON i.rent_schedule_id = rs.id
                             WHERE rs.lease_id = :l AND rs.tenant_id = :t ORDER BY rs.period_start_date',
            array(':l' => $leaseId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function deposits($leaseId)
    {
        return $this->query('SELECT * FROM lease_deposits WHERE lease_id = :l AND tenant_id = :t ORDER BY received_date',
            array(':l' => $leaseId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function files($leaseId)
    {
        $files = new LeaseFile();
        return $files->all(array('lease_id' => $leaseId), 'id DESC');
    }

    // Splits the lease term into periods anchored on the start date. The final period is
    // prorated by days when the lease ends mid-period. Due date = billing day within the
    // period's first month, but never before the period starts.
    public static function buildSchedule($lease)
    {
        $months = self::frequencyMonths($lease['rent_frequency']);
        $rows = array();
        $n = 0;
        $periodStart = $lease['start_date'];
        while ($periodStart <= $lease['end_date'] && $n < 1200) {
            $fullEnd = DateTimeHelper::addDays(DateTimeHelper::addMonths($lease['start_date'], $months * ($n + 1)), -1);
            $periodEnd = $fullEnd > $lease['end_date'] ? $lease['end_date'] : $fullEnd;

            $amount = $lease['rent_amount'];
            if ($periodEnd < $fullEnd) {
                $fullDays = DateTimeHelper::daysBetween($periodStart, $fullEnd) + 1;
                $days = DateTimeHelper::daysBetween($periodStart, $periodEnd) + 1;
                $amount = MoneyHelper::fromCents((int) round(MoneyHelper::toCents($lease['rent_amount']) * $days / $fullDays));
            }

            $monthStart = DateTimeHelper::startOfMonth($periodStart);
            $daysInMonth = (int) substr(DateTimeHelper::endOfMonth($periodStart), 8, 2);
            $due = substr($monthStart, 0, 8) . str_pad((string) min((int) $lease['billing_day_of_month'], $daysInMonth), 2, '0', STR_PAD_LEFT);
            if ($due < $periodStart) {
                $due = $periodStart;
            }

            $rows[] = array('period_start_date' => $periodStart, 'period_end_date' => $periodEnd, 'due_date' => $due, 'amount_due' => $amount);
            $n++;
            $periodStart = DateTimeHelper::addMonths($lease['start_date'], $months * $n);
        }
        return $rows;
    }

    public function activate($leaseId)
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $lease = $this->query('SELECT * FROM leases WHERE id = :id AND tenant_id = :t FOR UPDATE', array(':id' => $leaseId, ':t' => $tenantId))->fetch();
            if (!$lease || $lease['status'] !== 'draft') {
                throw new DomainException('Only draft leases can be activated.');
            }
            $unit = new Unit();
            if ($unit->hasActiveLease($lease['unit_id'], $leaseId)) {
                throw new DomainException('This unit already has an active lease.');
            }
            if ($lease['end_date'] < gmdate('Y-m-d')) {
                throw new DomainException('This lease has already ended and cannot be activated.');
            }

            $this->update($leaseId, array('status' => 'active'));
            $unit->setStatus($lease['unit_id'], 'occupied');

            $insert = $this->db->prepare('INSERT IGNORE INTO rent_schedules (tenant_id, lease_id, period_start_date, period_end_date, due_date, amount_due, currency, status, created_at, updated_at)
                                          VALUES (:t, :l, :ps, :pe, :due, :amt, :cur, \'pending\', UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            foreach (self::buildSchedule($lease) as $row) {
                $insert->execute(array(':t' => $tenantId, ':l' => $leaseId, ':ps' => $row['period_start_date'], ':pe' => $row['period_end_date'],
                    ':due' => $row['due_date'], ':amt' => $row['amount_due'], ':cur' => $lease['rent_currency']));
            }

            if (MoneyHelper::toCents($lease['deposit_amount']) > 0) {
                $this->recordDeposit($lease, $lease['start_date']);
            }

            $db->commit();
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
        $tenant = new Tenant();
        $tenant->refreshUsage($tenantId);
        ActivityLog::record($tenantId, Auth::id(), 'lease', $leaseId, 'status_changed', 'Lease ' . $lease['lease_number'] . ' activated');
        if ($lease['start_date'] > gmdate('Y-m-d')) {
            NotificationHelper::leaseStartingSoon($tenantId, $leaseId);
        }
    }

    protected function recordDeposit($lease, $date)
    {
        $tenantId = $this->tenantId();
        $this->query('INSERT INTO lease_deposits (tenant_id, lease_id, amount, currency, received_date, status, created_at, updated_at)
                      VALUES (:t, :l, :a, :c, :d, \'held\', UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            array(':t' => $tenantId, ':l' => $lease['id'], ':a' => $lease['deposit_amount'], ':c' => $lease['deposit_currency'], ':d' => $date));
        $depositId = (int) $this->db->lastInsertId();
        GlTransaction::post($tenantId, $date, 'Security deposit for ' . $lease['lease_number'], ChartOfAccount::CASH, ChartOfAccount::DEPOSITS_HELD,
            $lease['deposit_amount'], array('property_id' => $lease['property_id'], 'unit_id' => $lease['unit_id'], 'lease_id' => $lease['id']), 'deposit', $depositId);
    }

    public function refundDeposit($leaseId, $depositId, $date)
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        $db->transaction(function () use ($leaseId, $depositId, $date, $tenantId) {
            $dep = $this->query('SELECT d.*, l.property_id, l.unit_id, l.lease_number FROM lease_deposits d JOIN leases l ON l.id = d.lease_id
                                 WHERE d.id = :id AND d.lease_id = :l AND d.tenant_id = :t FOR UPDATE',
                array(':id' => $depositId, ':l' => $leaseId, ':t' => $tenantId))->fetch();
            if (!$dep || $dep['status'] !== 'held') {
                throw new DomainException('Only held deposits can be refunded.');
            }
            $this->query('UPDATE lease_deposits SET status = \'refunded\', refunded_date = :d, updated_at = UTC_TIMESTAMP() WHERE id = :id AND tenant_id = :t',
                array(':d' => $date, ':id' => $depositId, ':t' => $tenantId));
            GlTransaction::post($tenantId, $date, 'Deposit refund for ' . $dep['lease_number'], ChartOfAccount::DEPOSITS_HELD, ChartOfAccount::CASH,
                $dep['amount'], array('property_id' => $dep['property_id'], 'unit_id' => $dep['unit_id'], 'lease_id' => $leaseId), 'deposit_refund', $depositId);
        });
        ActivityLog::record($tenantId, Auth::id(), 'lease', $leaseId, 'updated', 'Security deposit refunded');
    }

    // Ends the lease on $date: future uninvoiced schedule rows are written off and the unit is freed.
    public function terminate($leaseId, $date, $status = 'terminated')
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $lease = $this->query('SELECT * FROM leases WHERE id = :id AND tenant_id = :t FOR UPDATE', array(':id' => $leaseId, ':t' => $tenantId))->fetch();
            if (!$lease || $lease['status'] !== 'active') {
                throw new DomainException('Only active leases can be ended.');
            }
            if ($date < $lease['start_date']) {
                throw new DomainException('Termination date cannot be before the lease start date.');
            }
            $this->update($leaseId, array('status' => $status, 'termination_date' => $status === 'terminated' ? $date : null));
            $this->query("UPDATE rent_schedules rs LEFT JOIN invoices i ON i.rent_schedule_id = rs.id
                          SET rs.status = 'written_off', rs.updated_at = UTC_TIMESTAMP()
                          WHERE rs.lease_id = :l AND rs.tenant_id = :t AND rs.period_start_date > :d AND i.id IS NULL",
                array(':l' => $leaseId, ':t' => $tenantId, ':d' => $date));
            $unit = new Unit();
            $unit->setStatus($lease['unit_id'], 'vacant');
            $db->commit();
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
        $tenant = new Tenant();
        $tenant->refreshUsage($tenantId);
        ActivityLog::record($tenantId, Auth::id(), 'lease', $leaseId, 'status_changed', 'Lease ' . $lease['lease_number'] . ' ' . $status);
    }

    // Cron: active leases whose end date has passed become expired.
    public function expireEnded($today)
    {
        $ids = $this->query("SELECT id FROM leases WHERE tenant_id = :t AND status = 'active' AND end_date < :d",
            array(':t' => $this->tenantId(), ':d' => $today))->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            $lease = $this->find($id);
            $this->terminate($id, $lease['end_date'], 'expired');
        }
        return count($ids);
    }

    public function endingBetween($from, $to)
    {
        return $this->query("SELECT id FROM leases WHERE tenant_id = :t AND status = 'active' AND end_date BETWEEN :f AND :to",
            array(':t' => $this->tenantId(), ':f' => $from, ':to' => $to))->fetchAll(PDO::FETCH_COLUMN);
    }

    public function startingOn($date)
    {
        return $this->query("SELECT id FROM leases WHERE tenant_id = :t AND status = 'active' AND start_date = :d",
            array(':t' => $this->tenantId(), ':d' => $date))->fetchAll(PDO::FETCH_COLUMN);
    }

    // Leases belonging to a renter (tenant portal).
    public function forRenter($renterId)
    {
        return $this->query('SELECT l.*, p.name AS property_name, p.address_line1, p.city, u.unit_number FROM leases l
                             JOIN properties p ON p.id = l.property_id JOIN units u ON u.id = l.unit_id
                             WHERE l.tenant_renter_id = :r AND l.tenant_id = :t AND l.status <> \'draft\'
                             ORDER BY l.start_date DESC', array(':r' => $renterId, ':t' => $this->tenantId()))->fetchAll();
    }
}
