<?php
// FILE: /app/models/Lease.php

class Lease extends Model {
    protected $table = 'leases';

    public function getWithDetails($id) {
        $sql = "SELECT l.*, p.name as property_name, p.address_line1, p.city,
                       u.unit_number, t.primary_contact_name, t.email as tenant_email, t.phone as tenant_phone
                FROM leases l
                JOIN properties p ON l.property_id = p.id
                JOIN units u ON l.unit_id = u.id
                JOIN tenants t ON l.tenant_id = t.id
                WHERE l.id = :id AND l.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':id' => $id,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetch();
    }

    public function getActive() {
        return $this->all(['status' => 'active']);
    }

    public function getBalance($leaseId) {
        $sql = "SELECT
                    COALESCE(SUM(i.total_amount), 0) as total_invoiced,
                    COALESCE(SUM(p.amount), 0) as total_paid
                FROM leases l
                LEFT JOIN invoices i ON l.id = i.lease_id
                LEFT JOIN payments_lease p ON l.id = p.lease_id
                WHERE l.id = :lease_id AND l.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':lease_id' => $leaseId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        $result = $stmt->fetch();

        return [
            'total_invoiced' => $result['total_invoiced'],
            'total_paid' => $result['total_paid'],
            'balance' => MoneyHelper::subtract($result['total_invoiced'], $result['total_paid'])
        ];
    }

    public function terminate($leaseId, $terminationDate) {
        return $this->update($leaseId, [
            'status' => 'terminated',
            'termination_date' => $terminationDate
        ]);
    }
}
