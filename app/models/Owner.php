<?php
// FILE: /app/models/Owner.php

class Owner extends Model
{
    protected $table = 'owners';
    protected $fillable = array('name', 'type', 'email', 'phone', 'address', 'tax_id', 'management_fee_percent', 'portal_user_id', 'notes');

    public function options()
    {
        $out = array();
        foreach ($this->all(array(), 'name ASC') as $o) {
            $out[$o['id']] = $o['name'];
        }
        return $out;
    }

    public function listWithCounts()
    {
        return $this->query('SELECT o.*, COUNT(op.id) AS property_count FROM owners o
                             LEFT JOIN owner_properties op ON op.owner_id = o.id
                             WHERE o.tenant_id = :t GROUP BY o.id ORDER BY o.name', array(':t' => $this->tenantId()))->fetchAll();
    }

    public function properties($ownerId)
    {
        return $this->query('SELECT p.*, op.id AS link_id, op.ownership_percentage,
                                    (SELECT COUNT(*) FROM units u WHERE u.property_id = p.id AND u.is_active = 1) AS units_total,
                                    (SELECT COUNT(*) FROM units u WHERE u.property_id = p.id AND u.is_active = 1 AND u.status = \'occupied\') AS units_occupied
                             FROM owner_properties op JOIN properties p ON p.id = op.property_id
                             WHERE op.owner_id = :o AND op.tenant_id = :t ORDER BY p.name',
            array(':o' => $ownerId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function linkProperty($ownerId, $propertyId, $percentage)
    {
        $this->query('INSERT INTO owner_properties (tenant_id, owner_id, property_id, ownership_percentage, created_at)
                      VALUES (:t, :o, :p, :pct, UTC_TIMESTAMP())
                      ON DUPLICATE KEY UPDATE ownership_percentage = VALUES(ownership_percentage)',
            array(':t' => $this->tenantId(), ':o' => $ownerId, ':p' => $propertyId, ':pct' => $percentage));
    }

    public function unlinkProperty($ownerId, $linkId)
    {
        $this->query('DELETE FROM owner_properties WHERE id = :id AND owner_id = :o AND tenant_id = :t',
            array(':id' => $linkId, ':o' => $ownerId, ':t' => $this->tenantId()));
    }

    public function findByPortalUser($userId)
    {
        return $this->first(array('portal_user_id' => $userId));
    }
}
