<?php
// FILE: /app/models/Plan.php

class Plan extends Model
{
    protected $table = 'plans';
    protected $tenantColumn = null;
    protected $fillable = array('name', 'price', 'billing_cycle', 'max_properties', 'max_units', 'max_users',
        'max_storage_bytes', 'max_maintenance_requests_per_month', 'features_json', 'is_active');

    const FEATURES = 'tenant_portal,owner_portal,online_payments,advanced_reports,api_access';

    public function active()
    {
        return $this->all(array('is_active' => 1), 'price ASC');
    }

    public static function features($plan)
    {
        $decoded = json_decode((string) $plan['features_json'], true);
        return is_array($decoded) ? $decoded : array();
    }
}
