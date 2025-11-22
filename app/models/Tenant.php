<?php
// FILE: /app/models/Tenant.php

class Tenant extends Model {
    protected $table = 'tenants';
    protected $tenantColumn = null;

    public function getWithSubscription($id) {
        $sql = "SELECT t.*, ts.status as subscription_status, ts.plan_id,
                       p.name as plan_name, p.max_properties, p.max_units
                FROM tenants t
                LEFT JOIN tenant_subscriptions ts ON t.id = ts.tenant_id AND ts.status = 'active'
                LEFT JOIN plans p ON ts.plan_id = p.id
                WHERE t.id = :id";

        $stmt = $this->query($sql, [':id' => $id]);
        return $stmt->fetch();
    }

    public function getUsage($tenantId) {
        $sql = "SELECT * FROM tenant_usage WHERE tenant_id = :tenant_id";
        $stmt = $this->query($sql, [':tenant_id' => $tenantId]);
        return $stmt->fetch();
    }

    public function updateUsage($tenantId) {
        $sql = "UPDATE tenant_usage SET
                properties_count = (SELECT COUNT(*) FROM properties WHERE tenant_id = :tenant_id),
                units_count = (SELECT COUNT(*) FROM units WHERE tenant_id = :tenant_id),
                active_leases_count = (SELECT COUNT(*) FROM leases WHERE tenant_id = :tenant_id AND status = 'active'),
                updated_at = NOW()
                WHERE tenant_id = :tenant_id";

        $stmt = $this->query($sql, [':tenant_id' => $tenantId]);
        return $stmt->rowCount() > 0;
    }

    public function checkQuota($tenantId, $quotaType) {
        $tenant = $this->getWithSubscription($tenantId);
        $usage = $this->getUsage($tenantId);

        if (!$tenant || !$usage) {
            return false;
        }

        switch ($quotaType) {
            case 'properties':
                return $usage['properties_count'] < $tenant['max_properties'];
            case 'units':
                return $usage['units_count'] < $tenant['max_units'];
            default:
                return true;
        }
    }
}
