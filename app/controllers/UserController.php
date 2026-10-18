<?php
// FILE: /app/controllers/UserController.php
// Staff user management for tenant admins. Portal users are created from the tenant/owner screens.

class UserController extends Controller
{
    public function index()
    {
        $this->requireRole('tenant_admin');
        $user = new User();
        $tenant = new Tenant();
        $this->render('users/index', array(
            'title' => 'Users',
            'users' => $user->all(array(), 'role ASC, name ASC'),
            'subscription' => $tenant->subscription(Auth::tenantId()),
        ));
    }

    public function create()
    {
        $this->requireRole('tenant_admin');
        $this->render('users/form', array('title' => 'New user', 'user' => null));
    }

    public function store()
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $data = Request::only(array('name', 'email', 'phone', 'role', 'password'));
        $this->validateOrRedirect($data, array(
            'name' => 'required|max:100', 'email' => 'required|email|max:190', 'phone' => 'phone',
            'role' => 'required|in:' . User::STAFF_ROLES, 'password' => 'required|password',
        ), '/users/create');
        $user = new User();
        if ($user->emailTaken($data['email'])) {
            $this->failWith('A user with this email already exists.', '/users/create');
        }
        $tenant = new Tenant();
        if ($error = $tenant->quotaError(Auth::tenantId(), 'users')) {
            $this->failWith($error, '/users');
        }
        $id = $user->createUser($data);
        $this->logActivity('user', $id, 'created', 'User created: ' . $data['email'] . ' (' . $data['role'] . ')');
        $this->success('User created.', '/users');
    }

    public function edit($id)
    {
        $this->requireRole('tenant_admin');
        $user = new User();
        $row = $this->findOrFail($user, $id);
        $this->render('users/form', array('title' => 'Edit ' . $row['name'], 'user' => $row));
    }

    public function update($id)
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $user = new User();
        $row = $this->findOrFail($user, $id);
        $isPortal = in_array($row['role'], array('tenant_user', 'owner_user'), true);
        $data = Request::only(array('name', 'email', 'phone', 'role', 'password'));
        if ($isPortal) {
            $data['role'] = $row['role'];
        }
        $rules = array('name' => 'required|max:100', 'email' => 'required|email|max:190', 'phone' => 'phone', 'password' => 'password');
        if (!$isPortal) {
            $rules['role'] = 'required|in:' . User::STAFF_ROLES;
        }
        $this->validateOrRedirect($data, $rules, "/users/$id/edit");
        if ($user->emailTaken($data['email'], $id)) {
            $this->failWith('A user with this email already exists.', "/users/$id/edit");
        }
        $data['email'] = strtolower($data['email']);
        $data['is_active'] = Request::post('is_active') ? 1 : 0;

        if ((int) $id === Auth::id() && ($data['role'] !== 'tenant_admin' || !$data['is_active'])) {
            $this->failWith('You cannot remove your own admin access.', "/users/$id/edit");
        }
        if (!$row['is_active'] && $data['is_active'] && !$isPortal) {
            $tenant = new Tenant();
            if ($error = $tenant->quotaError(Auth::tenantId(), 'users')) {
                $this->failWith($error, "/users/$id/edit");
            }
        }
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }
        $user->update($id, $data);
        $this->logActivity('user', $id, 'updated', 'User updated: ' . $data['email'] . ($data['is_active'] ? '' : ' (deactivated)'));
        $this->success('User updated.', '/users');
    }
}
