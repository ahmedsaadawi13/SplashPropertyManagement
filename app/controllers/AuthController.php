<?php
// FILE: /app/controllers/AuthController.php

class AuthController extends Controller {
    public function showLogin() {
        if (Auth::check()) {
            Response::redirect('/dashboard');
        }

        $this->view->render('auth.login', [
            'csrf_token' => CSRF::getToken()
        ], 'auth');
    }

    public function login() {
        CSRF::verify();

        $email = Request::post('email');
        $password = Request::post('password');

        $result = Auth::attempt($email, $password);

        if ($result['success']) {
            Response::redirect('/dashboard');
        } else {
            Session::flash('error', $result['message']);
            Response::redirect('/login');
        }
    }

    public function logout() {
        Auth::logout();
        Response::redirect('/login');
    }

    public function showRegister() {
        $planModel = $this->model('Plan');
        $plans = $planModel->getActivePublic();

        $this->view->render('auth.register', [
            'csrf_token' => CSRF::getToken(),
            'plans' => $plans
        ], 'auth');
    }

    public function register() {
        CSRF::verify();

        $validator = new ValidationHelper();
        $valid = $validator->validate(Request::post(), [
            'company_name' => 'required|min:2|max:100',
            'name' => 'required|min:2|max:100',
            'email' => 'required|email',
            'password' => 'required|min:8',
            'password_confirm' => 'required|match:password',
            'plan_id' => 'required|integer'
        ]);

        if (!$valid) {
            Session::flash('error', $validator->getFirstError());
            Response::redirect('/register');
        }

        try {
            $db = Database::getInstance();
            $db->beginTransaction();

            $tenantModel = $this->model('Tenant');
            $tenantId = $tenantModel->create([
                'company_name' => Request::post('company_name'),
                'is_active' => 1
            ]);

            $userModel = $this->model('User');
            $userId = $userModel->create([
                'tenant_id' => $tenantId,
                'name' => Request::post('name'),
                'email' => Request::post('email'),
                'password' => password_hash(Request::post('password'), PASSWORD_DEFAULT),
                'role' => 'tenant_admin',
                'is_active' => 1
            ]);

            $sql = "INSERT INTO tenant_usage (tenant_id, properties_count, units_count, active_leases_count,
                    maintenance_requests_this_month, storage_bytes_used, api_calls_this_month, updated_at)
                    VALUES (:tenant_id, 0, 0, 0, 0, 0, 0, NOW())";
            $stmt = $db->getConnection()->prepare($sql);
            $stmt->execute([':tenant_id' => $tenantId]);

            $sql = "INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, start_date, renewal_date, created_at, updated_at)
                    VALUES (:tenant_id, :plan_id, 'trialing', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY), NOW(), NOW())";
            $stmt = $db->getConnection()->prepare($sql);
            $stmt->execute([
                ':tenant_id' => $tenantId,
                ':plan_id' => Request::post('plan_id')
            ]);

            $db->commit();

            Session::flash('success', 'Registration successful! Please log in.');
            Response::redirect('/login');

        } catch (Exception $e) {
            $db->rollback();
            error_log("Registration error: " . $e->getMessage());
            Session::flash('error', 'Registration failed. Please try again.');
            Response::redirect('/register');
        }
    }
}
