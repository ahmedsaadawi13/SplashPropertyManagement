<?php
// FILE: /app/models/ActivityLog.php

class ActivityLog extends Model
{
    protected $table = 'activity_logs';
    protected $timestamps = 'created';
    protected $fillable = array('user_id', 'entity_type', 'entity_id', 'action', 'description', 'ip_address', 'user_agent');

    // Static so it works for logins (before a tenant context exists), cron jobs and the API.
    public static function record($tenantId, $userId, $entityType, $entityId, $action, $description = '')
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('INSERT INTO activity_logs (tenant_id, user_id, entity_type, entity_id, action, description, ip_address, user_agent, created_at)
                                  VALUES (:t, :u, :et, :eid, :a, :d, :ip, :ua, UTC_TIMESTAMP())');
            $stmt->execute(array(
                ':t' => $tenantId, ':u' => $userId, ':et' => $entityType, ':eid' => $entityId, ':a' => $action,
                ':d' => $description, ':ip' => PHP_SAPI === 'cli' ? null : Request::ip(), ':ua' => PHP_SAPI === 'cli' ? 'cli' : Request::userAgent(),
            ));
        } catch (PDOException $e) {
            // Auditing must never break the user's action.
            error_log('Activity log failed: ' . $e->getMessage());
        }
    }

    public function recent($limit = 50, $entityType = null)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE a.tenant_id = :t';
        if ($entityType) {
            $sql .= ' AND a.entity_type = :et';
            $params[':et'] = $entityType;
        }
        $sql .= ' ORDER BY a.id DESC LIMIT ' . (int) $limit;
        return $this->query($sql, $params)->fetchAll();
    }

    public function forEntity($entityType, $entityId)
    {
        return $this->query('SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
                             WHERE a.tenant_id = :t AND a.entity_type = :et AND a.entity_id = :eid ORDER BY a.id DESC LIMIT 50',
            array(':t' => $this->tenantId(), ':et' => $entityType, ':eid' => $entityId))->fetchAll();
    }
}
