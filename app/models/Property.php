<?php
// FILE: /app/models/Property.php

class Property extends Model {
    protected $table = 'properties';

    public function getWithManager($id) {
        $sql = "SELECT p.*, u.name as manager_name
                FROM properties p
                LEFT JOIN users u ON p.manager_user_id = u.id
                WHERE p.id = :id AND p.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':id' => $id,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetch();
    }

    public function getUnitsCount($propertyId) {
        $sql = "SELECT COUNT(*) as count FROM units WHERE property_id = :property_id AND tenant_id = :tenant_id";
        $stmt = $this->query($sql, [
            ':property_id' => $propertyId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);
        $result = $stmt->fetch();
        return $result['count'];
    }

    public function getOccupancyRate($propertyId) {
        $sql = "SELECT
                    COUNT(*) as total_units,
                    SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied_units
                FROM units
                WHERE property_id = :property_id AND tenant_id = :tenant_id AND is_active = 1";

        $stmt = $this->query($sql, [
            ':property_id' => $propertyId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        $result = $stmt->fetch();

        if ($result['total_units'] > 0) {
            return ($result['occupied_units'] / $result['total_units']) * 100;
        }

        return 0;
    }
}
