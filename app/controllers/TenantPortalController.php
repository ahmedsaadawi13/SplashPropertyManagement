<?php
// FILE: /app/controllers/TenantPortalController.php
// Renter self-service. Every lookup is pinned to the renter linked to the logged-in user.

class TenantPortalController extends Controller
{
    private function renter()
    {
        $this->requireRole('tenant_user');
        $renter = new Renter();
        $row = $renter->findByPortalUser(Auth::id());
        if (!$row) {
            Response::forbidden('Your login is not linked to a tenant profile. Please contact your property manager.');
        }
        $tenant = new Tenant();
        if (!$tenant->hasFeature(Auth::tenantId(), 'tenant_portal')) {
            Response::forbidden('The tenant portal is not enabled for this company.');
        }
        return $row;
    }

    private function ownLease($renter, $leaseId)
    {
        $lease = new Lease();
        $row = $lease->find($leaseId);
        if (!$row || (int) $row['tenant_renter_id'] !== (int) $renter['id'] || $row['status'] === 'draft') {
            Response::notFound();
        }
        return $row;
    }

    public function dashboard()
    {
        $renter = $this->renter();
        $lease = new Lease();
        $invoice = new Invoice();
        $maintenance = new MaintenanceRequest();
        $open = $invoice->openForRenter($renter['id']);
        $balanceCents = 0;
        foreach ($open as $i) {
            $balanceCents += MoneyHelper::toCents($i['total_amount']) - MoneyHelper::toCents($i['amount_paid']);
        }
        $this->render('portal/tenant/dashboard', array(
            'title' => 'My home',
            'renter' => $renter,
            'leases' => array_filter($lease->forRenter($renter['id']), function ($l) {
                return $l['status'] === 'active';
            }),
            'openInvoices' => $open,
            'nextDue' => $open ? $open[0] : null,
            'balance' => MoneyHelper::fromCents($balanceCents),
            'requests' => array_slice($maintenance->forRenter($renter['id']), 0, 5),
        ), 'portal');
    }

    public function leases()
    {
        $renter = $this->renter();
        $lease = new Lease();
        $leases = $lease->forRenter($renter['id']);
        $files = array();
        foreach ($leases as $l) {
            $files[$l['id']] = $lease->files($l['id']);
        }
        $this->render('portal/tenant/leases', array('title' => 'My leases', 'leases' => $leases, 'files' => $files), 'portal');
    }

    public function downloadLeaseFile($leaseId, $fileId)
    {
        $renter = $this->renter();
        $this->ownLease($renter, $leaseId);
        $files = new LeaseFile();
        $file = $this->findOrFail($files, $fileId);
        if ((int) $file['lease_id'] !== (int) $leaseId) {
            Response::notFound();
        }
        $uploader = new FileUploadHelper();
        Response::sendFile($uploader->fullPath($file['file_path'], Auth::tenantId()), $file['original_name'], $file['mime_type']);
    }

    public function payments()
    {
        $renter = $this->renter();
        $invoice = new Invoice();
        $tenant = new Tenant();
        $ledger = $invoice->ledgerForRenter($renter['id']);
        $running = 0;
        foreach ($ledger as &$row) {
            $running += MoneyHelper::toCents($row['charge']) - MoneyHelper::toCents($row['payment']);
            $row['balance'] = MoneyHelper::fromCents($running);
        }
        $this->render('portal/tenant/payments', array(
            'title' => 'Payments',
            'ledger' => $ledger,
            'openInvoices' => $invoice->openForRenter($renter['id']),
            'onlinePayments' => $tenant->hasFeature(Auth::tenantId(), 'online_payments'),
            'preselect' => (int) Request::get('invoice_id'),
        ), 'portal');
    }

    public function pay()
    {
        $renter = $this->renter();
        $this->guardPost();
        $tenant = new Tenant();
        if (!$tenant->hasFeature(Auth::tenantId(), 'online_payments')) {
            $this->failWith('Online payments are not enabled.', '/portal/tenant/payments');
        }
        $data = Request::only(array('invoice_id', 'amount', 'card_number', 'card_name'));
        $this->validateOrRedirect($data, array(
            'invoice_id' => 'required|integer', 'amount' => 'required|numeric|gt:0', 'card_number' => 'required|max:30', 'card_name' => 'required|max:100',
        ), '/portal/tenant/payments');
        $invoice = new Invoice();
        $inv = $invoice->find($data['invoice_id']);
        if (!$inv || (int) $inv['tenant_renter_id'] !== (int) $renter['id']) {
            Response::notFound();
        }
        try {
            $paymentId = PaymentHelper::payInvoiceOnline(Auth::tenantId(), $inv['id'], $data['amount'], $data['card_number']);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/portal/tenant/payments?invoice_id=' . (int) $inv['id']);
        }
        $this->success('Payment successful. Your receipt is below.', '/portal/tenant/payments/' . $paymentId . '/receipt');
    }

    public function receipt($paymentId)
    {
        $renter = $this->renter();
        $payment = new Payment();
        $row = $payment->detail($paymentId);
        if (!$row || (int) $row['tenant_renter_id'] !== (int) $renter['id']) {
            Response::notFound();
        }
        $this->render('payments/receipt', array('title' => 'Receipt #' . $row['id'], 'payment' => $row, 'backUrl' => '/portal/tenant/payments'), 'portal');
    }

    public function maintenance()
    {
        $renter = $this->renter();
        $maintenance = new MaintenanceRequest();
        $lease = new Lease();
        $leaseOptions = array();
        foreach ($lease->forRenter($renter['id']) as $l) {
            if ($l['status'] === 'active') {
                $leaseOptions[$l['id']] = $l['property_name'] . ' - ' . $l['unit_number'];
            }
        }
        $this->render('portal/tenant/maintenance', array(
            'title' => 'Maintenance requests',
            'requests' => $maintenance->forRenter($renter['id']),
            'leaseOptions' => $leaseOptions,
        ), 'portal');
    }

    public function createMaintenance()
    {
        $renter = $this->renter();
        $this->guardPost();
        $data = Request::only(array('lease_id', 'category', 'priority', 'title', 'description'));
        $this->validateOrRedirect($data, array(
            'lease_id' => 'required|integer', 'category' => 'required|in:plumbing,electrical,hvac,general,other',
            'priority' => 'required|in:low,normal,high,emergency', 'title' => 'required|max:255', 'description' => 'required|max:5000',
        ), '/portal/tenant/maintenance');
        $lease = $this->ownLease($renter, $data['lease_id']);
        if ($lease['status'] !== 'active') {
            $this->failWith('Requests can only be submitted for an active lease.', '/portal/tenant/maintenance');
        }

        $model = new MaintenanceRequest();
        try {
            $id = $model->createRequest(array(
                'property_id' => $lease['property_id'], 'unit_id' => $lease['unit_id'], 'lease_id' => $lease['id'], 'tenant_renter_id' => $renter['id'],
                'category' => $data['category'], 'priority' => $data['priority'], 'title' => $data['title'], 'description' => $data['description'],
                'requested_by_user_id' => Auth::id(), 'requested_via' => 'tenant_portal',
            ));
        } catch (DomainException $e) {
            $this->failWith('We could not accept new requests online right now. Please call the office.', '/portal/tenant/maintenance');
        }

        $file = Request::file('photo');
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploader = new FileUploadHelper();
            $meta = $uploader->upload($file, 'maintenance', array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'));
            if ($meta) {
                $files = new MaintenanceFile();
                $files->create($meta + array('maintenance_request_id' => $id, 'uploaded_by_user_id' => Auth::id()));
            } else {
                Session::flash('error', 'Request submitted, but the attachment was rejected: ' . $uploader->firstError());
            }
        }
        $this->success('Request submitted. We will keep you updated here.', '/portal/tenant/maintenance/' . $id);
    }

    private function ownRequest($renter, $id)
    {
        $model = new MaintenanceRequest();
        $row = $model->detail($id);
        if (!$row || (int) $row['tenant_renter_id'] !== (int) $renter['id']) {
            Response::notFound();
        }
        return $row;
    }

    public function showMaintenance($id)
    {
        $renter = $this->renter();
        $row = $this->ownRequest($renter, $id);
        $model = new MaintenanceRequest();
        $this->render('portal/tenant/maintenance_show', array(
            'title' => $row['title'], 'request' => $row, 'comments' => $model->comments($id, false),
        ), 'portal');
    }

    public function commentMaintenance($id)
    {
        $renter = $this->renter();
        $row = $this->ownRequest($renter, $id);
        $this->guardPost();
        $comment = Request::post('comment');
        $this->validateOrRedirect(array('comment' => $comment), array('comment' => 'required|max:5000'), '/portal/tenant/maintenance/' . $id);
        $model = new MaintenanceRequest();
        $model->addComment($id, Auth::id(), $comment, false);
        NotificationHelper::notifyRoles(Auth::tenantId(), array('property_manager', 'tenant_admin'), 'maintenance_reply',
            'Tenant replied on "' . $row['title'] . '"', mb_substr($comment, 0, 200));
        $this->success('Reply sent.', '/portal/tenant/maintenance/' . $id);
    }
}
