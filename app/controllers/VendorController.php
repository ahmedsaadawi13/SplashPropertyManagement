<?php
// FILE: /app/controllers/VendorController.php

class VendorController extends Controller
{
    const MANAGE = 'tenant_admin,property_manager';

    private function rules()
    {
        return array('name' => 'required|max:200', 'contact_name' => 'max:100', 'email' => 'email|max:190', 'phone' => 'phone',
            'address' => 'max:1000', 'vendor_type' => 'max:100', 'notes' => 'max:5000');
    }

    private function input()
    {
        return Request::only(array('name', 'contact_name', 'email', 'phone', 'address', 'vendor_type', 'notes'));
    }

    public function index()
    {
        $this->requireRole(array('tenant_admin', 'property_manager', 'accountant'));
        $vendor = new Vendor();
        $this->render('vendors/index', array('title' => 'Vendors', 'vendors' => $vendor->all(array(), 'name ASC'),
            'canManage' => Auth::hasRole(explode(',', self::MANAGE))));
    }

    public function create()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->render('vendors/form', array('title' => 'New vendor', 'vendor' => null));
    }

    public function store()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), '/vendors/create');
        $vendor = new Vendor();
        $id = $vendor->create($data);
        $this->logActivity('vendor', $id, 'created', 'Vendor created: ' . $data['name']);
        $this->success('Vendor created.', '/vendors');
    }

    public function edit($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $vendor = new Vendor();
        $row = $this->findOrFail($vendor, $id);
        $this->render('vendors/form', array('title' => 'Edit ' . $row['name'], 'vendor' => $row));
    }

    public function update($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $vendor = new Vendor();
        $this->findOrFail($vendor, $id);
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), "/vendors/$id/edit");
        $vendor->update($id, $data);
        $this->logActivity('vendor', $id, 'updated', 'Vendor updated: ' . $data['name']);
        $this->success('Vendor updated.', '/vendors');
    }

    public function delete($id)
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $vendor = new Vendor();
        $row = $this->findOrFail($vendor, $id);
        $vendor->delete($id);
        $this->logActivity('vendor', $id, 'deleted', 'Vendor deleted: ' . $row['name']);
        $this->success('Vendor deleted.', '/vendors');
    }
}
