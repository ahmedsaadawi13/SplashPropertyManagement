<?php
// FILE: /app/models/Unit.php

class Unit extends Model
{
    protected $table = 'units';
    protected $fillable = array('property_id', 'building_id', 'unit_number', 'unit_type', 'bedrooms', 'bathrooms', 'area_sq_m',
        'floor', 'status', 'market_rent_amount', 'market_rent_currency', 'is_active');

    public static function typeOptions()
    {
        return array('apartment' => 'Apartment', 'office' => 'Office', 'shop' => 'Shop', 'warehouse' => 'Warehouse', 'parking' => 'Parking');
    }

    public static function statusOptions()
    {
        return array('vacant' => 'Vacant', 'occupied' => 'Occupied', 'reserved' => 'Reserved');
    }

    public function forProperty($propertyId)
    {
        return $this->query('SELECT u.*, b.name AS building_name, l.id AS lease_id, l.lease_number, r.primary_contact_name AS renter_name
                             FROM units u
                             LEFT JOIN buildings b ON b.id = u.building_id
                             LEFT JOIN leases l ON l.unit_id = u.id AND l.status = \'active\'
                             LEFT JOIN tenant_renters r ON r.id = l.tenant_renter_id
                             WHERE u.property_id = :p AND u.tenant_id = :t
                             ORDER BY u.unit_number', array(':p' => $propertyId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function detail($id)
    {
        $stmt = $this->query('SELECT u.*, p.name AS property_name, b.name AS building_name FROM units u
                              JOIN properties p ON p.id = u.property_id
                              LEFT JOIN buildings b ON b.id = u.building_id
                              WHERE u.id = :id AND u.tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return $stmt->fetch() ?: null;
    }

    // Units that can take a new lease, grouped for a <select>.
    public function availableOptions($scope = null)
    {
        $params = array(':t' => $this->tenantId());
        $sql = "SELECT u.id, u.unit_number, u.property_id, u.status, p.name AS property_name FROM units u
                JOIN properties p ON p.id = u.property_id
                WHERE u.tenant_id = :t AND u.is_active = 1 AND u.status <> 'occupied'";
        if ($scope !== null) {
            $sql .= $scope ? ' AND u.property_id IN (' . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
        }
        return $this->query($sql . ' ORDER BY p.name, u.unit_number', $params)->fetchAll();
    }

    public function hasActiveLease($unitId, $exceptLeaseId = 0)
    {
        $stmt = $this->query("SELECT COUNT(*) FROM leases WHERE unit_id = :u AND tenant_id = :t AND status = 'active' AND id <> :l",
            array(':u' => $unitId, ':t' => $this->tenantId(), ':l' => (int) $exceptLeaseId));
        return (int) $stmt->fetchColumn() > 0;
    }

    public function hasLeases($unitId)
    {
        $stmt = $this->query('SELECT COUNT(*) FROM leases WHERE unit_id = :u AND tenant_id = :t', array(':u' => $unitId, ':t' => $this->tenantId()));
        return (int) $stmt->fetchColumn() > 0;
    }

    public function setStatus($unitId, $status)
    {
        return $this->update($unitId, array('status' => $status));
    }
}
