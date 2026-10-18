<?php
// FILE: /app/models/Notification.php

class Notification extends Model
{
    protected $table = 'notifications';
    protected $timestamps = 'created';
    protected $fillable = array('user_id', 'type', 'title', 'message', 'is_read');

    public function forUser($userId, $limit = 50)
    {
        return $this->all(array('user_id' => $userId), 'id DESC', $limit);
    }

    public function unreadCount($userId)
    {
        return $this->count(array('user_id' => $userId, 'is_read' => 0));
    }

    public function markRead($id, $userId)
    {
        $this->query('UPDATE notifications SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE id = :id AND user_id = :u AND tenant_id = :t',
            array(':id' => $id, ':u' => $userId, ':t' => $this->tenantId()));
    }

    public function markAllRead($userId)
    {
        $this->query('UPDATE notifications SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE user_id = :u AND tenant_id = :t AND is_read = 0',
            array(':u' => $userId, ':t' => $this->tenantId()));
    }
}
