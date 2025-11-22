<?php
// FILE: /app/models/WorkOrder.php

class WorkOrder extends Model {
    protected $table = 'work_orders';

    public function getByMaintenanceRequest($requestId) {
        return $this->all(['maintenance_request_id' => $requestId]);
    }
}
