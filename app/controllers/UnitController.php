<?php
// FILE: /app/controllers/UnitController.php

class UnitController extends Controller
{
    const MANAGE = 'tenant_admin,property_manager';
    const VIEW = 'tenant_admin,property_manager,accountant,maintenance_staff';

    private function rules()
    {
        return array(
            'unit_number' => 'required|max:50',
            'unit_type' => 'required|in:apartment,office,shop,warehouse,parking',
            'building_id' => 'integer',
            'bedrooms' => 'integer|gte:0|lte:50',
            'bathrooms' => 'numeric|gte:0|lte:50',
            'area_sq_m' => 'numeric|gte:0',
            'floor' => 'integer',
            'status' => 'required|in:vacant,reserved,occupied',
            'market_rent_amount' => 'numeric|gte:0',
            'market_rent_currency' => 'required|currency',
        );
    }

    private function input()
    {
        $data = Request::only(array('unit_number', 'unit_type', 'building_id', 'bedrooms', 'bathrooms', 'area_sq_m', 'floor', 'status',
            'market_rent_amount', 'market_rent_currency'));
        $data['bedrooms'] = isset($data['bedrooms']) ? (int) $data['bedrooms'] : 0;
        $data['bathrooms'] = isset($data['bathrooms']) ? $data['bathrooms'] : 0;
        $data['is_active'] = Request::post('is_active') ? 1 : 0;
        return $data;
    }

    private function checkBuilding($data, $propertyId, $redirect)
    {
        if (!empty($data['building_id'])) {
            $building = new Building();
            $b = $building->find($data['building_id']);
            if (!$b || (int) $b['property_id'] !== (int) $propertyId) {
                $this->failWith('Choose a building that belongs to this property.', $redirect);
            }
        }
    }

    private function loadUnit($id)
    {
        $unit = new Unit();
        $row = $unit->detail($id);
        if (!$row) {
            Response::notFound();
        }
        $this->assertPropertyAccess($row['property_id']);
        return $row;
    }

    public function create($propertyId)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->assertPropertyAccess($propertyId);
        $property = new Property();
        $prop = $this->findOrFail($property, $propertyId);
        $building = new Building();
        $this->render('units/form', array('title' => 'New unit in ' . $prop['name'], 'property' => $prop, 'unit' => null,
            'buildings' => $building->options($propertyId)));
    }

    public function store($propertyId)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->assertPropertyAccess($propertyId);
        $this->guardPost();
        $property = new Property();
        $this->findOrFail($property, $propertyId);
        $redirect = "/properties/$propertyId/units/create";
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), $redirect);
        $this->checkBuilding($data, $propertyId, $redirect);
        if ($data['status'] === 'occupied') {
            $this->failWith('Units become occupied automatically when a lease is activated.', $redirect);
        }

        $tenant = new Tenant();
        if ($error = $tenant->quotaError(Auth::tenantId(), 'units')) {
            $this->failWith($error, '/properties/' . $propertyId);
        }
        $unit = new Unit();
        if ($unit->first(array('property_id' => $propertyId, 'unit_number' => $data['unit_number']))) {
            $this->failWith('A unit with this number already exists in the property.', $redirect);
        }
        $data['property_id'] = $propertyId;
        $id = $unit->create($data);
        $tenant->refreshUsage(Auth::tenantId());
        $this->logActivity('unit', $id, 'created', 'Unit created: ' . $data['unit_number']);
        $this->success('Unit created.', '/units/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $row = $this->loadUnit($id);
        $files = new UnitFile();
        $lease = new Lease();
        $this->render('units/show', array(
            'title' => 'Unit ' . $row['unit_number'],
            'unit' => $row,
            'files' => $files->all(array('unit_id' => $id), 'id DESC'),
            'leases' => $lease->listFiltered(array('unit_id' => $id), null, 50, 0),
            'canManage' => Auth::hasRole(explode(',', self::MANAGE)),
        ));
    }

    public function edit($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadUnit($id);
        $property = new Property();
        $building = new Building();
        $this->render('units/form', array('title' => 'Edit unit ' . $row['unit_number'], 'property' => $property->find($row['property_id']),
            'unit' => $row, 'buildings' => $building->options($row['property_id'])));
    }

    public function update($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $row = $this->loadUnit($id);
        $this->guardPost();
        $redirect = "/units/$id/edit";
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), $redirect);
        $this->checkBuilding($data, $row['property_id'], $redirect);

        $unit = new Unit();
        $hasLease = $unit->hasActiveLease($id);
        if ($hasLease) {
            $data['status'] = 'occupied';
        } elseif ($data['status'] === 'occupied') {
            $this->failWith('A unit can only be occupied through an active lease.', $redirect);
        }
        $dup = $unit->first(array('property_id' => $row['property_id'], 'unit_number' => $data['unit_number']));
        if ($dup && (int) $dup['id'] !== (int) $id) {
            $this->failWith('A unit with this number already exists in the property.', $redirect);
        }
        $unit->update($id, $data);
        if ($row['status'] !== $data['status']) {
            $this->logActivity('unit', $id, 'status_changed', 'Unit status ' . $row['status'] . ' -> ' . $data['status']);
        }
        $this->logActivity('unit', $id, 'updated', 'Unit updated: ' . $data['unit_number']);
        $this->success('Unit updated.', '/units/' . $id);
    }

    public function delete($id)
    {
        $this->requireRole('tenant_admin');
        $row = $this->loadUnit($id);
        $this->guardPost();
        $unit = new Unit();
        if ($unit->hasLeases($id)) {
            $this->failWith('This unit has lease history and cannot be deleted. Mark it inactive instead.', '/units/' . $id);
        }
        $files = new UnitFile();
        $uploader = new FileUploadHelper();
        foreach ($files->all(array('unit_id' => $id)) as $f) {
            $uploader->delete($f['file_path'], Auth::tenantId(), $f['size_bytes']);
        }
        $unit->delete($id);
        $tenant = new Tenant();
        $tenant->refreshUsage(Auth::tenantId());
        $this->logActivity('unit', $id, 'deleted', 'Unit deleted: ' . $row['unit_number']);
        $this->success('Unit deleted.', '/properties/' . $row['property_id']);
    }

    public function uploadFile($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->loadUnit($id);
        $this->guardPost();
        $uploader = new FileUploadHelper();
        $meta = $uploader->upload(Request::file('file'), 'units', array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'));
        if (!$meta) {
            $this->failWith($uploader->firstError(), '/units/' . $id);
        }
        $files = new UnitFile();
        $files->create($meta + array('unit_id' => $id, 'uploaded_by_user_id' => Auth::id()));
        $this->logActivity('unit', $id, 'updated', 'File uploaded: ' . $meta['original_name']);
        $this->success('File uploaded.', '/units/' . $id);
    }

    public function downloadFile($id, $fileId)
    {
        $this->requireRole(explode(',', self::VIEW));
        $this->loadUnit($id);
        $files = new UnitFile();
        $file = $this->findOrFail($files, $fileId);
        if ((int) $file['unit_id'] !== (int) $id) {
            Response::notFound();
        }
        $uploader = new FileUploadHelper();
        Response::sendFile($uploader->fullPath($file['file_path'], Auth::tenantId()), $file['original_name'], $file['mime_type']);
    }

    public function deleteFile($id, $fileId)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->loadUnit($id);
        $this->guardPost();
        $files = new UnitFile();
        $file = $this->findOrFail($files, $fileId);
        if ((int) $file['unit_id'] !== (int) $id) {
            Response::notFound();
        }
        $uploader = new FileUploadHelper();
        $uploader->delete($file['file_path'], Auth::tenantId(), $file['size_bytes']);
        $files->delete($fileId);
        $this->logActivity('unit', $id, 'updated', 'File deleted: ' . $file['original_name']);
        $this->success('File deleted.', '/units/' . $id);
    }
}
