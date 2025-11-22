<?php
// FILE: /app/models/RentSchedule.php

class RentSchedule extends Model {
    protected $table = 'rent_schedules';

    public function getByLease($leaseId) {
        return $this->all(['lease_id' => $leaseId], 'due_date ASC');
    }

    public function getOverdue() {
        $sql = "SELECT * FROM rent_schedules
                WHERE tenant_id = :tenant_id
                AND status IN ('pending', 'partially_paid')
                AND due_date < CURDATE()
                ORDER BY due_date ASC";

        $stmt = $this->query($sql, [':tenant_id' => $this->getCurrentTenantId()]);
        return $stmt->fetchAll();
    }

    public function getUpcoming($days = 30) {
        $sql = "SELECT * FROM rent_schedules
                WHERE tenant_id = :tenant_id
                AND status = 'pending'
                AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
                ORDER BY due_date ASC";

        $stmt = $this->query($sql, [
            ':tenant_id' => $this->getCurrentTenantId(),
            ':days' => $days
        ]);

        return $stmt->fetchAll();
    }
}
