<?php
// FILE: /app/controllers/DashboardController.php

class DashboardController extends Controller {
    public function index() {
        $this->checkAuth();

        $role = Session::get('role');

        if ($role === 'tenant_user') {
            Response::redirect('/portal/tenant/dashboard');
        } elseif ($role === 'owner_user') {
            Response::redirect('/portal/owner/dashboard');
        }

        $propertyModel = $this->model('Property');
        $unitModel = $this->model('Unit');
        $leaseModel = $this->model('Lease');
        $invoiceModel = $this->model('Invoice');
        $maintenanceModel = $this->model('MaintenanceRequest');

        $totalProperties = $propertyModel->count();
        $totalUnits = $unitModel->count();
        $activeLeases = $leaseModel->count(['status' => 'active']);
        $overdueInvoices = count($invoiceModel->getOverdue());
        $openMaintenanceRequests = count($maintenanceModel->getOpen());

        $recentInvoices = $invoiceModel->all([], 'created_at DESC', 5);
        $recentMaintenance = $maintenanceModel->all([], 'created_at DESC', 5);

        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN i.status = 'paid' AND MONTH(i.due_date) = MONTH(CURDATE()) THEN i.total_amount ELSE 0 END), 0) as monthly_income,
                    COALESCE(SUM(CASE WHEN i.status IN ('issued', 'partially_paid') AND i.due_date < CURDATE() THEN i.total_amount ELSE 0 END), 0) as overdue_amount
                FROM invoices i
                WHERE i.tenant_id = :tenant_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tenant_id' => $this->getCurrentTenantId()]);
        $financials = $stmt->fetch();

        $this->view->render('dashboard.index', [
            'totalProperties' => $totalProperties,
            'totalUnits' => $totalUnits,
            'activeLeases' => $activeLeases,
            'overdueInvoices' => $overdueInvoices,
            'openMaintenanceRequests' => $openMaintenanceRequests,
            'monthlyIncome' => $financials['monthly_income'],
            'overdueAmount' => $financials['overdue_amount'],
            'recentInvoices' => $recentInvoices,
            'recentMaintenance' => $recentMaintenance
        ]);
    }
}
