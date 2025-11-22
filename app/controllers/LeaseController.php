<?php
// FILE: /app/controllers/LeaseController.php

class LeaseController extends Controller {
    public function index() {
        $this->checkRole(['tenant_admin', 'property_manager', 'accountant']);

        $leaseModel = $this->model('Lease');
        $page = Request::get('page', 1);
        $status = Request::get('status');

        $conditions = [];
        if ($status) {
            $conditions['status'] = $status;
        }

        $total = $leaseModel->count($conditions);
        $paginator = new PaginatorHelper($total, 20, $page);
        $leases = $leaseModel->all($conditions, 'created_at DESC', $paginator->getLimit(), $paginator->getOffset());

        $this->view->render('leases.index', [
            'leases' => $leases,
            'paginator' => $paginator,
            'currentStatus' => $status
        ]);
    }

    public function show($id) {
        $this->checkRole(['tenant_admin', 'property_manager', 'accountant']);

        $leaseModel = $this->model('Lease');
        $lease = $leaseModel->getWithDetails($id);

        if (!$lease) {
            Response::notFound();
        }

        $balance = $leaseModel->getBalance($id);

        $invoiceModel = $this->model('Invoice');
        $invoices = $invoiceModel->all(['lease_id' => $id], 'due_date DESC');

        $paymentModel = $this->model('PaymentLease');
        $payments = $paymentModel->getByLease($id);

        $this->view->render('leases.show', [
            'lease' => $lease,
            'balance' => $balance,
            'invoices' => $invoices,
            'payments' => $payments
        ]);
    }

    public function create() {
        $this->checkRole(['tenant_admin', 'property_manager']);

        $propertyModel = $this->model('Property');
        $properties = $propertyModel->all(['is_active' => 1]);

        $unitModel = $this->model('Unit');
        $units = $unitModel->getAvailable();

        $tenantModel = $this->model('TenantRenter');
        $tenants = $tenantModel->all([], 'primary_contact_name ASC');

        $this->view->render('leases.create', [
            'properties' => $properties,
            'units' => $units,
            'tenants' => $tenants,
            'csrf_token' => CSRF::getToken()
        ]);
    }

    public function store() {
        $this->checkRole(['tenant_admin', 'property_manager']);
        CSRF::verify();

        $validator = new ValidationHelper();
        $valid = $validator->validate(Request::post(), [
            'property_id' => 'required|integer',
            'unit_id' => 'required|integer',
            'tenant_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'rent_amount' => 'required|numeric',
            'rent_frequency' => 'required|in:monthly,quarterly,yearly'
        ]);

        if (!$valid) {
            Session::flash('error', $validator->getFirstError());
            Response::redirect('/leases/create');
        }

        $leaseModel = $this->model('Lease');
        $data = Request::only([
            'property_id', 'unit_id', 'tenant_id', 'lease_number',
            'start_date', 'end_date', 'rent_amount', 'rent_currency',
            'rent_frequency', 'deposit_amount', 'deposit_currency',
            'billing_day_of_month', 'late_fee_type', 'late_fee_value', 'notes'
        ]);

        $data['status'] = 'draft';
        $data['rent_currency'] = $data['rent_currency'] ?? 'USD';
        $data['deposit_currency'] = $data['deposit_currency'] ?? 'USD';

        $id = $leaseModel->create($data);

        $this->logActivity('lease', $id, 'created', 'Lease created');

        Session::flash('success', 'Lease created successfully');
        Response::redirect("/leases/$id");
    }

    public function activate($id) {
        $this->checkRole(['tenant_admin', 'property_manager']);
        CSRF::verify();

        $leaseModel = $this->model('Lease');
        $lease = $leaseModel->find($id);

        if (!$lease) {
            Response::notFound();
        }

        $leaseModel->update($id, ['status' => 'active']);

        $unitModel = $this->model('Unit');
        $unitModel->markOccupied($lease['unit_id']);

        $this->generateRentSchedule($id);

        $this->logActivity('lease', $id, 'status_changed', 'Lease activated');

        Session::flash('success', 'Lease activated successfully');
        Response::redirect("/leases/$id");
    }

    protected function generateRentSchedule($leaseId) {
        $leaseModel = $this->model('Lease');
        $lease = $leaseModel->find($leaseId);

        if (!$lease) {
            return false;
        }

        $rentScheduleModel = $this->model('RentSchedule');

        $startDate = new DateTime($lease['start_date']);
        $endDate = new DateTime($lease['end_date']);
        $billingDay = $lease['billing_day_of_month'] ?? 1;

        while ($startDate <= $endDate) {
            $dueDate = clone $startDate;
            $dueDate->setDate($dueDate->format('Y'), $dueDate->format('m'), $billingDay);

            if ($dueDate < $startDate) {
                $dueDate->modify('+1 month');
            }

            if ($dueDate > $endDate) {
                break;
            }

            $periodStart = clone $dueDate;
            $periodEnd = clone $dueDate;

            if ($lease['rent_frequency'] === 'monthly') {
                $periodEnd->modify('+1 month -1 day');
            } elseif ($lease['rent_frequency'] === 'quarterly') {
                $periodEnd->modify('+3 months -1 day');
            } elseif ($lease['rent_frequency'] === 'yearly') {
                $periodEnd->modify('+1 year -1 day');
            }

            if ($periodEnd > $endDate) {
                $periodEnd = clone $endDate;
            }

            $rentScheduleModel->create([
                'lease_id' => $leaseId,
                'period_start_date' => $periodStart->format('Y-m-d'),
                'period_end_date' => $periodEnd->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'amount_due' => $lease['rent_amount'],
                'currency' => $lease['rent_currency'],
                'status' => 'pending'
            ]);

            if ($lease['rent_frequency'] === 'monthly') {
                $startDate->modify('+1 month');
            } elseif ($lease['rent_frequency'] === 'quarterly') {
                $startDate->modify('+3 months');
            } elseif ($lease['rent_frequency'] === 'yearly') {
                $startDate->modify('+1 year');
            }
        }

        return true;
    }
}
