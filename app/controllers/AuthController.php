<?php
// FILE: /app/controllers/AuthController.php

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
        $portal = strpos(Request::uri(), '/portal/tenant') === 0 ? 'Tenant portal' : (strpos(Request::uri(), '/portal/owner') === 0 ? 'Owner portal' : null);
        $this->render('auth/login', array('title' => $portal ? $portal . ' login' : 'Log in', 'portal' => $portal), 'auth');
    }

    public function login()
    {
        if (!CSRF::isValidRequest()) {
            $this->failWith('Your session expired. Please try again.', '/login');
        }
        $result = Auth::attempt(Request::post('email'), Request::post('password'), Request::ip());
        if (!$result['success']) {
            Session::flash('old_input', array('email' => Request::post('email')));
            $this->failWith($result['message'], '/login');
        }
        Response::redirect('/');
    }

    public function logout()
    {
        if (CSRF::isValidRequest()) {
            Auth::logout();
        }
        Response::redirect('/login');
    }

    public function showRegister()
    {
        $plan = new Plan();
        $this->render('auth/register', array('title' => 'Start your free trial', 'plans' => $plan->active()), 'auth');
    }

    public function register()
    {
        if (!CSRF::isValidRequest()) {
            $this->failWith('Your session expired. Please try again.', '/register');
        }
        $data = Request::only(array('company_name', 'timezone', 'default_currency', 'name', 'email', 'password', 'password_confirm', 'plan_id'));
        $this->validateOrRedirect($data, array(
            'company_name' => 'required|min:2|max:200',
            'timezone' => 'required|timezone',
            'default_currency' => 'required|currency',
            'name' => 'required|min:2|max:100',
            'email' => 'required|email|max:190',
            'password' => 'required|password',
            'password_confirm' => 'required|match:password',
            'plan_id' => 'required|integer',
        ), '/register');

        $plan = new Plan();
        $selected = $plan->find($data['plan_id']);
        if (!$selected || !$selected['is_active']) {
            $this->failWith('Please choose a valid plan.', '/register');
        }
        $user = new User();
        if ($user->emailTaken($data['email'])) {
            $this->failWith('An account with this email already exists.', '/register');
        }

        $trialDays = (int) PlatformController::setting('trial_days', 14);
        $tenant = new Tenant();
        $tenant->register($data['company_name'], $data['timezone'], $data['default_currency'], $data['name'], $data['email'], $data['password'], (int) $selected['id'], $trialDays);

        $this->success('Your account is ready with a ' . $trialDays . '-day trial. Please log in.', '/login');
    }

    public function showPassword()
    {
        $this->requireAuth();
        $layout = Auth::hasRole(array('tenant_user', 'owner_user')) ? 'portal' : 'default';
        $this->render('auth/password', array('title' => 'Change password'), $layout);
    }

    public function changePassword()
    {
        $this->requireAuth();
        if (!CSRF::isValidRequest()) {
            $this->failWith('Your session expired. Please try again.', '/account/password');
        }
        $data = Request::only(array('current_password', 'password', 'password_confirm'));
        $this->validateOrRedirect($data, array(
            'current_password' => 'required',
            'password' => 'required|password',
            'password_confirm' => 'required|match:password',
        ), '/account/password');

        $stmt = $this->db->prepare('SELECT password FROM users WHERE id = :id');
        $stmt->execute(array(':id' => Auth::id()));
        if (!password_verify($data['current_password'], $stmt->fetchColumn())) {
            $this->failWith('Your current password is incorrect.', '/account/password');
        }
        $this->db->prepare('UPDATE users SET password = :p, updated_at = UTC_TIMESTAMP() WHERE id = :id')
            ->execute(array(':p' => password_hash($data['password'], PASSWORD_DEFAULT), ':id' => Auth::id()));
        Session::regenerate();
        ActivityLog::record(Auth::tenantId(), Auth::id(), 'user', Auth::id(), 'updated', 'Password changed');
        $this->success('Password updated.', '/');
    }
}
