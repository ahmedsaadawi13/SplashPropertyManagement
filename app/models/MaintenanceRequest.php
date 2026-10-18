<?php
// FILE: /app/models/MaintenanceRequest.php

class MaintenanceRequest extends Model
{
    protected $table = 'maintenance_requests';
    protected $fillable = array('property_id', 'unit_id', 'lease_id', 'tenant_renter_id', 'category', 'priority', 'title', 'description',
        'status', 'requested_by_user_id', 'requested_via', 'closed_at');

    public static function categoryOptions()
    {
        return array('plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'hvac' => 'HVAC', 'general' => 'General', 'other' => 'Other');
    }

    public static function priorityOptions()
    {
        return array('low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'emergency' => 'Emergency');
    }

    public static function statusOptions()
    {
        return array('new' => 'New', 'in_review' => 'In review', 'assigned' => 'Assigned', 'in_progress' => 'In progress',
            'completed' => 'Completed', 'closed' => 'Closed', 'canceled' => 'Canceled');
    }

    // Creates a request after enforcing the plan's monthly limit; returns the new id.
    public function createRequest($data)
    {
        $tenantId = $this->tenantId();
        $tenant = new Tenant();
        $error = $tenant->quotaError($tenantId, 'maintenance');
        if ($error) {
            throw new DomainException($error);
        }
        $data['status'] = 'new';
        $id = $this->create($data);
        $tenant->incrementCounter($tenantId, 'maintenance_requests_this_month');
        ActivityLog::record($tenantId, Auth::id(), 'maintenance', $id, 'created', 'Maintenance request created: ' . $data['title']);
        NotificationHelper::maintenanceCreated($tenantId, $id);
        return $id;
    }

    public function changeStatus($id, $status)
    {
        $closed = in_array($status, array('completed', 'closed', 'canceled'), true) ? gmdate('Y-m-d H:i:s') : null;
        $this->update($id, array('status' => $status, 'closed_at' => $closed));
        ActivityLog::record($this->tenantId(), Auth::id(), 'maintenance', $id, 'status_changed', 'Status changed to ' . $status);
        NotificationHelper::maintenanceStatusChanged($this->tenantId(), $id);
    }

    // $assigneeId limits to requests with a work order assigned to that user (maintenance staff).
    public function listFiltered($filters, $scope, $assigneeId, $limit, $offset)
    {
        list($sql, $params) = $this->filterSql($filters, $scope, $assigneeId);
        return $this->query("SELECT m.*, p.name AS property_name, u.unit_number, r.primary_contact_name AS renter_name $sql
                             ORDER BY FIELD(m.priority, 'emergency','high','normal','low'), m.created_at DESC
                             LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $params)->fetchAll();
    }

    public function countFiltered($filters, $scope, $assigneeId)
    {
        list($sql, $params) = $this->filterSql($filters, $scope, $assigneeId);
        return (int) $this->query("SELECT COUNT(*) $sql", $params)->fetchColumn();
    }

    private function filterSql($filters, $scope, $assigneeId)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'FROM maintenance_requests m JOIN properties p ON p.id = m.property_id LEFT JOIN units u ON u.id = m.unit_id
                LEFT JOIN tenant_renters r ON r.id = m.tenant_renter_id WHERE m.tenant_id = :t';
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'open') {
                $sql .= " AND m.status IN ('new','in_review','assigned','in_progress')";
            } else {
                $sql .= ' AND m.status = :s';
                $params[':s'] = $filters['status'];
            }
        }
        if (!empty($filters['priority'])) {
            $sql .= ' AND m.priority = :pr';
            $params[':pr'] = $filters['priority'];
        }
        if (!empty($filters['property_id'])) {
            $sql .= ' AND m.property_id = :pid';
            $params[':pid'] = (int) $filters['property_id'];
        }
        if ($assigneeId) {
            $sql .= ' AND EXISTS (SELECT 1 FROM work_orders w WHERE w.maintenance_request_id = m.id AND w.tenant_id = m.tenant_id AND w.assigned_to_user_id = :a)';
            $params[':a'] = (int) $assigneeId;
        }
        if ($scope !== null) {
            $sql .= $scope ? ' AND m.property_id IN (' . implode(',', array_map('intval', $scope)) . ')' : ' AND 1=0';
        }
        return array($sql, $params);
    }

    public function detail($id)
    {
        $stmt = $this->query('SELECT m.*, p.name AS property_name, u.unit_number, r.primary_contact_name AS renter_name, r.phone AS renter_phone,
                                     rb.name AS requested_by_name
                              FROM maintenance_requests m
                              JOIN properties p ON p.id = m.property_id
                              LEFT JOIN units u ON u.id = m.unit_id
                              LEFT JOIN tenant_renters r ON r.id = m.tenant_renter_id
                              LEFT JOIN users rb ON rb.id = m.requested_by_user_id
                              WHERE m.id = :id AND m.tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
        return $stmt->fetch() ?: null;
    }

    public function comments($id, $includeInternal)
    {
        $sql = 'SELECT c.*, u.name AS user_name, u.role AS user_role FROM maintenance_comments c LEFT JOIN users u ON u.id = c.user_id
                WHERE c.maintenance_request_id = :id AND c.tenant_id = :t';
        if (!$includeInternal) {
            $sql .= ' AND c.is_internal = 0';
        }
        return $this->query($sql . ' ORDER BY c.id', array(':id' => $id, ':t' => $this->tenantId()))->fetchAll();
    }

    public function addComment($id, $userId, $comment, $internal)
    {
        $this->query('INSERT INTO maintenance_comments (tenant_id, maintenance_request_id, user_id, comment, is_internal, created_at, updated_at)
                      VALUES (:t, :m, :u, :c, :i, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            array(':t' => $this->tenantId(), ':m' => $id, ':u' => $userId, ':c' => $comment, ':i' => $internal ? 1 : 0));
        $this->query('UPDATE maintenance_requests SET updated_at = UTC_TIMESTAMP() WHERE id = :id AND tenant_id = :t', array(':id' => $id, ':t' => $this->tenantId()));
    }

    public function files($id)
    {
        $files = new MaintenanceFile();
        return $files->all(array('maintenance_request_id' => $id), 'id DESC');
    }

    public function forRenter($renterId)
    {
        return $this->query('SELECT m.*, p.name AS property_name, u.unit_number FROM maintenance_requests m
                             JOIN properties p ON p.id = m.property_id LEFT JOIN units u ON u.id = m.unit_id
                             WHERE m.tenant_renter_id = :r AND m.tenant_id = :t ORDER BY m.created_at DESC',
            array(':r' => $renterId, ':t' => $this->tenantId()))->fetchAll();
    }
}
