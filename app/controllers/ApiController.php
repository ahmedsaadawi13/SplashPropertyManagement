<?php
// FILE: /app/controllers/ApiController.php
// Stateless JSON API authenticated by X-API-KEY. No session is started for /api routes.
// Errors: {"status":"error","message":"...","code":400}

class ApiController extends Controller
{
    protected $tenantId;

    public function __construct()
    {
        parent::__construct();
        $key = TenantApiKey::findActiveByKey(Request::header('X-API-KEY'));
        if (!$key) {
            Response::apiError('Invalid or missing API key', 401);
        }
        $this->tenantId = (int) $key['tenant_id'];
        Auth::actAsTenant($this->tenantId);

        $tenant = new Tenant();
        if (!$tenant->hasFeature($this->tenantId, 'api_access')) {
            Response::apiError('API access is not included in your plan', 403);
        }
        $this->rateLimit();
        $tenant->incrementCounter($this->tenantId, 'api_calls_this_month');
        if (Request::method() !== 'GET' && $tenant->isReadOnly($this->tenantId)) {
            Response::apiError('Subscription inactive: account is read-only', 402);
        }
    }

    // Fixed one-minute window per tenant, counted atomically in the database.
    protected function rateLimit()
    {
        $limit = (int) config('api_rate_limit_per_minute', 60);
        $window = gmdate('Y-m-d H:i:00');
        $this->db->prepare('INSERT INTO api_rate_limits (tenant_id, window_start, request_count) VALUES (:t, :w, 1)
                            ON DUPLICATE KEY UPDATE request_count = request_count + 1')
            ->execute(array(':t' => $this->tenantId, ':w' => $window));
        $stmt = $this->db->prepare('SELECT request_count FROM api_rate_limits WHERE tenant_id = :t AND window_start = :w');
        $stmt->execute(array(':t' => $this->tenantId, ':w' => $window));
        $count = (int) $stmt->fetchColumn();
        header('X-RateLimit-Limit: ' . $limit);
        header('X-RateLimit-Remaining: ' . max(0, $limit - $count));
        if ($count > $limit) {
            header('Retry-After: ' . (60 - (int) gmdate('s')));
            Response::apiError('Rate limit exceeded', 429);
        }
    }

    protected function ok($data, $code = 200)
    {
        Response::json(array('status' => 'success', 'data' => $data), $code);
    }

    protected function validate($data, $rules)
    {
        $v = new ValidationHelper();
        if (!$v->validate($data, $rules)) {
            Response::apiError($v->getFirstError(), 422);
        }
    }

    protected function body()
    {
        $data = Request::json();
        if (!is_array($data)) {
            Response::apiError('Request body must be a JSON object', 400);
        }
        return $data;
    }

    private static function propertyFields($p)
    {
        return array(
            'id' => (int) $p['id'], 'name' => $p['name'], 'code' => $p['code'], 'type' => $p['type'],
            'address_line1' => $p['address_line1'], 'address_line2' => $p['address_line2'], 'city' => $p['city'], 'state' => $p['state'],
            'postal_code' => $p['postal_code'], 'country' => $p['country'], 'timezone' => $p['timezone'], 'is_active' => (bool) $p['is_active'],
        );
    }

    public function properties()
    {
        $property = new Property();
        $this->ok(array_map(array('ApiController', 'propertyFields'), $property->all(array('is_active' => 1), 'name ASC')));
    }

    public function property($id)
    {
        $property = new Property();
        $row = $property->find($id);
        if (!$row) {
            Response::apiError('Property not found', 404);
        }
        $this->ok(self::propertyFields($row));
    }

    public function propertyUnits($id)
    {
        $property = new Property();
        if (!$property->find($id)) {
            Response::apiError('Property not found', 404);
        }
        $unit = new Unit();
        $units = array_map(function ($u) {
            return array(
                'id' => (int) $u['id'], 'unit_number' => $u['unit_number'], 'unit_type' => $u['unit_type'], 'building_id' => $u['building_id'] ? (int) $u['building_id'] : null,
                'bedrooms' => (int) $u['bedrooms'], 'bathrooms' => (float) $u['bathrooms'], 'area_sq_m' => $u['area_sq_m'] === null ? null : (float) $u['area_sq_m'],
                'floor' => $u['floor'] === null ? null : (int) $u['floor'], 'status' => $u['status'],
                'market_rent_amount' => $u['market_rent_amount'], 'market_rent_currency' => $u['market_rent_currency'],
            );
        }, $unit->all(array('property_id' => $id, 'is_active' => 1), 'unit_number ASC'));
        $this->ok($units);
    }

    public function createLease()
    {
        $data = $this->body();
        $this->validate($data, array(
            'property_id' => 'required|integer', 'unit_id' => 'required|integer',
            'tenant.name' => 'required|max:150', 'tenant.email' => 'required|email|max:190', 'tenant.phone' => 'phone',
            'lease.start_date' => 'required|date', 'lease.end_date' => 'required|date|after_or_equal:lease.start_date',
            'lease.rent_amount' => 'required|numeric|gt:0', 'lease.currency' => 'currency',
            'lease.rent_frequency' => 'in:monthly,quarterly,yearly', 'lease.billing_day_of_month' => 'integer|gte:1|lte:28',
            'lease.deposit_amount' => 'numeric|gte:0',
        ));
        $unit = new Unit();
        $u = $unit->find($data['unit_id']);
        if (!$u || (int) $u['property_id'] !== (int) $data['property_id'] || !$u['is_active']) {
            Response::apiError('Unit not found in this property', 404);
        }
        if ($unit->hasActiveLease($u['id'])) {
            Response::apiError('Unit already has an active lease', 409);
        }
        $l = $data['lease'];
        $currency = isset($l['currency']) ? $l['currency'] : 'USD';
        $activate = !empty($data['activate']);

        $db = Database::getInstance();
        try {
            $result = $db->transaction(function () use ($data, $l, $u, $currency) {
                $renter = new Renter();
                $renterId = $renter->create(array(
                    'primary_contact_name' => trim($data['tenant']['name']), 'email' => strtolower(trim($data['tenant']['email'])),
                    'phone' => isset($data['tenant']['phone']) ? trim($data['tenant']['phone']) : null,
                ));
                $lease = new Lease();
                $number = $lease->nextNumber();
                $leaseId = $lease->create(array(
                    'property_id' => (int) $u['property_id'], 'unit_id' => (int) $u['id'], 'tenant_renter_id' => $renterId, 'lease_number' => $number,
                    'start_date' => $l['start_date'], 'end_date' => $l['end_date'], 'rent_amount' => $l['rent_amount'], 'rent_currency' => $currency,
                    'rent_frequency' => isset($l['rent_frequency']) ? $l['rent_frequency'] : 'monthly',
                    'deposit_amount' => isset($l['deposit_amount']) ? $l['deposit_amount'] : 0, 'deposit_currency' => $currency,
                    'billing_day_of_month' => isset($l['billing_day_of_month']) ? (int) $l['billing_day_of_month'] : 1,
                    'status' => 'draft', 'late_fee_type' => 'none', 'late_fee_value' => 0,
                ));
                return array('lease_id' => $leaseId, 'tenant_id' => $renterId, 'lease_number' => $number);
            });
            ActivityLog::record($this->tenantId, null, 'lease', $result['lease_id'], 'created', 'Lease ' . $result['lease_number'] . ' created via API');
            if ($activate) {
                $lease = new Lease();
                $lease->activate($result['lease_id']);
            }
        } catch (DomainException $e) {
            Response::apiError($e->getMessage(), 409);
        }
        $result['status'] = $activate ? 'active' : 'draft';
        $this->ok($result, 201);
    }

    public function leaseBalance($id)
    {
        $lease = new Lease();
        $row = $lease->find($id);
        if (!$row) {
            Response::apiError('Lease not found', 404);
        }
        $this->ok(array('lease_id' => (int) $id, 'lease_number' => $row['lease_number'], 'status' => $row['status'], 'currency' => $row['rent_currency']) + $lease->balance($id));
    }

    public function createMaintenance()
    {
        $data = $this->body();
        $this->validate($data, array(
            'property_id' => 'required|integer', 'unit_id' => 'integer', 'title' => 'required|max:255', 'description' => 'required|max:5000',
            'category' => 'required|in:plumbing,electrical,hvac,general,other', 'priority' => 'required|in:low,normal,high,emergency',
        ));
        $property = new Property();
        if (!$property->find($data['property_id'])) {
            Response::apiError('Property not found', 404);
        }
        $row = array(
            'property_id' => (int) $data['property_id'], 'category' => $data['category'], 'priority' => $data['priority'],
            'title' => trim($data['title']), 'description' => trim($data['description']), 'requested_via' => 'api',
        );
        if (!empty($data['unit_id'])) {
            $unit = new Unit();
            $u = $unit->find($data['unit_id']);
            if (!$u || (int) $u['property_id'] !== (int) $data['property_id']) {
                Response::apiError('Unit not found in this property', 404);
            }
            $row['unit_id'] = (int) $u['id'];
            $lease = new Lease();
            $active = $lease->first(array('unit_id' => $u['id'], 'status' => 'active'));
            if ($active) {
                $row['lease_id'] = (int) $active['id'];
                $row['tenant_renter_id'] = (int) $active['tenant_renter_id'];
            }
        }
        $model = new MaintenanceRequest();
        try {
            $id = $model->createRequest($row);
        } catch (DomainException $e) {
            Response::apiError($e->getMessage(), 403);
        }
        $this->ok(array('request_id' => $id, 'status' => 'new'), 201);
    }
}
