<?php
// FILE: /app/models/Owner.php

class Owner extends Model {
    protected $table = 'owners';

    public function getProperties($ownerId) {
        $sql = "SELECT p.*, op.ownership_percentage
                FROM properties p
                JOIN owner_properties op ON p.id = op.property_id
                WHERE op.owner_id = :owner_id AND p.tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':owner_id' => $ownerId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetchAll();
    }
}
