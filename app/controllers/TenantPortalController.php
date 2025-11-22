<?php
// FILE: /app/controllers/TenantPortalController.php

class TenantPortalController extends Controller {
    public function dashboard() {
        $this->checkRole(['tenant_user']);

        $userId = $this->getCurrentUserId();

        $sql = "SELECT t.id as tenant_id FROM tenants t WHERE t.tenant_portal_user_id = :user_id AND t.tenant_id = :system_tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $tenantData = $stmt->fetch();

        if (!$tenantData) {
            Response::forbidden();
        }

        $tenantId = $tenantData['tenant_id'];

        $leaseModel = $this->model('Lease');
        $sql = "SELECT l.*, p.name as property_name, u.unit_number
                FROM leases l
                JOIN properties p ON l.property_id = p.id
                JOIN units u ON l.unit_id = u.id
                WHERE l.tenant_id = :tenant_id
                AND l.tenant_id = :system_tenant_id
                AND l.status = 'active'
                ORDER BY l.start_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $leases = $stmt->fetchAll();

        $invoiceModel = $this->model('Invoice');
        $sql = "SELECT * FROM invoices
                WHERE tenant_id = :tenant_id
                AND tenant_id = :system_tenant_id
                AND status IN ('issued', 'partially_paid')
                ORDER BY due_date ASC
                LIMIT 5";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $upcomingInvoices = $stmt->fetchAll();

        $maintenanceModel = $this->model('MaintenanceRequest');
        $sql = "SELECT * FROM maintenance_requests
                WHERE tenant_id = :tenant_id
                AND tenant_id = :system_tenant_id
                ORDER BY created_at DESC
                LIMIT 5";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $recentMaintenance = $stmt->fetchAll();

        $this->view->render('portal.tenant.dashboard', [
            'leases' => $leases,
            'upcomingInvoices' => $upcomingInvoices,
            'recentMaintenance' => $recentMaintenance
        ], 'portal');
    }

    public function leases() {
        $this->checkRole(['tenant_user']);

        $userId = $this->getCurrentUserId();

        $sql = "SELECT t.id as tenant_id FROM tenants t WHERE t.tenant_portal_user_id = :user_id AND t.tenant_id = :system_tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $tenantData = $stmt->fetch();

        if (!$tenantData) {
            Response::forbidden();
        }

        $tenantId = $tenantData['tenant_id'];

        $sql = "SELECT l.*, p.name as property_name, p.address_line1, p.city,
                       u.unit_number
                FROM leases l
                JOIN properties p ON l.property_id = p.id
                JOIN units u ON l.unit_id = u.id
                WHERE l.tenant_id = :tenant_id
                AND l.tenant_id = :system_tenant_id
                ORDER BY l.start_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $leases = $stmt->fetchAll();

        $this->view->render('portal.tenant.leases', [
            'leases' => $leases
        ], 'portal');
    }

    public function payments() {
        $this->checkRole(['tenant_user']);

        $userId = $this->getCurrentUserId();

        $sql = "SELECT t.id as tenant_id FROM tenants t WHERE t.tenant_portal_user_id = :user_id AND t.tenant_id = :system_tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $tenantData = $stmt->fetch();

        if (!$tenantData) {
            Response::forbidden();
        }

        $tenantId = $tenantData['tenant_id'];

        $sql = "SELECT i.*, p.name as property_name, u.unit_number
                FROM invoices i
                JOIN properties p ON i.property_id = p.id
                JOIN units u ON i.unit_id = u.id
                WHERE i.tenant_id = :tenant_id
                AND i.tenant_id = :system_tenant_id
                ORDER BY i.due_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $invoices = $stmt->fetchAll();

        $this->view->render('portal.tenant.payments', [
            'invoices' => $invoices,
            'csrf_token' => CSRF::getToken()
        ], 'portal');
    }

    public function makePayment() {
        $this->checkRole(['tenant_user']);
        CSRF::verify();

        $invoiceId = Request::post('invoice_id');
        $amount = Request::post('amount');

        $invoiceModel = $this->model('Invoice');
        $invoice = $invoiceModel->find($invoiceId);

        if (!$invoice) {
            Session::flash('error', 'Invoice not found');
            Response::redirect('/portal/tenant/payments');
        }

        $result = PaymentHelper::processOnlinePayment(
            $invoice['lease_id'],
            $amount,
            $invoice['currency'],
            $invoiceId,
            'online'
        );

        if ($result['success']) {
            PaymentHelper::recordPayment(
                $invoice['lease_id'],
                $invoice['tenant_id'],
                $invoice['property_id'],
                $invoice['unit_id'],
                $amount,
                $invoice['currency'],
                'online',
                $result['transaction_reference'],
                $invoiceId
            );

            Session::flash('success', 'Payment processed successfully');
        } else {
            Session::flash('error', 'Payment failed. Please try again.');
        }

        Response::redirect('/portal/tenant/payments');
    }

    public function maintenance() {
        $this->checkRole(['tenant_user']);

        $userId = $this->getCurrentUserId();

        $sql = "SELECT t.id as tenant_id FROM tenants t WHERE t.tenant_portal_user_id = :user_id AND t.tenant_id = :system_tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $tenantData = $stmt->fetch();

        if (!$tenantData) {
            Response::forbidden();
        }

        $tenantId = $tenantData['tenant_id'];

        $sql = "SELECT mr.*, p.name as property_name, u.unit_number
                FROM maintenance_requests mr
                JOIN properties p ON mr.property_id = p.id
                LEFT JOIN units u ON mr.unit_id = u.id
                WHERE mr.tenant_id = :tenant_id
                AND mr.tenant_id = :system_tenant_id
                ORDER BY mr.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $requests = $stmt->fetchAll();

        $this->view->render('portal.tenant.maintenance', [
            'requests' => $requests,
            'csrf_token' => CSRF::getToken()
        ], 'portal');
    }

    public function createMaintenanceRequest() {
        $this->checkRole(['tenant_user']);
        CSRF::verify();

        $userId = $this->getCurrentUserId();

        $sql = "SELECT t.id as tenant_id FROM tenants t WHERE t.tenant_portal_user_id = :user_id AND t.tenant_id = :system_tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':system_tenant_id' => $this->getCurrentTenantId()
        ]);
        $tenantData = $stmt->fetch();

        if (!$tenantData) {
            Response::forbidden();
        }

        $maintenanceModel = $this->model('MaintenanceRequest');
        $data = Request::only([
            'property_id', 'unit_id', 'category', 'priority', 'title', 'description'
        ]);

        $data['tenant_id'] = $tenantData['tenant_id'];
        $data['status'] = 'new';
        $data['requested_by_user_id'] = $userId;
        $data['requested_via'] = 'tenant_portal';

        $id = $maintenanceModel->create($data);

        Session::flash('success', 'Maintenance request submitted successfully');
        Response::redirect('/portal/tenant/maintenance');
    }
}
