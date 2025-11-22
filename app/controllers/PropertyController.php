<?php
// FILE: /app/controllers/PropertyController.php

class PropertyController extends Controller {
    public function index() {
        $this->checkRole(['tenant_admin', 'property_manager', 'accountant']);

        $propertyModel = $this->model('Property');
        $page = Request::get('page', 1);
        $total = $propertyModel->count();

        $paginator = new PaginatorHelper($total, 20, $page);
        $properties = $propertyModel->all([], 'created_at DESC', $paginator->getLimit(), $paginator->getOffset());

        $this->view->render('properties.index', [
            'properties' => $properties,
            'paginator' => $paginator
        ]);
    }

    public function create() {
        $this->checkRole(['tenant_admin', 'property_manager']);

        $tenantModel = $this->model('Tenant');
        $canCreate = $tenantModel->checkQuota($this->getCurrentTenantId(), 'properties');

        if (!$canCreate) {
            Session::flash('error', 'You have reached your property limit. Please upgrade your plan.');
            Response::redirect('/properties');
        }

        $userModel = $this->model('User');
        $managers = $userModel->getByRole('property_manager');

        $this->view->render('properties.create', [
            'csrf_token' => CSRF::getToken(),
            'managers' => $managers
        ]);
    }

    public function store() {
        $this->checkRole(['tenant_admin', 'property_manager']);
        CSRF::verify();

        $validator = new ValidationHelper();
        $valid = $validator->validate(Request::post(), [
            'name' => 'required|min:2|max:200',
            'type' => 'required|in:residential,commercial,mixed_use',
            'address_line1' => 'required',
            'city' => 'required',
            'state' => 'required',
            'postal_code' => 'required',
            'timezone' => 'required'
        ]);

        if (!$valid) {
            Session::flash('error', $validator->getFirstError());
            Response::redirect('/properties/create');
        }

        $propertyModel = $this->model('Property');
        $data = Request::only([
            'name', 'code', 'type', 'address_line1', 'address_line2',
            'city', 'state', 'postal_code', 'country', 'timezone',
            'manager_user_id', 'owner_entity_id'
        ]);
        $data['is_active'] = 1;

        $id = $propertyModel->create($data);

        $this->logActivity('property', $id, 'created', 'Property created: ' . $data['name']);

        $tenantModel = $this->model('Tenant');
        $tenantModel->updateUsage($this->getCurrentTenantId());

        Session::flash('success', 'Property created successfully');
        Response::redirect('/properties');
    }

    public function show($id) {
        $this->checkRole(['tenant_admin', 'property_manager', 'accountant']);

        $propertyModel = $this->model('Property');
        $property = $propertyModel->getWithManager($id);

        if (!$property) {
            Response::notFound();
        }

        $unitModel = $this->model('Unit');
        $units = $unitModel->getByProperty($id);

        $occupancyRate = $propertyModel->getOccupancyRate($id);

        $this->view->render('properties.show', [
            'property' => $property,
            'units' => $units,
            'occupancyRate' => $occupancyRate
        ]);
    }

    public function edit($id) {
        $this->checkRole(['tenant_admin', 'property_manager']);

        $propertyModel = $this->model('Property');
        $property = $propertyModel->find($id);

        if (!$property) {
            Response::notFound();
        }

        $userModel = $this->model('User');
        $managers = $userModel->getByRole('property_manager');

        $this->view->render('properties.edit', [
            'property' => $property,
            'managers' => $managers,
            'csrf_token' => CSRF::getToken()
        ]);
    }

    public function update($id) {
        $this->checkRole(['tenant_admin', 'property_manager']);
        CSRF::verify();

        $validator = new ValidationHelper();
        $valid = $validator->validate(Request::post(), [
            'name' => 'required|min:2|max:200',
            'type' => 'required|in:residential,commercial,mixed_use'
        ]);

        if (!$valid) {
            Session::flash('error', $validator->getFirstError());
            Response::redirect("/properties/$id/edit");
        }

        $propertyModel = $this->model('Property');
        $data = Request::only([
            'name', 'code', 'type', 'address_line1', 'address_line2',
            'city', 'state', 'postal_code', 'country', 'timezone',
            'manager_user_id', 'owner_entity_id', 'is_active'
        ]);

        $propertyModel->update($id, $data);

        $this->logActivity('property', $id, 'updated', 'Property updated');

        Session::flash('success', 'Property updated successfully');
        Response::redirect("/properties/$id");
    }

    public function delete($id) {
        $this->checkRole(['tenant_admin']);
        CSRF::verify();

        $propertyModel = $this->model('Property');
        $propertyModel->delete($id);

        $this->logActivity('property', $id, 'deleted', 'Property deleted');

        $tenantModel = $this->model('Tenant');
        $tenantModel->updateUsage($this->getCurrentTenantId());

        Session::flash('success', 'Property deleted successfully');
        Response::redirect('/properties');
    }
}
