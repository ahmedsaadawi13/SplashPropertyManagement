<?php
// FILE: /app/core/Controller.php

class Controller {
    protected $view;

    public function __construct() {
        $this->view = new View();
    }

    protected function model($model) {
        $modelPath = dirname(__DIR__) . '/models/' . $model . '.php';
        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $model();
        }
        throw new Exception("Model $model not found");
    }

    protected function checkAuth() {
        if (!Auth::check()) {
            Response::redirect('/login');
            exit;
        }
    }

    protected function checkRole($allowedRoles) {
        $this->checkAuth();

        if (!is_array($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }

        $userRole = Session::get('role');
        if (!in_array($userRole, $allowedRoles)) {
            Response::forbidden();
            exit;
        }
    }

    protected function checkPermission($permission) {
        $this->checkAuth();
        // Basic permission check - can be extended
        return true;
    }

    protected function json($data, $statusCode = 200) {
        Response::json($data, $statusCode);
    }

    protected function error($message, $code = 400) {
        Response::json([
            'status' => 'error',
            'message' => $message,
            'code' => $code
        ], $code);
    }

    protected function success($data, $message = 'Success') {
        Response::json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ]);
    }

    protected function getCurrentTenantId() {
        return Session::get('tenant_id');
    }

    protected function getCurrentUserId() {
        return Session::get('user_id');
    }

    protected function logActivity($entityType, $entityId, $action, $description = '') {
        $activityLog = $this->model('ActivityLog');
        $activityLog->create([
            'tenant_id' => $this->getCurrentTenantId(),
            'user_id' => $this->getCurrentUserId(),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
}
