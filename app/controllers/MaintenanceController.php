<?php
// FILE: /app/controllers/MaintenanceController.php
// Maintenance staff only see requests that have a work order assigned to them.

class MaintenanceController extends Controller
{
    const MANAGE = 'tenant_admin,property_manager';
    const VIEW = 'tenant_admin,property_manager,accountant,maintenance_staff';

    private function assigneeFilter()
    {
        return Auth::role() === 'maintenance_staff' ? Auth::id() : null;
    }

    private function loadRequest($id)
    {
        $model = new MaintenanceRequest();
        $row = $model->detail($id);
        if (!$row) {
            Response::notFound();
        }
        $this->assertPropertyAccess($row['property_id']);
        if (Auth::role() === 'maintenance_staff') {
            $wo = new WorkOrder();
            if (!$wo->first(array('maintenance_request_id' => $id, 'assigned_to_user_id' => Auth::id()))) {
                Response::notFound();
            }
        }
        return $row;
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $filters = array('status' => Request::get('status', 'open'), 'priority' => Request::get('priority'), 'property_id' => Request::get('property_id'));
        $model = new MaintenanceRequest();
        $scope = $this->propertyScope();
        $paginator = new PaginatorHelper($model->countFiltered($filters, $scope, $this->assigneeFilter()), 25, $this->page());
        $property = new Property();
        $this->render('maintenance/index', array(
            'title' => 'Maintenance',
            'requests' => $model->listFiltered($filters, $scope, $this->assigneeFilter(), $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
            'filters' => $filters,
            'propertyOptions' => $property->options($scope),
            'canManage' => Auth::hasRole(explode(',', self::MANAGE)),
        ));
    }

    public function create()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $unit = new Unit();
        $units = array();
        $scope = $this->propertyScope();
        $property = new Property();
        foreach ($property->options($scope) as $pid => $pname) {
            foreach ($unit->all(array('property_id' => $pid, 'is_active' => 1), 'unit_number ASC') as $u) {
                $units[$u['id']] = $pname . ' - ' . $u['unit_number'];
            }
        }
        $this->render('maintenance/form', array('title' => 'New maintenance request', 'propertyOptions' => $property->options($scope), 'units' => $units));
    }

    public function store()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $data = Request::only(array('property_id', 'unit_id', 'category', 'priority', 'title', 'description', 'requested_via'));
        $this->validateOrRedirect($data, array(
            'property_id' => 'required|integer', 'unit_id' => 'integer',
            'category' => 'required|in:plumbing,electrical,hvac,general,other', 'priority' => 'required|in:low,normal,high,emergency',
            'title' => 'required|max:255', 'description' => 'required|max:5000', 'requested_via' => 'required|in:phone,email,internal',
        ), '/maintenance/create');

        $property = new Property();
        $this->findOrFail($property, $data['property_id']);
        $this->assertPropertyAccess($data['property_id']);
        if (!empty($data['unit_id'])) {
            $unit = new Unit();
            $u = $unit->find($data['unit_id']);
            if (!$u || (int) $u['property_id'] !== (int) $data['property_id']) {
                $this->failWith('The unit must belong to the selected property.', '/maintenance/create');
            }
            $active = (new Lease())->first(array('unit_id' => $u['id'], 'status' => 'active'));
            if ($active) {
                $data['lease_id'] = $active['id'];
                $data['tenant_renter_id'] = $active['tenant_renter_id'];
            }
        }
        $data['requested_by_user_id'] = Auth::id();
        $model = new MaintenanceRequest();
        try {
            $id = $model->createRequest($data);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/maintenance');
        }
        $this->success('Maintenance request created.', '/maintenance/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $row = $this->loadRequest($id);
        $model = new MaintenanceRequest();
        $wo = new WorkOrder();
        $vendor = new Vendor();
        $user = new User();
        $this->render('maintenance/show', array(
            'title' => $row['title'],
            'request' => $row,
            'comments' => $model->comments($id, true),
            'files' => $model->files($id),
            'workOrders' => $wo->forRequest($id),
            'vendors' => $vendor->options(),
            'staff' => $user->options('maintenance_staff'),
            'canManage' => Auth::hasRole(explode(',', self::MANAGE)),
            'isMaintenance' => Auth::role() === 'maintenance_staff',
        ));
    }

    public function updateStatus($id)
    {
        $this->requireRole(array('tenant_admin', 'property_manager', 'maintenance_staff'));
        $row = $this->loadRequest($id);
        $this->guardPost();
        $status = Request::post('status');
        $allowed = Auth::role() === 'maintenance_staff' ? array('in_progress', 'completed') : array_keys(MaintenanceRequest::statusOptions());
        if (!in_array($status, $allowed, true)) {
            $this->failWith('That status change is not allowed.', '/maintenance/' . $id);
        }
        if ($status !== $row['status']) {
            $model = new MaintenanceRequest();
            $model->changeStatus($id, $status);
        }
        $this->success('Status updated.', '/maintenance/' . $id);
    }

    public function addComment($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $this->loadRequest($id);
        $this->guardPost();
        $comment = Request::post('comment');
        $this->validateOrRedirect(array('comment' => $comment), array('comment' => 'required|max:5000'), '/maintenance/' . $id);
        $internal = Request::post('is_internal') ? true : false;
        $model = new MaintenanceRequest();
        $model->addComment($id, Auth::id(), $comment, $internal);
        $this->logActivity('maintenance', $id, 'updated', $internal ? 'Internal note added' : 'Reply added');
        if (!$internal) {
            NotificationHelper::maintenanceStatusChanged(Auth::tenantId(), $id);
        }
        $this->success('Comment added.', '/maintenance/' . $id);
    }

    public function uploadFile($id)
    {
        $this->requireRole(array('tenant_admin', 'property_manager', 'maintenance_staff'));
        $this->loadRequest($id);
        $this->guardPost();
        $uploader = new FileUploadHelper();
        $meta = $uploader->upload(Request::file('file'), 'maintenance');
        if (!$meta) {
            $this->failWith($uploader->firstError(), '/maintenance/' . $id);
        }
        $files = new MaintenanceFile();
        $files->create($meta + array('maintenance_request_id' => $id, 'uploaded_by_user_id' => Auth::id()));
        $this->logActivity('maintenance', $id, 'updated', 'File uploaded: ' . $meta['original_name']);
        $this->success('File uploaded.', '/maintenance/' . $id);
    }

    public function downloadFile($id, $fileId)
    {
        $this->requireRole(explode(',', self::VIEW));
        $this->loadRequest($id);
        $files = new MaintenanceFile();
        $file = $this->findOrFail($files, $fileId);
        if ((int) $file['maintenance_request_id'] !== (int) $id) {
            Response::notFound();
        }
        $uploader = new FileUploadHelper();
        Response::sendFile($uploader->fullPath($file['file_path'], Auth::tenantId()), $file['original_name'], $file['mime_type']);
    }

    private function workOrderInput($redirect)
    {
        $data = Request::only(array('vendor_id', 'assigned_to_user_id', 'scheduled_date', 'completed_date', 'labor_cost', 'materials_cost', 'status', 'notes'));
        $data['labor_cost'] = isset($data['labor_cost']) ? $data['labor_cost'] : '0';
        $data['materials_cost'] = isset($data['materials_cost']) ? $data['materials_cost'] : '0';
        $this->validateOrRedirect($data, array(
            'vendor_id' => 'integer', 'assigned_to_user_id' => 'integer', 'scheduled_date' => 'date', 'completed_date' => 'date',
            'labor_cost' => 'numeric|gte:0', 'materials_cost' => 'numeric|gte:0',
            'status' => 'required|in:open,in_progress,completed,billed,canceled', 'notes' => 'max:5000',
        ), $redirect);
        if (!empty($data['vendor_id'])) {
            $vendor = new Vendor();
            if (!$vendor->find($data['vendor_id'])) {
                $this->failWith('Choose a valid vendor.', $redirect);
            }
        }
        if (!empty($data['assigned_to_user_id'])) {
            $user = new User();
            $assignee = $user->find($data['assigned_to_user_id']);
            if (!$assignee || $assignee['role'] !== 'maintenance_staff' || !$assignee['is_active']) {
                $this->failWith('Choose a valid maintenance staff member.', $redirect);
            }
        }
        return $data;
    }

    public function storeWorkOrder($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadRequest($id);
        $this->guardPost();
        $data = $this->workOrderInput('/maintenance/' . $id);
        $data['maintenance_request_id'] = $id;
        $data['currency'] = Auth::currency();
        $wo = new WorkOrder();
        $woId = $wo->save(null, $data);
        if (in_array($row['status'], array('new', 'in_review'), true)) {
            $model = new MaintenanceRequest();
            $model->changeStatus($id, 'assigned');
        }
        NotificationHelper::workOrderAssigned(Auth::tenantId(), isset($data['assigned_to_user_id']) ? $data['assigned_to_user_id'] : null, $woId);
        $this->logActivity('maintenance', $id, 'updated', 'Work order #' . $woId . ' created');
        $this->success('Work order created.', '/maintenance/' . $id);
    }

    public function updateWorkOrder($woId)
    {
        $this->requireRole(array('tenant_admin', 'property_manager', 'maintenance_staff'));
        $wo = new WorkOrder();
        $existing = $this->findOrFail($wo, $woId);
        $requestId = (int) $existing['maintenance_request_id'];
        $this->loadRequest($requestId);
        $this->guardPost();
        if (in_array($existing['status'], array('billed', 'canceled'), true)) {
            $this->failWith('Billed or canceled work orders cannot be changed.', '/maintenance/' . $requestId);
        }
        $data = $this->workOrderInput('/maintenance/' . $requestId);
        if (Auth::role() === 'maintenance_staff') {
            // Staff may record progress and costs but not reassign the job.
            $data['vendor_id'] = $existing['vendor_id'];
            $data['assigned_to_user_id'] = $existing['assigned_to_user_id'];
            if ($data['status'] === 'billed') {
                $data['status'] = $existing['status'];
            }
        }
        $wo->save($woId, $data);
        if ((string) $data['assigned_to_user_id'] !== (string) $existing['assigned_to_user_id']) {
            NotificationHelper::workOrderAssigned(Auth::tenantId(), $data['assigned_to_user_id'], $woId);
        }
        $this->logActivity('maintenance', $requestId, 'updated', 'Work order #' . (int) $woId . ' updated (' . $data['status'] . ')');
        $this->success('Work order updated.', '/maintenance/' . $requestId);
    }
}
