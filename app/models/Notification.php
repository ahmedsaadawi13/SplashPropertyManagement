<?php
// FILE: /app/models/Notification.php

class Notification extends Model {
    protected $table = 'notifications';
    protected $timestamps = false;

    public function getUnread($userId) {
        $sql = "SELECT * FROM notifications
                WHERE user_id = :user_id
                AND tenant_id = :tenant_id
                AND is_read = 0
                ORDER BY created_at DESC";

        $stmt = $this->query($sql, [
            ':user_id' => $userId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->fetchAll();
    }

    public function markAsRead($id) {
        $sql = "UPDATE notifications SET is_read = 1, read_at = NOW()
                WHERE id = :id AND tenant_id = :tenant_id";

        $stmt = $this->query($sql, [
            ':id' => $id,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->rowCount() > 0;
    }

    public function markAllAsRead($userId) {
        $sql = "UPDATE notifications SET is_read = 1, read_at = NOW()
                WHERE user_id = :user_id AND tenant_id = :tenant_id AND is_read = 0";

        $stmt = $this->query($sql, [
            ':user_id' => $userId,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);

        return $stmt->rowCount();
    }
}
