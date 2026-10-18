<?php
// FILE: /app/models/Payment.php
// Rent payments (payments_lease). Creation goes through PaymentHelper so balances stay consistent.

class Payment extends Model
{
    protected $table = 'payments_lease';
    protected $fillable = array('notes');

    public function listFiltered($filters, $scope, $limit, $offset)
    {
        list($sql, $params) = $this->filterSql($filters, $scope);
        return $this->query("SELECT pl.*, p.name AS property_name, u.unit_number, r.primary_contact_name AS renter_name, i.invoice_number $sql
                             ORDER BY pl.payment_date DESC, pl.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $params)->fetchAll();
    }

    public function countFiltered($filters, $scope)
    {
        list($sql, $params) = $this->filterSql($filters, $scope);
        return (int) $this->query("SELECT COUNT(*) $sql", $params)->fetchColumn();
    }

    private function filterSql($filters, $scope)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'FROM payments_lease pl JOIN properties p ON p.id = pl.property_id JOIN units u ON u.id = pl.unit_id
                JOIN tenant_renters r ON r.id = pl.tenant_renter_id LEFT JOIN invoices i ON i.id = pl.invoice_id WHERE pl.tenant_id = :t';
        if (!empty($filters['from'])) {
            $sql .= ' AND pl.payment_date >= :from';
            $params[':from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $sql .= ' AND pl.payment_date <= :to';
            $params[':to'] = $filters['to'];
        }
        if (!empty($filters['method'])) {
            $sql .= ' AND pl.method = :m';
            $params[':m'] = $filters['method'];
        }
        if ($scope !== null) {
            $sql .= $scope ? ' AND pl.property_id IN (' . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
        }
        return array($sql, $params);
    }

    public function detail($id)
    {
        $stmt = $this->query('SELECT pl.*, p.name AS property_name, p.address_line1, p.city, u.unit_number, l.lease_number,
                                     r.primary_contact_name AS renter_name, r.email AS renter_email, i.invoice_number
                              FROM payments_lease pl
                              JOIN properties p ON p.id = pl.property_id JOIN units u ON u.id = pl.unit_id
                              JOIN leases l ON l.id = pl.lease_id JOIN tenant_renters r ON r.id = pl.tenant_renter_id
                              LEFT JOIN invoices i ON i.id = pl.invoice_id
                              WHERE pl.id = :id AND pl.tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return $stmt->fetch() ?: null;
    }
}
