<?php
// FILE: /app/models/MaintenanceRequest.php

class MaintenanceRequest extends Model {
    protected $table = 'maintenance_requests';

    public function getWithDetails($id) {
        $sql = "SELECT mr.*, p.name as property_name, u.unit_number, t.primary_contact_name
                FROM maintenance_requests mr
                JOIN properties p ON mr.property_id = p.id
                LEFT JOIN units u ON mr.unit_id = u.id
                LEFT JOIN tenants t ON mr.tenant_id = t.id
                WHERE mr.id = :id AND mr.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':id' => $id,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetch();
    }

    public function getByStatus($status) {
        return $this->all(['status' => $status], 'created_at DESC');
    }

    public function getByProperty($propertyId) {
        return $this->all(['property_id' => $propertyId], 'created_at DESC');
    }

    public function getOpen() {
        $sql = "SELECT * FROM maintenance_requests
                WHERE tenant_id = :tenant_id
                AND status IN ('new', 'in_review', 'assigned', 'in_progress')
                ORDER BY priority DESC, created_at DESC";

        $stmt = $this->query($sql, [':tenant_id' => $this->getCurrentTenantId()]);
        return $stmt->fetchAll();
    }
}
