<?php
// FILE: /app/models/Plan.php

class Plan extends Model {
    protected $table = 'plans';
    protected $tenantColumn = null;

    public function getActivePublic() {
        $sql = "SELECT * FROM plans WHERE is_active = 1 ORDER BY price ASC";
        $stmt = $this->query($sql);
        return $stmt->fetchAll();
    }

    public function getFeatures($planId) {
        $plan = $this->find($planId);
        if ($plan && isset($plan['features_json'])) {
            return json_decode($plan['features_json'], true);
        }
        return [];
    }
}
