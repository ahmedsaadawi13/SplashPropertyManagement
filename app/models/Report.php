<?php
// FILE: /app/models/Report.php
// Read-only reporting queries. Every query is filtered by the current tenant.

class Report extends Model
{
    protected $table = 'properties';
    protected $fillable = array('id');

    private function scopeSql($column, $scope)
    {
        if ($scope === null) {
            return '';
        }
        return $scope ? " AND $column IN (" . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
    }

    // Units with the lease in force on $asOf (if any) and that lease's open balance.
    public function rentRoll($asOf, $propertyId, $scope)
    {
        $params = array(':t' => $this->tenantId(), ':t2' => $this->tenantId(), ':d' => $asOf, ':d2' => $asOf);
        $sql = "SELECT p.name AS property_name, u.unit_number, u.unit_type, u.status AS unit_status, u.market_rent_amount, u.market_rent_currency,
                       l.id AS lease_id, l.lease_number, l.start_date, l.end_date, l.rent_amount, l.rent_currency, l.rent_frequency, l.status AS lease_status,
                       r.primary_contact_name AS renter_name, COALESCE(b.balance, 0) AS balance
                FROM units u
                JOIN properties p ON p.id = u.property_id
                LEFT JOIN leases l ON l.unit_id = u.id AND l.tenant_id = u.tenant_id AND l.status IN ('active','terminated','expired')
                     AND l.start_date <= :d AND COALESCE(l.termination_date, l.end_date) >= :d2
                LEFT JOIN tenant_renters r ON r.id = l.tenant_renter_id
                LEFT JOIN (SELECT lease_id, SUM(total_amount - amount_paid) AS balance FROM invoices
                           WHERE tenant_id = :t2 AND status IN ('issued','partially_paid') GROUP BY lease_id) b ON b.lease_id = l.id
                WHERE u.tenant_id = :t AND u.is_active = 1" . $this->scopeSql('u.property_id', $scope);
        if ($propertyId) {
            $sql .= ' AND u.property_id = :pid';
            $params[':pid'] = (int) $propertyId;
        }
        return $this->query($sql . ' ORDER BY p.name, u.unit_number', $params)->fetchAll();
    }

    // Open balances bucketed by days past due as of $asOf, grouped by renter and lease.
    public function agedReceivables($asOf, $scope)
    {
        $sql = "SELECT r.primary_contact_name AS renter_name, l.lease_number, p.name AS property_name, u.unit_number,
                       SUM(CASE WHEN DATEDIFF(:d1, i.due_date) <= 30 THEN i.total_amount - i.amount_paid ELSE 0 END) AS bucket_0_30,
                       SUM(CASE WHEN DATEDIFF(:d2, i.due_date) BETWEEN 31 AND 60 THEN i.total_amount - i.amount_paid ELSE 0 END) AS bucket_31_60,
                       SUM(CASE WHEN DATEDIFF(:d3, i.due_date) BETWEEN 61 AND 90 THEN i.total_amount - i.amount_paid ELSE 0 END) AS bucket_61_90,
                       SUM(CASE WHEN DATEDIFF(:d4, i.due_date) > 90 THEN i.total_amount - i.amount_paid ELSE 0 END) AS bucket_90_plus,
                       SUM(i.total_amount - i.amount_paid) AS total
                FROM invoices i
                JOIN tenant_renters r ON r.id = i.tenant_renter_id
                JOIN properties p ON p.id = i.property_id
                JOIN units u ON u.id = i.unit_id
                LEFT JOIN leases l ON l.id = i.lease_id
                WHERE i.tenant_id = :t AND i.status IN ('issued','partially_paid') AND i.issue_date <= :d5" . $this->scopeSql('i.property_id', $scope) . "
                GROUP BY r.id, l.id, p.id, u.id, r.primary_contact_name, l.lease_number, p.name, u.unit_number
                HAVING total > 0
                ORDER BY total DESC";
        return $this->query($sql, array(':t' => $this->tenantId(), ':d1' => $asOf, ':d2' => $asOf, ':d3' => $asOf, ':d4' => $asOf, ':d5' => $asOf))->fetchAll();
    }

    // Accrual-basis income and expense per property from the general ledger.
    public function incomeExpense($from, $to, $scope)
    {
        $sql = "SELECT p.id, p.name AS property_name,
                       COALESCE(SUM(CASE WHEN c.type = 'income' THEN g.credit_amount - g.debit_amount END), 0) AS income,
                       COALESCE(SUM(CASE WHEN c.type = 'expense' THEN g.debit_amount - g.credit_amount END), 0) AS expenses
                FROM properties p
                LEFT JOIN gl_transactions g ON g.property_id = p.id AND g.tenant_id = p.tenant_id AND g.date BETWEEN :f AND :to
                LEFT JOIN chart_of_accounts c ON c.tenant_id = g.tenant_id AND c.code = g.account_code
                WHERE p.tenant_id = :t" . $this->scopeSql('p.id', $scope) . "
                GROUP BY p.id, p.name ORDER BY p.name";
        $rows = $this->query($sql, array(':t' => $this->tenantId(), ':f' => $from, ':to' => $to))->fetchAll();
        foreach ($rows as &$row) {
            $row['net'] = MoneyHelper::subtract($row['income'], $row['expenses']);
        }
        return $rows;
    }

    public function occupancy($scope)
    {
        $sql = "SELECT p.id, p.name AS property_name, COUNT(u.id) AS total_units,
                       COALESCE(SUM(u.status = 'occupied'), 0) AS occupied,
                       COALESCE(SUM(u.status = 'vacant'), 0) AS vacant,
                       COALESCE(SUM(u.status = 'reserved'), 0) AS reserved
                FROM properties p LEFT JOIN units u ON u.property_id = p.id AND u.is_active = 1
                WHERE p.tenant_id = :t" . $this->scopeSql('p.id', $scope) . "
                GROUP BY p.id, p.name ORDER BY p.name";
        $rows = $this->query($sql, array(':t' => $this->tenantId()))->fetchAll();
        foreach ($rows as &$row) {
            $row['occupancy_rate'] = $row['total_units'] > 0 ? round($row['occupied'] / $row['total_units'] * 100, 1) : 0;
            $row['vacancy_rate'] = $row['total_units'] > 0 ? round(100 - $row['occupancy_rate'], 1) : 0;
        }
        return $rows;
    }

    // Cash-basis owner figures: rent collected and maintenance costs on the owner's
    // properties, scaled by ownership share, minus the owner's management fee.
    public function ownerFigures($ownerId, $from, $to)
    {
        $tenantId = $this->tenantId();
        $owner = $this->query('SELECT * FROM owners WHERE id = :o AND tenant_id = :t', array(':o' => $ownerId, ':t' => $tenantId))->fetch();
        if (!$owner) {
            return null;
        }
        $lines = $this->query("SELECT p.id, p.name AS property_name, op.ownership_percentage,
                                      (SELECT COALESCE(SUM(pl.amount), 0) FROM payments_lease pl
                                        WHERE pl.property_id = p.id AND pl.tenant_id = :t1 AND pl.payment_date BETWEEN :f1 AND :to1) AS collected,
                                      (SELECT COALESCE(SUM(w.total_cost), 0) FROM work_orders w JOIN maintenance_requests m ON m.id = w.maintenance_request_id
                                        WHERE m.property_id = p.id AND w.tenant_id = :t2 AND w.status IN ('completed','billed')
                                          AND w.completed_date BETWEEN :f2 AND :to2) AS maintenance
                               FROM owner_properties op JOIN properties p ON p.id = op.property_id
                               WHERE op.owner_id = :o AND op.tenant_id = :t3 ORDER BY p.name",
            array(':t1' => $tenantId, ':t2' => $tenantId, ':t3' => $tenantId, ':o' => $ownerId, ':f1' => $from, ':to1' => $to, ':f2' => $from, ':to2' => $to))->fetchAll();

        $incomeCents = 0;
        $maintCents = 0;
        foreach ($lines as &$line) {
            $share = (float) $line['ownership_percentage'] / 100;
            $line['income'] = MoneyHelper::fromCents((int) round(MoneyHelper::toCents($line['collected']) * $share));
            $line['expenses'] = MoneyHelper::fromCents((int) round(MoneyHelper::toCents($line['maintenance']) * $share));
            $incomeCents += MoneyHelper::toCents($line['income']);
            $maintCents += MoneyHelper::toCents($line['expenses']);
        }
        $income = MoneyHelper::fromCents($incomeCents);
        $fee = MoneyHelper::percentage($income, $owner['management_fee_percent']);
        $expenses = MoneyHelper::add(MoneyHelper::fromCents($maintCents), $fee);

        return array(
            'owner' => $owner, 'lines' => $lines, 'from' => $from, 'to' => $to,
            'total_income' => $income, 'maintenance' => MoneyHelper::fromCents($maintCents), 'management_fee' => $fee,
            'total_expenses' => $expenses, 'net_income' => MoneyHelper::subtract($income, $expenses),
        );
    }

    public function ownerSummary($from, $to)
    {
        $out = array();
        $ids = $this->query('SELECT id FROM owners WHERE tenant_id = :t ORDER BY name', array(':t' => $this->tenantId()))->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            $out[] = $this->ownerFigures($id, $from, $to);
        }
        return $out;
    }

    public function dashboardStats($scope)
    {
        $t = $this->tenantId();
        $ps = $this->scopeSql('property_id', $scope);
        $q = function ($sql, $params = array()) use ($t) {
            return $this->query($sql, array_merge(array(':t' => $t), $params))->fetchColumn();
        };
        $monthStart = gmdate('Y-m-01');
        return array(
            'properties' => (int) $q('SELECT COUNT(*) FROM properties WHERE tenant_id = :t' . $this->scopeSql('id', $scope)),
            'units' => (int) $q('SELECT COUNT(*) FROM units WHERE tenant_id = :t AND is_active = 1' . $ps),
            'occupied' => (int) $q("SELECT COUNT(*) FROM units WHERE tenant_id = :t AND is_active = 1 AND status = 'occupied'" . $ps),
            'active_leases' => (int) $q("SELECT COUNT(*) FROM leases WHERE tenant_id = :t AND status = 'active'" . $ps),
            'collected_this_month' => $q('SELECT COALESCE(SUM(amount), 0) FROM payments_lease WHERE tenant_id = :t AND payment_date >= :m' . $ps, array(':m' => $monthStart)),
            'overdue_amount' => $q("SELECT COALESCE(SUM(total_amount - amount_paid), 0) FROM invoices WHERE tenant_id = :t AND status IN ('issued','partially_paid') AND due_date < UTC_DATE()" . $ps),
            'overdue_count' => (int) $q("SELECT COUNT(*) FROM invoices WHERE tenant_id = :t AND status IN ('issued','partially_paid') AND due_date < UTC_DATE()" . $ps),
            'open_maintenance' => (int) $q("SELECT COUNT(*) FROM maintenance_requests WHERE tenant_id = :t AND status IN ('new','in_review','assigned','in_progress')" . $ps),
            'leases_ending_60' => (int) $q("SELECT COUNT(*) FROM leases WHERE tenant_id = :t AND status = 'active' AND end_date BETWEEN UTC_DATE() AND DATE_ADD(UTC_DATE(), INTERVAL 60 DAY)" . $ps),
        );
    }
}
