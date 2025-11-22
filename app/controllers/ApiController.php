<?php
// FILE: /app/controllers/ApiController.php

class ApiController extends Controller {
    protected $apiTenantId;

    public function __construct() {
        parent::__construct();
        $this->authenticateApi();
    }

    protected function authenticateApi() {
        $apiKey = Request::header('X-API-KEY');

        if (!$apiKey) {
            $this->error('API key required', 401);
            exit;
        }

        $apiKeyModel = $this->model('TenantApiKey');
        $keyData = $apiKeyModel->verify($apiKey);

        if (!$keyData) {
            $this->error('Invalid API key', 401);
            exit;
        }

        $this->apiTenantId = $keyData['tenant_id'];
        Session::set('tenant_id', $this->apiTenantId);

        $this->incrementApiUsage();
    }

    protected function incrementApiUsage() {
        try {
            $sql = "UPDATE tenant_usage SET api_calls_this_month = api_calls_this_month + 1 WHERE tenant_id = :tenant_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':tenant_id' => $this->apiTenantId]);
        } catch (Exception $e) {
            error_log("Failed to increment API usage: " . $e->getMessage());
        }
    }

    public function getProperties() {
        $propertyModel = $this->model('Property');
        $properties = $propertyModel->all(['is_active' => 1]);

        $this->success($properties);
    }

    public function getProperty($id) {
        $propertyModel = $this->model('Property');
        $property = $propertyModel->find($id);

        if (!$property) {
            $this->error('Property not found', 404);
        }

        $this->success($property);
    }

    public function getPropertyUnits($id) {
        $unitModel = $this->model('Unit');
        $units = $unitModel->getByProperty($id);

        $this->success($units);
    }

    public function createLease() {
        $data = Request::json();

        if (!$data) {
            $this->error('Invalid JSON data', 400);
        }

        $validator = new ValidationHelper();
        $valid = $validator->validate($data, [
            'property_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'tenant.name' => 'required',
            'tenant.email' => 'required|email',
            'lease.start_date' => 'required|date',
            'lease.end_date' => 'required|date',
            'lease.rent_amount' => 'required|numeric'
        ]);

        if (!$valid) {
            $this->error($validator->getFirstError(), 400);
        }

        try {
            $db = Database::getInstance();
            $db->beginTransaction();

            $tenantModel = $this->model('TenantRenter');
            $tenantId = $tenantModel->create([
                'primary_contact_name' => $data['tenant']['name'],
                'email' => $data['tenant']['email'],
                'phone' => $data['tenant']['phone'] ?? null
            ]);

            $leaseModel = $this->model('Lease');
            $leaseData = [
                'property_id' => $data['property_id'],
                'unit_id' => $data['unit_id'],
                'tenant_id' => $tenantId,
                'lease_number' => 'LSE-' . time() . '-' . rand(1000, 9999),
                'start_date' => $data['lease']['start_date'],
                'end_date' => $data['lease']['end_date'],
                'rent_amount' => $data['lease']['rent_amount'],
                'rent_currency' => $data['lease']['currency'] ?? 'USD',
                'rent_frequency' => $data['lease']['frequency'] ?? 'monthly',
                'billing_day_of_month' => $data['lease']['billing_day_of_month'] ?? 1,
                'status' => 'draft'
            ];

            $leaseId = $leaseModel->create($leaseData);

            $db->commit();

            $this->success([
                'lease_id' => $leaseId,
                'tenant_id' => $tenantId
            ], 'Lease created successfully');

        } catch (Exception $e) {
            $db->rollback();
            error_log("API create lease error: " . $e->getMessage());
            $this->error('Failed to create lease', 500);
        }
    }

    public function getLeaseBalance($id) {
        $leaseModel = $this->model('Lease');
        $lease = $leaseModel->find($id);

        if (!$lease) {
            $this->error('Lease not found', 404);
        }

        $balance = $leaseModel->getBalance($id);

        $this->success($balance);
    }

    public function createMaintenanceRequest() {
        $data = Request::json();

        if (!$data) {
            $this->error('Invalid JSON data', 400);
        }

        $validator = new ValidationHelper();
        $valid = $validator->validate($data, [
            'property_id' => 'required|integer',
            'title' => 'required',
            'description' => 'required',
            'category' => 'required|in:plumbing,electrical,hvac,general,other',
            'priority' => 'required|in:low,normal,high,emergency'
        ]);

        if (!$valid) {
            $this->error($validator->getFirstError(), 400);
        }

        $maintenanceModel = $this->model('MaintenanceRequest');
        $requestData = [
            'property_id' => $data['property_id'],
            'unit_id' => $data['unit_id'] ?? null,
            'category' => $data['category'],
            'priority' => $data['priority'],
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'new',
            'requested_via' => 'api'
        ];

        $id = $maintenanceModel->create($requestData);

        $this->success([
            'request_id' => $id
        ], 'Maintenance request created successfully');
    }
}
