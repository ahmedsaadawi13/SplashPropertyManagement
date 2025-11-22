<?php
// FILE: /app/models/ActivityLog.php

class ActivityLog extends Model {
    protected $table = 'activity_logs';
    protected $timestamps = false;

    public function getRecent($limit = 50) {
        $sql = "SELECT al.*, u.name as user_name
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.tenant_id = :tenant_id
                ORDER BY al.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $this->getCurrentTenantId(), PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getByEntity($entityType, $entityId) {
        $sql = "SELECT al.*, u.name as user_name
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.tenant_id = :tenant_id
                AND al.entity_type = :entity_type
                AND al.entity_id = :entity_id
                ORDER BY al.created_at DESC";

        $stmt = $this->query($sql, [
            ':tenant_id' => $this->getCurrentTenantId(),
            ':entity_type' => $entityType,
            ':entity_id' => $entityId
        ]);

        return $stmt->fetchAll();
    }
}
