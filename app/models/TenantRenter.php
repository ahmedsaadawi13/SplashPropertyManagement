<?php
// FILE: /app/models/TenantRenter.php

class TenantRenter extends Model {
    protected $table = 'tenant_renters';

    public function getWithPortalUser($id) {
        $sql = "SELECT t.*, u.email as portal_email, u.is_active as portal_active
                FROM tenant_renters t
                LEFT JOIN users u ON t.tenant_portal_user_id = u.id
                WHERE t.id = :id AND t.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':id' => $id,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetch();
    }

    public function getCurrentLeases($tenantRenterId) {
        $sql = "SELECT l.*, p.name as property_name, u.unit_number
                FROM leases l
                JOIN properties p ON l.property_id = p.id
                JOIN units u ON l.unit_id = u.id
                WHERE l.tenant_renter_id = :tenant_renter_id
                AND l.tenant_id = :system_tenant_id
                AND l.status = 'active'";

        $stmt = $this->query($sql, [
            ':tenant_renter_id' => $tenantRenterId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetchAll();
    }
}
