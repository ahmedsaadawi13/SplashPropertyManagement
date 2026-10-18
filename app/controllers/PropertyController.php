<?php
// FILE: /app/controllers/PropertyController.php

class PropertyController extends Controller
{
    const MANAGE = 'tenant_admin,property_manager';
    const VIEW = 'tenant_admin,property_manager,accountant';

    private function rules()
    {
        return array(
            'name' => 'required|max:200',
            'code' => 'max:50',
            'type' => 'required|in:residential,commercial,mixed_use',
            'address_line1' => 'required|max:255',
            'address_line2' => 'max:255',
            'city' => 'required|max:100',
            'state' => 'max:100',
            'postal_code' => 'max:20',
            'country' => 'required|max:100',
            'timezone' => 'required|timezone',
            'manager_user_id' => 'integer',
            'owner_entity_id' => 'integer',
        );
    }

    private function input()
    {
        $data = Request::only(array('name', 'code', 'type', 'address_line1', 'address_line2', 'city', 'state', 'postal_code',
            'country', 'timezone', 'manager_user_id', 'owner_entity_id'));
        $data['is_active'] = Request::post('is_active') ? 1 : 0;
        return $data;
    }

    // Foreign ids from the form must belong to this tenant (otherwise IDOR via FK).
    private function checkReferences($data, $redirect)
    {
        if (!empty($data['manager_user_id'])) {
            $user = new User();
            $manager = $user->find($data['manager_user_id']);
            if (!$manager || !in_array($manager['role'], array('property_manager', 'tenant_admin'), true)) {
                $this->failWith('Choose a valid property manager.', $redirect);
            }
        }
        if (!empty($data['owner_entity_id'])) {
            $owner = new Owner();
            if (!$owner->find($data['owner_entity_id'])) {
                $this->failWith('Choose a valid owner.', $redirect);
            }
        }
    }

    private function formData($property)
    {
        $user = new User();
        $owner = new Owner();
        return array(
            'property' => $property,
            'managers' => $user->options('property_manager') + $user->options('tenant_admin'),
            'owners' => $owner->options(),
        );
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $property = new Property();
        $this->render('properties/index', array(
            'title' => 'Properties',
            'properties' => $property->listWithStats($this->propertyScope(), Request::get('q')),
            'search' => Request::get('q'),
        ));
    }

    public function create()
    {
        $this->requireRole('tenant_admin');
        $this->render('properties/form', array('title' => 'New property') + $this->formData(null));
    }

    public function store()
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), '/properties/create');
        $this->checkReferences($data, '/properties/create');

        $tenant = new Tenant();
        if ($error = $tenant->quotaError(Auth::tenantId(), 'properties')) {
            $this->failWith($error, '/properties');
        }
        $property = new Property();
        $id = $property->create($data);
        if (!empty($data['owner_entity_id'])) {
            $owner = new Owner();
            $owner->linkProperty($data['owner_entity_id'], $id, 100);
        }
        $tenant->refreshUsage(Auth::tenantId());
        $this->logActivity('property', $id, 'created', 'Property created: ' . $data['name']);
        $this->success('Property created.', '/properties/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $this->assertPropertyAccess($id);
        $property = new Property();
        $row = $property->detail($id);
        if (!$row) {
            Response::notFound();
        }
        $unit = new Unit();
        $building = new Building();
        $report = new Report();
        $occ = $report->occupancy(array((int) $id));
        $this->render('properties/show', array(
            'title' => $row['name'],
            'property' => $row,
            'units' => $unit->forProperty($id),
            'buildings' => $building->all(array('property_id' => $id), 'name ASC'),
            'occupancy' => $occ ? $occ[0] : null,
            'canManage' => Auth::hasRole(explode(',', self::MANAGE)),
        ));
    }

    public function edit($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->assertPropertyAccess($id);
        $property = new Property();
        $row = $this->findOrFail($property, $id);
        $this->render('properties/form', array('title' => 'Edit ' . $row['name']) + $this->formData($row));
    }

    public function update($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->assertPropertyAccess($id);
        $this->guardPost();
        $property = new Property();
        $row = $this->findOrFail($property, $id);
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), "/properties/$id/edit");
        $this->checkReferences($data, "/properties/$id/edit");
        if (Auth::role() === 'property_manager') {
            // Managers cannot reassign a property away from themselves.
            $data['manager_user_id'] = $row['manager_user_id'];
        }
        $property->update($id, $data);
        if (!empty($data['owner_entity_id'])) {
            $owner = new Owner();
            $owner->linkProperty($data['owner_entity_id'], $id, 100);
        }
        $this->logActivity('property', $id, 'updated', 'Property updated: ' . $data['name']);
        $this->success('Property updated.', '/properties/' . $id);
    }

    public function delete($id)
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $property = new Property();
        $row = $this->findOrFail($property, $id);
        if ($property->hasLeases($id)) {
            $this->failWith('This property has lease history and cannot be deleted. Mark it inactive instead.', '/properties/' . $id);
        }
        $property->delete($id);
        $tenant = new Tenant();
        $tenant->refreshUsage(Auth::tenantId());
        $this->logActivity('property', $id, 'deleted', 'Property deleted: ' . $row['name']);
        $this->success('Property deleted.', '/properties');
    }

    public function storeBuilding($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->assertPropertyAccess($id);
        $this->guardPost();
        $property = new Property();
        $this->findOrFail($property, $id);
        $data = Request::only(array('name', 'code', 'floors_count'));
        $this->validateOrRedirect($data, array('name' => 'required|max:200', 'code' => 'max:50', 'floors_count' => 'integer|gte:1|lte:300'), '/properties/' . $id);
        $data['property_id'] = $id;
        $data['floors_count'] = isset($data['floors_count']) ? (int) $data['floors_count'] : 1;
        $building = new Building();
        $building->create($data);
        $this->logActivity('property', $id, 'updated', 'Building added: ' . $data['name']);
        $this->success('Building added.', '/properties/' . $id);
    }

    public function deleteBuilding($id, $buildingId)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->assertPropertyAccess($id);
        $this->guardPost();
        $building = new Building();
        $row = $this->findOrFail($building, $buildingId);
        if ((int) $row['property_id'] !== (int) $id) {
            Response::notFound();
        }
        $building->delete($buildingId);
        $this->logActivity('property', $id, 'updated', 'Building removed: ' . $row['name']);
        $this->success('Building removed. Its units were kept.', '/properties/' . $id);
    }
}
