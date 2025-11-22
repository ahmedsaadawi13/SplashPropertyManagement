<?php
// FILE: /app/models/PaymentLease.php

class PaymentLease extends Model {
    protected $table = 'payments_lease';

    public function getByLease($leaseId) {
        return $this->all(['lease_id' => $leaseId], 'payment_date DESC');
    }

    public function getByInvoice($invoiceId) {
        $sql = "SELECT pl.* FROM payments_lease pl
                JOIN payment_applications pa ON pl.id = pa.payment_id
                WHERE pa.invoice_id = :invoice_id AND pl.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':invoice_id' => $invoiceId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetchAll();
    }
}
