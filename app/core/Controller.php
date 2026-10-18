<?php
// FILE: /app/core/Controller.php

class Controller
{
    protected $view;
    protected $db;

    public function __construct()
    {
        $this->view = new View();
        $this->db = Database::getInstance()->getConnection();
    }

    protected function render($view, $data = array(), $layout = 'default')
    {
        $this->view->render($view, $data, $layout);
    }

    protected function requireAuth()
    {
        if (!Auth::check()) {
            Session::flash('error', 'Please log in to continue.');
            Response::redirect('/login');
        }
    }

    protected function requireRole($roles)
    {
        $this->requireAuth();
        if (!Auth::hasRole((array) $roles)) {
            Response::forbidden();
        }
    }

    // Call at the top of every state-changing action: verifies CSRF and blocks writes
    // while the tenant's subscription is inactive (billing actions pass $allowReadOnly).
    protected function guardPost($allowReadOnly = false)
    {
        if (!CSRF::isValidRequest()) {
            Response::errorPage(419, 'Session expired', 'Your form expired. Go back, refresh the page and try again.');
        }
        $tenantId = Auth::tenantId();
        if (!$allowReadOnly && $tenantId) {
            $tenant = new Tenant();
            if ($tenant->isReadOnly($tenantId)) {
                Session::flash('error', 'Your subscription is not active, so the account is read-only. Settle billing to make changes.');
                Response::redirect(Auth::isStaff() ? '/settings/billing' : '/');
            }
        }
    }

    // Validates $data; on failure flashes errors plus the submitted input and redirects.
    protected function validateOrRedirect($data, $rules, $redirectTo)
    {
        $validator = new ValidationHelper();
        if ($validator->validate($data, $rules)) {
            return;
        }
        $old = $_POST;
        unset($old['csrf_token'], $old['password'], $old['password_confirm']);
        Session::flash('old_input', $old);
        Session::flash('error', implode(' ', $validator->allMessages()));
        Response::redirect($redirectTo);
    }

    protected function failWith($message, $redirectTo)
    {
        $old = $_POST;
        unset($old['csrf_token'], $old['password'], $old['password_confirm']);
        Session::flash('old_input', $old);
        Session::flash('error', $message);
        Response::redirect($redirectTo);
    }

    protected function success($message, $redirectTo)
    {
        Session::flash('success', $message);
        Response::redirect($redirectTo);
    }

    // Tenant-scoped lookup; a record from another tenant is indistinguishable from a missing one.
    protected function findOrFail(Model $model, $id)
    {
        $row = $model->find($id);
        if (!$row) {
            Response::notFound();
        }
        return $row;
    }

    // Property managers only see properties assigned to them; null means "all properties".
    protected function propertyScope()
    {
        if (Auth::role() !== 'property_manager') {
            return null;
        }
        $property = new Property();
        return $property->idsManagedBy(Auth::id());
    }

    protected function assertPropertyAccess($propertyId)
    {
        $scope = $this->propertyScope();
        if ($scope !== null && !in_array((int) $propertyId, $scope, true)) {
            Response::notFound();
        }
    }

    protected function logActivity($entityType, $entityId, $action, $description = '')
    {
        ActivityLog::record(Auth::tenantId(), Auth::id(), $entityType, $entityId, $action, $description);
    }

    protected function page()
    {
        return max(1, (int) Request::get('page', 1));
    }
}
