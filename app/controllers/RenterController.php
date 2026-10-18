<?php
// FILE: /app/controllers/RenterController.php
// Renter profiles ("tenants" in the spec) and their portal access.

class RenterController extends Controller
{
    const MANAGE = 'tenant_admin,property_manager';
    const VIEW = 'tenant_admin,property_manager,accountant';

    private function rules()
    {
        return array(
            'primary_contact_name' => 'required|max:150',
            'email' => 'email|max:190',
            'phone' => 'phone',
            'national_id_or_passport' => 'max:100',
            'address' => 'max:1000',
            'notes' => 'max:5000',
        );
    }

    private function input()
    {
        return Request::only(array('primary_contact_name', 'email', 'phone', 'national_id_or_passport', 'address', 'notes'));
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $renter = new Renter();
        $q = Request::get('q');
        $paginator = new PaginatorHelper($renter->searchCount($q), 25, $this->page());
        $this->render('renters/index', array(
            'title' => 'Tenants',
            'renters' => $renter->search($q, $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
            'search' => $q,
        ));
    }

    public function create()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->render('renters/form', array('title' => 'New tenant', 'renter' => null));
    }

    public function store()
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), '/renters/create');
        $renter = new Renter();
        $id = $renter->create($data);
        $this->logActivity('tenant', $id, 'created', 'Tenant created: ' . $data['primary_contact_name']);
        $this->success('Tenant created.', '/renters/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $renter = new Renter();
        $row = $this->findOrFail($renter, $id);
        $lease = new Lease();
        $invoice = new Invoice();
        $portalUser = null;
        if ($row['tenant_portal_user_id']) {
            $user = new User();
            $portalUser = $user->find($row['tenant_portal_user_id']);
        }
        $this->render('renters/show', array(
            'title' => $row['primary_contact_name'],
            'renter' => $row,
            'contacts' => $renter->contacts($id),
            'leases' => $lease->listFiltered(array('tenant_renter_id' => $id), null, 50, 0),
            'invoices' => $invoice->listFiltered(array('tenant_renter_id' => $id), null, 20, 0),
            'portalUser' => $portalUser,
            'canManage' => Auth::hasRole(explode(',', self::MANAGE)),
        ));
    }

    public function edit($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $renter = new Renter();
        $row = $this->findOrFail($renter, $id);
        $this->render('renters/form', array('title' => 'Edit ' . $row['primary_contact_name'], 'renter' => $row));
    }

    public function update($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $renter = new Renter();
        $this->findOrFail($renter, $id);
        $data = $this->input();
        $this->validateOrRedirect($data, $this->rules(), "/renters/$id/edit");
        $renter->update($id, $data);
        $this->logActivity('tenant', $id, 'updated', 'Tenant updated: ' . $data['primary_contact_name']);
        $this->success('Tenant updated.', '/renters/' . $id);
    }

    public function delete($id)
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $renter = new Renter();
        $row = $this->findOrFail($renter, $id);
        if ($renter->hasLeases($id)) {
            $this->failWith('This tenant has leases and cannot be deleted.', '/renters/' . $id);
        }
        $renter->delete($id);
        if ($row['tenant_portal_user_id']) {
            $user = new User();
            $user->update($row['tenant_portal_user_id'], array('is_active' => 0));
        }
        $this->logActivity('tenant', $id, 'deleted', 'Tenant deleted: ' . $row['primary_contact_name']);
        $this->success('Tenant deleted.', '/renters');
    }

    public function storeContact($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $renter = new Renter();
        $this->findOrFail($renter, $id);
        $data = Request::only(array('name', 'email', 'phone', 'relationship'));
        $this->validateOrRedirect($data, array('name' => 'required|max:150', 'email' => 'email', 'phone' => 'phone', 'relationship' => 'max:50'), '/renters/' . $id);
        $data += array('email' => null, 'phone' => null, 'relationship' => null);
        $renter->addContact($id, $data);
        $this->logActivity('tenant', $id, 'updated', 'Contact added: ' . $data['name']);
        $this->success('Contact added.', '/renters/' . $id);
    }

    public function deleteContact($id, $contactId)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $renter = new Renter();
        $this->findOrFail($renter, $id);
        $renter->deleteContact($id, $contactId);
        $this->success('Contact removed.', '/renters/' . $id);
    }

    public function createPortalAccess($id)
    {
        $this->requireRole(explode(',', self::MANAGE));
        $this->guardPost();
        $renter = new Renter();
        $row = $this->findOrFail($renter, $id);
        if ($row['tenant_portal_user_id']) {
            $this->failWith('This tenant already has portal access.', '/renters/' . $id);
        }
        if (!$row['email']) {
            $this->failWith('Add an email address before enabling portal access.', '/renters/' . $id);
        }
        $user = new User();
        if ($user->emailTaken($row['email'])) {
            $this->failWith('Another login already uses this email address.', '/renters/' . $id);
        }
        list($userId) = $user->createPortalUser($row['primary_contact_name'], $row['email'], 'tenant_user');
        $renter->update($id, array('tenant_portal_user_id' => $userId));
        $this->logActivity('user', $userId, 'created', 'Tenant portal access created for ' . $row['primary_contact_name']);
        $this->success('Portal access created. Login details were emailed to ' . $row['email'] . '.', '/renters/' . $id);
    }
}
