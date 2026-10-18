<?php
// FILE: /app/controllers/OwnerController.php

class OwnerController extends Controller
{
    const MANAGE = 'tenant_admin';
    const VIEW = 'tenant_admin,property_manager,accountant';

    private function rules()
    {
        return array(
            'name' => 'required|max:200',
            'type' => 'required|in:individual,company',
            'email' => 'email|max:190',
            'phone' => 'phone',
            'address' => 'max:1000',
            'tax_id' => 'max:50',
            'management_fee_percent' => 'required|numeric|gte:0|lte:100',
            'notes' => 'max:5000',
        );
    }

    private function input()
    {
        return Request::only(array('name', 'type', 'email', 'phone', 'address', 'tax_id', 'management_fee_percent', 'notes'));
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $owner = new Owner();
        $this->render('owners/index', array('title' => 'Owners', 'owners' => $owner->listWithCounts()));
    }

    public function create()
    {
        $this->requireRole(self::MANAGE);
        $this->render('owners/form', array('title' => 'New owner', 'owner' => null));
    }

    public function store()
    {
        $this->requireRole(self::MANAGE);
        $this->guardPost();
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), '/owners/create');
        $owner = new Owner();
        $id = $owner->create($data);
        $this->logActivity('owner', $id, 'created', 'Owner created: ' . $data['name']);
        $this->success('Owner created.', '/owners/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $owner = new Owner();
        $row = $this->findOrFail($owner, $id);
        $property = new Property();
        $statements = new OwnerStatement();
        $this->render('owners/show', array(
            'title' => $row['name'],
            'owner' => $row,
            'properties' => $owner->properties($id),
            'propertyOptions' => $property->options(),
            'statements' => $statements->listAll($id),
            'canManage' => Auth::hasRole(self::MANAGE),
        ));
    }

    public function edit($id)
    {
        $this->requireRole(self::MANAGE);
        $owner = new Owner();
        $row = $this->findOrFail($owner, $id);
        $this->render('owners/form', array('title' => 'Edit ' . $row['name'], 'owner' => $row));
    }

    public function update($id)
    {
        $this->requireRole(self::MANAGE);
        $this->guardPost();
        $owner = new Owner();
        $this->findOrFail($owner, $id);
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), "/owners/$id/edit");
        $owner->update($id, $data);
        $this->logActivity('owner', $id, 'updated', 'Owner updated: ' . $data['name']);
        $this->success('Owner updated.', '/owners/' . $id);
    }

    public function delete($id)
    {
        $this->requireRole(self::MANAGE);
        $this->guardPost();
        $owner = new Owner();
        $row = $this->findOrFail($owner, $id);
        $owner->delete($id);
        if ($row['portal_user_id']) {
            $user = new User();
            $user->update($row['portal_user_id'], array('is_active' => 0));
        }
        $this->logActivity('owner', $id, 'deleted', 'Owner deleted: ' . $row['name']);
        $this->success('Owner deleted.', '/owners');
    }

    public function linkProperty($id)
    {
        $this->requireRole(self::MANAGE);
        $this->guardPost();
        $owner = new Owner();
        $this->findOrFail($owner, $id);
        $data = Request::only(array('property_id', 'ownership_percentage'));
        $this->validateOrRedirect($data, array('property_id' => 'required|integer', 'ownership_percentage' => 'required|numeric|gt:0|lte:100'), '/owners/' . $id);
        $property = new Property();
        $this->findOrFail($property, $data['property_id']);
        $owner->linkProperty($id, $data['property_id'], $data['ownership_percentage']);
        $this->logActivity('owner', $id, 'updated', 'Linked property #' . (int) $data['property_id']);
        $this->success('Property linked.', '/owners/' . $id);
    }

    public function unlinkProperty($id, $linkId)
    {
        $this->requireRole(self::MANAGE);
        $this->guardPost();
        $owner = new Owner();
        $this->findOrFail($owner, $id);
        $owner->unlinkProperty($id, $linkId);
        $this->logActivity('owner', $id, 'updated', 'Unlinked property');
        $this->success('Property unlinked.', '/owners/' . $id);
    }

    public function createPortalAccess($id)
    {
        $this->requireRole(self::MANAGE);
        $this->guardPost();
        $owner = new Owner();
        $row = $this->findOrFail($owner, $id);
        $tenant = new Tenant();
        if (!$tenant->hasFeature(Auth::tenantId(), 'owner_portal')) {
            $this->failWith('The owner portal is not included in your plan.', '/owners/' . $id);
        }
        if ($row['portal_user_id']) {
            $this->failWith('This owner already has portal access.', '/owners/' . $id);
        }
        if (!$row['email']) {
            $this->failWith('Add an email address before enabling portal access.', '/owners/' . $id);
        }
        $user = new User();
        if ($user->emailTaken($row['email'])) {
            $this->failWith('Another login already uses this email address.', '/owners/' . $id);
        }
        list($userId) = $user->createPortalUser($row['name'], $row['email'], 'owner_user');
        $owner->update($id, array('portal_user_id' => $userId));
        $this->logActivity('user', $userId, 'created', 'Owner portal access created for ' . $row['name']);
        $this->success('Portal access created. Login details were emailed to ' . $row['email'] . '.', '/owners/' . $id);
    }
}
