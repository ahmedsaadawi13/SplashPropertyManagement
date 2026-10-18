<?php
// FILE: /app/models/Tenant.php
// A SaaS customer (property management company): subscription, plan limits, usage.

class Tenant extends Model
{
    protected $table = 'tenants';
    protected $tenantColumn = null;
    protected $fillable = array('company_name', 'contact_name', 'email', 'phone', 'address', 'timezone', 'default_currency', 'is_active');

    private static $planCache = array();

    // Latest subscription joined with its plan limits.
    public function subscription($tenantId)
    {
        if (isset(self::$planCache[$tenantId])) {
            return self::$planCache[$tenantId];
        }
        $stmt = $this->query('SELECT s.*, p.name AS plan_name, p.price, p.billing_cycle, p.max_properties, p.max_units, p.max_users,
                                     p.max_storage_bytes, p.max_maintenance_requests_per_month, p.features_json
                              FROM tenant_subscriptions s JOIN plans p ON p.id = s.plan_id
                              WHERE s.tenant_id = :t ORDER BY s.id DESC LIMIT 1', array(':t' => $tenantId));
        $row = $stmt->fetch() ?: null;
        self::$planCache[$tenantId] = $row;
        return $row;
    }

    public static function clearCache()
    {
        self::$planCache = array();
    }

    // Writes are blocked when there is no subscription, it is past_due/canceled, or the trial ended.
    public function isReadOnly($tenantId)
    {
        $sub = $this->subscription($tenantId);
        if (!$sub) {
            return true;
        }
        if ($sub['status'] === 'active') {
            return false;
        }
        if ($sub['status'] === 'trialing') {
            return $sub['renewal_date'] < gmdate('Y-m-d');
        }
        return true;
    }

    public function hasFeature($tenantId, $feature)
    {
        $sub = $this->subscription($tenantId);
        $features = $sub ? json_decode((string) $sub['features_json'], true) : array();
        return !empty($features[$feature]);
    }

    public function usage($tenantId)
    {
        $this->refreshUsage($tenantId);
        $stmt = $this->query('SELECT * FROM tenant_usage WHERE tenant_id = :t', array(':t' => $tenantId));
        return $stmt->fetch();
    }

    // Counts that can be derived are recomputed; counters (API calls, maintenance this month, storage) are kept.
    public function refreshUsage($tenantId)
    {
        $this->query('INSERT IGNORE INTO tenant_usage (tenant_id, updated_at) VALUES (:t, UTC_TIMESTAMP())', array(':t' => $tenantId));
        $this->query('UPDATE tenant_usage SET
                        properties_count = (SELECT COUNT(*) FROM properties WHERE tenant_id = :t1),
                        units_count = (SELECT COUNT(*) FROM units WHERE tenant_id = :t2),
                        active_leases_count = (SELECT COUNT(*) FROM leases WHERE tenant_id = :t3 AND status = \'active\'),
                        updated_at = UTC_TIMESTAMP()
                      WHERE tenant_id = :t4', array(':t1' => $tenantId, ':t2' => $tenantId, ':t3' => $tenantId, ':t4' => $tenantId));
    }

    // Returns null when allowed, or a human-readable reason when the plan limit is reached.
    public function quotaError($tenantId, $resource, $adding = 1)
    {
        $sub = $this->subscription($tenantId);
        if (!$sub) {
            return 'Your account has no subscription plan.';
        }
        switch ($resource) {
            case 'properties':
                $used = $this->countWhere('properties', $tenantId);
                $limit = (int) $sub['max_properties'];
                break;
            case 'units':
                $used = $this->countWhere('units', $tenantId);
                $limit = (int) $sub['max_units'];
                break;
            case 'users':
                $stmt = $this->query("SELECT COUNT(*) FROM users WHERE tenant_id = :t AND is_active = 1 AND role NOT IN ('tenant_user','owner_user')", array(':t' => $tenantId));
                $used = (int) $stmt->fetchColumn();
                $limit = (int) $sub['max_users'];
                break;
            case 'maintenance':
                $stmt = $this->query('SELECT COUNT(*) FROM maintenance_requests WHERE tenant_id = :t AND created_at >= :m',
                    array(':t' => $tenantId, ':m' => gmdate('Y-m-01 00:00:00')));
                $used = (int) $stmt->fetchColumn();
                $limit = (int) $sub['max_maintenance_requests_per_month'];
                break;
            default:
                throw new InvalidArgumentException('Unknown quota resource');
        }
        if ($used + $adding > $limit) {
            return 'Your ' . $sub['plan_name'] . ' plan allows ' . $limit . ' ' . ($resource === 'maintenance' ? 'maintenance requests per month' : $resource)
                . ' and you are using ' . $used . '. Upgrade your plan to add more.';
        }
        return null;
    }

    public function hasStorageFor($tenantId, $bytes)
    {
        $sub = $this->subscription($tenantId);
        if (!$sub) {
            return false;
        }
        $stmt = $this->query('SELECT storage_bytes_used FROM tenant_usage WHERE tenant_id = :t', array(':t' => $tenantId));
        return ((int) $stmt->fetchColumn() + $bytes) <= (int) $sub['max_storage_bytes'];
    }

    public function addStorage($tenantId, $bytes)
    {
        $this->query('UPDATE tenant_usage SET storage_bytes_used = GREATEST(0, CAST(storage_bytes_used AS SIGNED) + :b), updated_at = UTC_TIMESTAMP() WHERE tenant_id = :t',
            array(':b' => (int) $bytes, ':t' => $tenantId));
    }

    public function incrementCounter($tenantId, $column)
    {
        if (!in_array($column, array('api_calls_this_month', 'maintenance_requests_this_month'), true)) {
            throw new InvalidArgumentException('Invalid counter');
        }
        $this->query("UPDATE tenant_usage SET $column = $column + 1, updated_at = UTC_TIMESTAMP() WHERE tenant_id = :t", array(':t' => $tenantId));
    }

    public function activeIds()
    {
        return array_map('intval', $this->query('SELECT id FROM tenants WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN));
    }

    // Platform-admin listing with plan and usage.
    public function listWithPlan()
    {
        return $this->query('SELECT t.*, s.status AS subscription_status, s.renewal_date, p.name AS plan_name,
                                    u.properties_count, u.units_count, u.active_leases_count, u.api_calls_this_month, u.storage_bytes_used
                             FROM tenants t
                             LEFT JOIN tenant_subscriptions s ON s.id = (SELECT MAX(id) FROM tenant_subscriptions WHERE tenant_id = t.id)
                             LEFT JOIN plans p ON p.id = s.plan_id
                             LEFT JOIN tenant_usage u ON u.tenant_id = t.id
                             ORDER BY t.company_name')->fetchAll();
    }

    // Creates a tenant with its first admin user, usage row, trial subscription and chart of accounts.
    public function register($companyName, $timezone, $currency, $adminName, $adminEmail, $password, $planId, $trialDays)
    {
        $db = Database::getInstance();
        return $db->transaction(function () use ($companyName, $timezone, $currency, $adminName, $adminEmail, $password, $planId, $trialDays) {
            $now = gmdate('Y-m-d H:i:s');
            $tenantId = $this->create(array(
                'company_name' => $companyName, 'contact_name' => $adminName, 'email' => $adminEmail,
                'timezone' => $timezone, 'default_currency' => $currency, 'is_active' => 1,
            ));
            $this->query('INSERT INTO users (tenant_id, name, email, password, role, is_active, created_at, updated_at)
                          VALUES (:t, :n, :e, :p, \'tenant_admin\', 1, :now, :now2)', array(
                ':t' => $tenantId, ':n' => $adminName, ':e' => strtolower($adminEmail),
                ':p' => password_hash($password, PASSWORD_DEFAULT), ':now' => $now, ':now2' => $now,
            ));
            $userId = (int) $this->db->lastInsertId();
            $this->query('INSERT INTO tenant_usage (tenant_id, updated_at) VALUES (:t, :now)', array(':t' => $tenantId, ':now' => $now));
            $this->query('INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, start_date, renewal_date, created_at, updated_at)
                          VALUES (:t, :p, \'trialing\', UTC_DATE(), DATE_ADD(UTC_DATE(), INTERVAL :d DAY), :now, :now2)',
                array(':t' => $tenantId, ':p' => $planId, ':d' => (int) $trialDays, ':now' => $now, ':now2' => $now));
            ChartOfAccount::seedDefaults($tenantId);
            ActivityLog::record($tenantId, $userId, 'tenant', $tenantId, 'created', 'Tenant registered: ' . $companyName);
            return array('tenant_id' => $tenantId, 'user_id' => $userId);
        });
    }

    private function countWhere($table, $tenantId)
    {
        $stmt = $this->query("SELECT COUNT(*) FROM $table WHERE tenant_id = :t", array(':t' => $tenantId));
        return (int) $stmt->fetchColumn();
    }
}
