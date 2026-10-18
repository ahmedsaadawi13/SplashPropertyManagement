<?php
// FILE: /app/controllers/LeaseController.php

class LeaseController extends Controller
{
    const MANAGE = 'tenant_admin,property_manager';
    const VIEW = 'tenant_admin,property_manager,accountant';

    private function rules()
    {
        return array(
            'unit_id' => 'required|integer',
            'tenant_renter_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'rent_amount' => 'required|numeric|gt:0',
            'rent_currency' => 'required|currency',
            'rent_frequency' => 'required|in:monthly,quarterly,yearly',
            'deposit_amount' => 'numeric|gte:0',
            'billing_day_of_month' => 'required|integer|gte:1|lte:28',
            'late_fee_type' => 'required|in:none,fixed,percentage',
            'late_fee_value' => 'numeric|gte:0',
            'notes' => 'max:5000',
        );
    }

    private function input()
    {
        $data = Request::only(array('unit_id', 'tenant_renter_id', 'start_date', 'end_date', 'rent_amount', 'rent_currency', 'rent_frequency',
            'deposit_amount', 'billing_day_of_month', 'late_fee_type', 'late_fee_value', 'notes'));
        $data['deposit_amount'] = isset($data['deposit_amount']) ? $data['deposit_amount'] : '0';
        $data['late_fee_value'] = isset($data['late_fee_value']) ? $data['late_fee_value'] : '0';
        if (isset($data['late_fee_type']) && $data['late_fee_type'] === 'percentage' && (float) $data['late_fee_value'] > 100) {
            $data['late_fee_value'] = '100';
        }
        $data['deposit_currency'] = isset($data['rent_currency']) ? $data['rent_currency'] : 'USD';
        return $data;
    }

    // Resolves unit + renter from the form, enforcing tenant ownership and property scope.
    private function resolveReferences(&$data, $redirect)
    {
        $unit = new Unit();
        $u = $unit->find($data['unit_id']);
        if (!$u || !$u['is_active']) {
            $this->failWith('Choose a valid unit.', $redirect);
        }
        $this->assertPropertyAccess($u['property_id']);
        $renter = new Renter();
        if (!$renter->find($data['tenant_renter_id'])) {
            $this->failWith('Choose a valid tenant.', $redirect);
        }
        $data['property_id'] = (int) $u['property_id'];
    }

    private function loadLease($id)
    {
        $lease = new Lease();
        $row = $lease->detail($id);
        if (!$row) {
            Response::notFound();
        }
        $this->assertPropertyAccess($row['property_id']);
        return $row;
    }

    private function formData($row)
    {
        $unit = new Unit();
        $renter = new Renter();
        $units = array();
        foreach ($unit->availableOptions($this->propertyScope()) as $u) {
            $units[$u['id']] = $u['property_name'] . ' - ' . $u['unit_number'] . ($u['status'] === 'reserved' ? ' (reserved)' : '');
        }
        if ($row && !isset($units[$row['unit_id']])) {
            $units[$row['unit_id']] = $row['property_name'] . ' - ' . $row['unit_number'];
        }
        return array('lease' => $row, 'units' => $units, 'renters' => $renter->options());
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $filters = array('status' => Request::get('status'), 'property_id' => Request::get('property_id'));
        $lease = new Lease();
        $scope = $this->propertyScope();
        $paginator = new PaginatorHelper($lease->countFiltered($filters, $scope), 25, $this->page());
        $property = new Property();
        $this->render('leases/index', array(
            'title' => 'Leases',
            'leases' => $lease->listFiltered($filters, $scope, $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
            'filters' => $filters,
            'propertyOptions' => $property->options($scope),
        ));
    }

    public function create()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $data = $this->formData(null);
        $data['presetUnit'] = Request::get('unit_id');
        $data['presetRenter'] = Request::get('tenant_renter_id');
        $this->render('leases/form', array('title' => 'New lease') + $data);
    }

    public function store()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), '/leases/create');
        $this->resolveReferences($data, '/leases/create');
        $lease = new Lease();
        $data['lease_number'] = $lease->nextNumber();
        $data['status'] = 'draft';
        $id = $lease->create($data);
        $this->logActivity('lease', $id, 'created', 'Lease ' . $data['lease_number'] . ' created as draft');
        $this->success('Draft lease created. Review it and click Activate to start billing.', '/leases/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $row = $this->loadLease($id);
        $lease = new Lease();
        $invoice = new Invoice();
        $log = new ActivityLog();
        $this->render('leases/show', array(
            'title' => 'Lease ' . $row['lease_number'],
            'lease' => $row,
            'balance' => $lease->balance($id),
            'schedules' => $lease->schedules($id),
            'invoices' => $invoice->listFiltered(array('lease_id' => $id), null, 100, 0),
            'deposits' => $lease->deposits($id),
            'files' => $lease->files($id),
            'activity' => $log->forEntity('lease', $id),
            'canManage' => Auth::hasRole(explode(',', self::MANAGE)),
            'today' => DateTimeHelper::today(),
        ));
    }

    public function edit($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadLease($id);
        if ($row['status'] !== 'draft') {
            $this->failWith('Only draft leases can be edited. Terminate and create a new lease to change terms.', '/leases/' . $id);
        }
        $this->render('leases/form', array('title' => 'Edit lease ' . $row['lease_number'], 'presetUnit' => null, 'presetRenter' => null) + $this->formData($row));
    }

    public function update($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadLease($id);
        $this->guardPost();
        if ($row['status'] !== 'draft') {
            $this->failWith('Only draft leases can be edited.', '/leases/' . $id);
        }
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), "/leases/$id/edit");
        $this->resolveReferences($data, "/leases/$id/edit");
        $lease = new Lease();
        $lease->update($id, $data);
        $this->logActivity('lease', $id, 'updated', 'Draft lease updated');
        $this->success('Lease updated.', '/leases/' . $id);
    }

    public function delete($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadLease($id);
        $this->guardPost();
        if ($row['status'] !== 'draft') {
            $this->failWith('Only draft leases can be deleted.', '/leases/' . $id);
        }
        $lease = new Lease();
        $lease->delete($id);
        $this->logActivity('lease', $id, 'deleted', 'Draft lease ' . $row['lease_number'] . ' deleted');
        $this->success('Draft lease deleted.', '/leases');
    }

    public function activate($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->loadLease($id);
        $this->guardPost();
        $lease = new Lease();
        try {
            $lease->activate($id);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/leases/' . $id);
        }
        // Bill anything already due so a back-dated lease is not missing invoices.
        $invoice = new Invoice();
        $count = $invoice->generateDue(DateTimeHelper::today(), (int) config('invoice_lead_days', 5));
        $this->success('Lease activated. Rent schedule created' . ($count ? " and $count invoice(s) issued" : '') . '.', '/leases/' . $id);
    }

    public function terminate($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->loadLease($id);
        $this->guardPost();
        $date = Request::post('termination_date');
        $this->validateOrRedirect(array('termination_date' => $date), array('termination_date' => 'required|date'), '/leases/' . $id);
        $lease = new Lease();
        try {
            $lease->terminate($id, $date);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/leases/' . $id);
        }
        $this->success('Lease terminated. Future uninvoiced rent was written off and the unit is now vacant.', '/leases/' . $id);
    }

    public function refundDeposit($id, $depositId)
    {
        $this->requireRole(array('tenant_admin', 'accountant'));
        $this->loadLease($id);
        $this->guardPost();
        $date = Request::post('refunded_date') ?: DateTimeHelper::today();
        $this->validateOrRedirect(array('refunded_date' => $date), array('refunded_date' => 'required|date'), '/leases/' . $id);
        $lease = new Lease();
        try {
            $lease->refundDeposit($id, $depositId, $date);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/leases/' . $id);
        }
        $this->success('Deposit refunded.', '/leases/' . $id);
    }

    public function uploadFile($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->loadLease($id);
        $this->guardPost();
        $uploader = new FileUploadHelper();
        $meta = $uploader->upload(Request::file('file'), 'leases');
        if (!$meta) {
            $this->failWith($uploader->firstError(), '/leases/' . $id);
        }
        $files = new LeaseFile();
        $files->create($meta + array('lease_id' => $id, 'uploaded_by_user_id' => Auth::id()));
        if ($meta['mime_type'] === 'application/pdf') {
            $lease = new Lease();
            $lease->update($id, array('contract_file_path' => $meta['file_path']));
        }
        $this->logActivity('lease', $id, 'updated', 'Document uploaded: ' . $meta['original_name']);
        $this->success('Document uploaded.', '/leases/' . $id);
    }

    public function downloadFile($id, $fileId)
    {
        $this->requireRole(explode(',', self::VIEW));
        $this->loadLease($id);
        $files = new LeaseFile();
        $file = $this->findOrFail($files, $fileId);
        if ((int) $file['lease_id'] !== (int) $id) {
            Response::notFound();
        }
        $uploader = new FileUploadHelper();
        Response::sendFile($uploader->fullPath($file['file_path'], Auth::tenantId()), $file['original_name'], $file['mime_type']);
    }

    public function deleteFile($id, $fileId)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadLease($id);
        $this->guardPost();
        $files = new LeaseFile();
        $file = $this->findOrFail($files, $fileId);
        if ((int) $file['lease_id'] !== (int) $id) {
            Response::notFound();
        }
        $uploader = new FileUploadHelper();
        $uploader->delete($file['file_path'], Auth::tenantId(), $file['size_bytes']);
        $files->delete($fileId);
        if ($row['contract_file_path'] === $file['file_path']) {
            $lease = new Lease();
            $lease->update($id, array('contract_file_path' => null));
        }
        $this->logActivity('lease', $id, 'updated', 'Document deleted: ' . $file['original_name']);
        $this->success('Document deleted.', '/leases/' . $id);
    }
}
