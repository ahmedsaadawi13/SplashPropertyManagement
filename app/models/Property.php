<?php
// FILE: /app/models/Property.php

class Property extends Model
{
    protected $table = 'properties';
    protected $fillable = array('name', 'code', 'type', 'address_line1', 'address_line2', 'city', 'state', 'postal_code',
        'country', 'timezone', 'manager_user_id', 'owner_entity_id', 'is_active');

    public static function typeOptions()
    {
        return array('residential' => 'Residential', 'commercial' => 'Commercial', 'mixed_use' => 'Mixed use');
    }

    public function idsManagedBy($userId)
    {
        $stmt = $this->query('SELECT id FROM properties WHERE tenant_id = :t AND manager_user_id = :u', array(':t' => $this->tenantId(), ':u' => $userId));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // $scope: null = all properties, array = only these ids (property managers).
    public function listWithStats($scope, $search = null)
    {
        $params = array(':t' => $this->tenantId());
        $sql = "SELECT p.*, m.name AS manager_name, o.name AS owner_name,
                       COUNT(u.id) AS units_total,
                       COALESCE(SUM(u.status = 'occupied'), 0) AS units_occupied
                FROM properties p
                LEFT JOIN users m ON m.id = p.manager_user_id
                LEFT JOIN owners o ON o.id = p.owner_entity_id
                LEFT JOIN units u ON u.property_id = p.id AND u.is_active = 1
                WHERE p.tenant_id = :t";
        if ($scope !== null) {
            $sql .= $scope ? ' AND p.id IN (' . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
        }
        if ($search !== null && $search !== '') {
            $sql .= ' AND (p.name LIKE :q OR p.code LIKE :q2 OR p.city LIKE :q3)';
            $like = '%' . str_replace(array('%', '_'), array('\%', '\_'), $search) . '%';
            $params += array(':q' => $like, ':q2' => $like, ':q3' => $like);
        }
        $sql .= ' GROUP BY p.id ORDER BY p.name';
        return $this->query($sql, $params)->fetchAll();
    }

    public function options($scope = null)
    {
        $out = array();
        foreach ($this->listWithStats($scope) as $p) {
            $out[$p['id']] = $p['name'];
        }
        return $out;
    }

    public function detail($id)
    {
        $stmt = $this->query('SELECT p.*, m.name AS manager_name, o.name AS owner_name FROM properties p
                              LEFT JOIN users m ON m.id = p.manager_user_id
                              LEFT JOIN owners o ON o.id = p.owner_entity_id
                              WHERE p.id = :id AND p.tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return $stmt->fetch() ?: null;
    }

    public function hasLeases($id)
    {
        $stmt = $this->query('SELECT COUNT(*) FROM leases WHERE property_id = :id AND tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return (int) $stmt->fetchColumn() > 0;
    }
}
