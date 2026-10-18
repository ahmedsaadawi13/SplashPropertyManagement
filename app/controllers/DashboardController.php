<?php
// FILE: /app/controllers/DashboardController.php

class DashboardController extends Controller
{
    public function index()
    {
        $this->requireRole(explode(',', User::STAFF_ROLES));

        if (Auth::role() === 'maintenance_staff') {
            $wo = new WorkOrder();
            $this->render('dashboard/maintenance', array('title' => 'My work orders', 'workOrders' => $wo->assignedTo(Auth::id())));
            return;
        }

        $scope = $this->propertyScope();
        $report = new Report();
        $invoice = new Invoice();
        $maintenance = new MaintenanceRequest();
        $tenant = new Tenant();

        $this->render('dashboard/index', array(
            'title' => 'Dashboard',
            'stats' => $report->dashboardStats($scope),
            'overdueInvoices' => $invoice->listFiltered(array('status' => 'overdue'), $scope, 5, 0),
            'openRequests' => $maintenance->listFiltered(array('status' => 'open'), $scope, null, 5, 0),
            'subscription' => $tenant->subscription(Auth::tenantId()),
            'readOnly' => $tenant->isReadOnly(Auth::tenantId()),
        ));
    }
}
