<?php
// FILE: /app/models/WorkOrder.php
// Completing (or billing) a work order posts its cost: Dr Repairs & Maintenance / Cr Accounts Payable.

class WorkOrder extends Model
{
    protected $table = 'work_orders';
    protected $fillable = array('maintenance_request_id', 'vendor_id', 'assigned_to_user_id', 'scheduled_date', 'completed_date',
        'labor_cost', 'materials_cost', 'total_cost', 'currency', 'status', 'notes');

    public static function statusOptions()
    {
        return array('open' => 'Open', 'in_progress' => 'In progress', 'completed' => 'Completed', 'billed' => 'Billed', 'canceled' => 'Canceled');
    }

    public function forRequest($requestId)
    {
        return $this->query('SELECT w.*, v.name AS vendor_name, u.name AS assignee_name FROM work_orders w
                             LEFT JOIN vendors v ON v.id = w.vendor_id LEFT JOIN users u ON u.id = w.assigned_to_user_id
                             WHERE w.maintenance_request_id = :m AND w.tenant_id = :t ORDER BY w.id',
            array(':m' => $requestId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function save($id, $data)
    {
        $data['total_cost'] = MoneyHelper::add($data['labor_cost'], $data['materials_cost']);
        if (in_array($data['status'], array('completed', 'billed'), true) && empty($data['completed_date'])) {
            $data['completed_date'] = gmdate('Y-m-d');
        }
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        return $db->transaction(function () use ($id, $data, $tenantId) {
            if ($id) {
                $this->update($id, $data);
            } else {
                $id = $this->create($data);
            }
            $this->postCostIfDone($id);
            return $id;
        });
    }

    private function postCostIfDone($id)
    {
        $tenantId = $this->tenantId();
        $wo = $this->query('SELECT w.*, m.property_id, m.unit_id, m.lease_id FROM work_orders w JOIN maintenance_requests m ON m.id = w.maintenance_request_id
                            WHERE w.id = :id AND w.tenant_id = :t', array(':id' => $id, ':t' => $tenantId))->fetch();
        if (!$wo || !in_array($wo['status'], array('completed', 'billed'), true) || GlTransaction::isPosted($tenantId, 'work_order', $id)) {
            return;
        }
        GlTransaction::post($tenantId, $wo['completed_date'], 'Work order #' . $id, ChartOfAccount::MAINTENANCE_EXPENSE, ChartOfAccount::PAYABLE,
            $wo['total_cost'], array('property_id' => $wo['property_id'], 'unit_id' => $wo['unit_id'], 'lease_id' => $wo['lease_id']), 'work_order', $id);
    }

    public function assignedTo($userId)
    {
        return $this->query("SELECT w.*, m.title, m.priority, p.name AS property_name, u.unit_number FROM work_orders w
                             JOIN maintenance_requests m ON m.id = w.maintenance_request_id
                             JOIN properties p ON p.id = m.property_id LEFT JOIN units u ON u.id = m.unit_id
                             WHERE w.tenant_id = :t AND w.assigned_to_user_id = :u AND w.status IN ('open','in_progress')
                             ORDER BY w.scheduled_date IS NULL, w.scheduled_date", array(':t' => $this->tenantId(), ':u' => $userId))->fetchAll();
    }
}
