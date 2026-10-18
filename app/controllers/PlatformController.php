<?php
// FILE: /app/controllers/PlatformController.php
// SaaS owner console. platform_admin has no tenant, so all queries here are explicit.

class PlatformController extends Controller
{
    public static function setting($key, $default = null)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT setting_value FROM platform_settings WHERE setting_key = :k');
        $stmt->execute(array(':k' => $key));
        $value = $stmt->fetchColumn();
        return $value === false ? $default : $value;
    }

    public function index()
    {
        $this->requireRole('platform_admin');
        $tenant = new Tenant();
        $tenants = $tenant->listWithPlan();
        $stats = $this->db->query("SELECT
                (SELECT COUNT(*) FROM tenants) AS tenants,
                (SELECT COUNT(*) FROM tenants WHERE is_active = 1) AS active_tenants,
                (SELECT COALESCE(SUM(CASE p.billing_cycle WHEN 'yearly' THEN p.price / 12 ELSE p.price END), 0)
                   FROM tenant_subscriptions s JOIN plans p ON p.id = s.plan_id
                   WHERE s.status = 'active' AND s.id IN (SELECT MAX(id) FROM tenant_subscriptions GROUP BY tenant_id)) AS mrr,
                (SELECT COALESCE(SUM(units_count), 0) FROM tenant_usage) AS units,
                (SELECT COALESCE(SUM(api_calls_this_month), 0) FROM tenant_usage) AS api_calls,
                (SELECT COUNT(*) FROM saas_invoices WHERE status <> 'paid') AS open_invoices")->fetch();
        $this->render('platform/index', array('title' => 'Platform', 'tenants' => $tenants, 'stats' => $stats));
    }

    public function showTenant($id)
    {
        $this->requireRole('platform_admin');
        $tenant = new Tenant();
        $row = $this->findOrFail($tenant, $id);
        $plan = new Plan();
        $users = $this->db->prepare('SELECT id, name, email, role, is_active, last_login_at FROM users WHERE tenant_id = :t ORDER BY role, name');
        $users->execute(array(':t' => $id));
        $invoices = $this->db->prepare('SELECT * FROM saas_invoices WHERE tenant_id = :t ORDER BY due_date DESC');
        $invoices->execute(array(':t' => $id));
        $this->render('platform/tenant', array(
            'title' => $row['company_name'],
            'tenant' => $row,
            'subscription' => $tenant->subscription($id),
            'usage' => $tenant->usage($id),
            'plans' => $plan->all(array(), 'price ASC'),
            'users' => $users->fetchAll(),
            'invoices' => $invoices->fetchAll(),
        ));
    }

    public function updateTenant($id)
    {
        $this->requireRole('platform_admin');
        $this->guardPost();
        $tenant = new Tenant();
        $row = $this->findOrFail($tenant, $id);
        $data = Request::only(array('plan_id', 'status', 'renewal_date', 'is_active'));
        $data['is_active'] = Request::post('is_active') ? 1 : 0;
        $this->validateOrRedirect($data, array(
            'plan_id' => 'required|integer', 'status' => 'required|in:trialing,active,past_due,canceled', 'renewal_date' => 'required|date',
        ), '/platform/tenants/' . $id);
        $plan = new Plan();
        if (!$plan->find($data['plan_id'])) {
            $this->failWith('Choose a valid plan.', '/platform/tenants/' . $id);
        }

        $tenant->update($id, array('is_active' => $data['is_active']));
        $sub = $tenant->subscription($id);
        if ($sub) {
            $stmt = $this->db->prepare('UPDATE tenant_subscriptions SET plan_id = :p, status = :s, renewal_date = :r,
                                        end_date = IF(:s2 = \'canceled\', UTC_DATE(), NULL), updated_at = UTC_TIMESTAMP() WHERE id = :id');
            $stmt->execute(array(':p' => $data['plan_id'], ':s' => $data['status'], ':s2' => $data['status'], ':r' => $data['renewal_date'], ':id' => $sub['id']));
        } else {
            $stmt = $this->db->prepare('INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, start_date, renewal_date, created_at, updated_at)
                                        VALUES (:t, :p, :s, UTC_DATE(), :r, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            $stmt->execute(array(':t' => $id, ':p' => $data['plan_id'], ':s' => $data['status'], ':r' => $data['renewal_date']));
        }
        Tenant::clearCache();
        ActivityLog::record($id, Auth::id(), 'tenant', $id, 'updated',
            'Platform admin set plan #' . (int) $data['plan_id'] . ', status ' . $data['status'] . ($data['is_active'] ? '' : ', tenant suspended'));
        $this->success('Tenant updated.', '/platform/tenants/' . $id);
    }

    public function plans()
    {
        $this->requireRole('platform_admin');
        $plan = new Plan();
        $this->render('platform/plans', array('title' => 'Plans', 'plans' => $plan->all(array(), 'price ASC'), 'features' => explode(',', Plan::FEATURES)));
    }

    public function savePlan()
    {
        $this->requireRole('platform_admin');
        $this->guardPost();
        $data = Request::only(array('id', 'name', 'price', 'billing_cycle', 'max_properties', 'max_units', 'max_users', 'max_storage_mb', 'max_maintenance_requests_per_month'));
        $this->validateOrRedirect($data, array(
            'id' => 'integer', 'name' => 'required|max:100', 'price' => 'required|numeric|gte:0', 'billing_cycle' => 'required|in:monthly,yearly',
            'max_properties' => 'required|integer|gte:0', 'max_units' => 'required|integer|gte:0', 'max_users' => 'required|integer|gte:1',
            'max_storage_mb' => 'required|integer|gte:0', 'max_maintenance_requests_per_month' => 'required|integer|gte:0',
        ), '/platform/plans');
        $features = array();
        $posted = (array) Request::post('features', array());
        foreach (explode(',', Plan::FEATURES) as $f) {
            $features[$f] = in_array($f, $posted, true);
        }
        $row = array(
            'name' => $data['name'], 'price' => $data['price'], 'billing_cycle' => $data['billing_cycle'],
            'max_properties' => (int) $data['max_properties'], 'max_units' => (int) $data['max_units'], 'max_users' => (int) $data['max_users'],
            'max_storage_bytes' => (int) $data['max_storage_mb'] * 1048576, 'max_maintenance_requests_per_month' => (int) $data['max_maintenance_requests_per_month'],
            'features_json' => json_encode($features), 'is_active' => Request::post('is_active') ? 1 : 0,
        );
        $plan = new Plan();
        if (!empty($data['id'])) {
            $this->findOrFail($plan, $data['id']);
            $plan->update($data['id'], $row);
        } else {
            $plan->create($row);
        }
        ActivityLog::record(null, Auth::id(), 'plan', isset($data['id']) ? (int) $data['id'] : null, 'updated', 'Plan saved: ' . $data['name']);
        $this->success('Plan saved.', '/platform/plans');
    }

    public function settings()
    {
        $this->requireRole('platform_admin');
        $rows = $this->db->query('SELECT setting_key, setting_value FROM platform_settings ORDER BY setting_key')->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->render('platform/settings', array('title' => 'Platform settings', 'settings' => $rows));
    }

    public function saveSettings()
    {
        $this->requireRole('platform_admin');
        $this->guardPost();
        $data = Request::only(array('trial_days', 'support_email'));
        $this->validateOrRedirect($data, array('trial_days' => 'required|integer|gte:0|lte:365', 'support_email' => 'required|email'), '/platform/settings');
        $stmt = $this->db->prepare('INSERT INTO platform_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, UTC_TIMESTAMP())
                                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()');
        foreach ($data as $k => $v) {
            $stmt->execute(array(':k' => $k, ':v' => $v));
        }
        $this->success('Settings saved.', '/platform/settings');
    }
}
