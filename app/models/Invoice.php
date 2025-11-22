<?php
// FILE: /app/models/Invoice.php

class Invoice extends Model {
    protected $table = 'invoices';

    public function getWithDetails($id) {
        $sql = "SELECT i.*, p.name as property_name, u.unit_number, t.primary_contact_name,
                       l.lease_number
                FROM invoices i
                JOIN properties p ON i.property_id = p.id
                JOIN units u ON i.unit_id = u.id
                JOIN tenants t ON i.tenant_id = t.id
                LEFT JOIN leases l ON i.lease_id = l.id
                WHERE i.id = :id AND i.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':id' => $id,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetch();
    }

    public function getItems($invoiceId) {
        $sql = "SELECT * FROM invoice_items WHERE invoice_id = :invoice_id AND tenant_id = :tenant_id";
        $stmt = $this->query($sql, [
            ':invoice_id' => $invoiceId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);
        return $stmt->fetchAll();
    }

    public function getOverdue() {
        $sql = "SELECT * FROM invoices
                WHERE tenant_id = :tenant_id
                AND status IN ('issued', 'partially_paid')
                AND due_date < CURDATE()
                ORDER BY due_date ASC";

        $stmt = $this->query($sql, [':tenant_id' => $this->getCurrentTenantId()]);
        return $stmt->fetchAll();
    }

    public function getAmountPaid($invoiceId) {
        $sql = "SELECT COALESCE(SUM(amount_applied), 0) as paid
                FROM payment_applications
                WHERE invoice_id = :invoice_id AND tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':invoice_id' => $invoiceId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        $result = $stmt->fetch();
        return $result['paid'];
    }
}
