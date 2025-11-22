<?php
// FILE: /app/models/Unit.php

class Unit extends Model {
    protected $table = 'units';

    public function getAvailable() {
        return $this->all(['status' => 'vacant', 'is_active' => 1]);
    }

    public function getByProperty($propertyId) {
        return $this->all(['property_id' => $propertyId]);
    }

    public function getCurrentLease($unitId) {
        $sql = "SELECT * FROM leases
                WHERE unit_id = :unit_id
                AND tenant_id = :tenant_id
                AND status = 'active'
                AND start_date <= CURDATE()
                AND end_date >= CURDATE()
                ORDER BY created_at DESC
                LIMIT 1";

        $stmt = $this->query($sql, [
            ':unit_id' => $unitId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetch();
    }

    public function markOccupied($unitId) {
        return $this->update($unitId, ['status' => 'occupied']);
    }

    public function markVacant($unitId) {
        return $this->update($unitId, ['status' => 'vacant']);
    }
}
