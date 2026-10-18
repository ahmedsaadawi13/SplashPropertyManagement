<?php
// FILE: /app/controllers/InvoiceController.php

class InvoiceController extends Controller
{
    const FINANCE = 'tenant_admin,accountant';
    const VIEW = 'tenant_admin,property_manager,accountant';

    private function loadInvoice($id)
    {
        $invoice = new Invoice();
        $row = $invoice->detail($id);
        if (!$row) {
            Response::notFound();
        }
        $this->assertPropertyAccess($row['property_id']);
        return $row;
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $filters = array('status' => Request::get('status'), 'property_id' => Request::get('property_id'));
        $invoice = new Invoice();
        $scope = $this->propertyScope();
        $paginator = new PaginatorHelper($invoice->countFiltered($filters, $scope), 25, $this->page());
        $property = new Property();
        $this->render('invoices/index', array(
            'title' => 'Invoices',
            'invoices' => $invoice->listFiltered($filters, $scope, $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
            'filters' => $filters,
            'propertyOptions' => $property->options($scope),
            'canFinance' => Auth::hasRole(explode(',', self::FINANCE)),
        ));
    }

    public function create()
    {
        $this->requireRole(explode(',', self::FINANCE));
        $lease = new Lease();
        $leases = array();
        foreach ($lease->listFiltered(array('status' => 'active'), null, 1000, 0) as $l) {
            $leases[$l['id']] = $l['lease_number'] . ' - ' . $l['renter_name'] . ' (' . $l['property_name'] . ' ' . $l['unit_number'] . ')';
        }
        $coa = new ChartOfAccount();
        $this->render('invoices/form', array('title' => 'New invoice', 'leases' => $leases, 'accounts' => $coa->incomeOptions(),
            'presetLease' => Request::get('lease_id'), 'today' => DateTimeHelper::today()));
    }

    public function store()
    {
        $this->requireRole(explode(',', self::FINANCE));
        $this->guardPost();
        $data = Request::only(array('lease_id', 'issue_date', 'due_date', 'notes'));
        $this->validateOrRedirect($data, array(
            'lease_id' => 'required|integer', 'issue_date' => 'required|date', 'due_date' => 'required|date|after_or_equal:issue_date', 'notes' => 'max:2000',
        ), '/invoices/create');

        $lease = new Lease();
        $l = $lease->find($data['lease_id']);
        if (!$l || $l['status'] === 'draft') {
            $this->failWith('Choose an active lease.', '/invoices/create');
        }

        $coa = new ChartOfAccount();
        $validAccounts = $coa->incomeOptions();
        $items = array();
        $descriptions = (array) Request::post('item_description', array());
        $amounts = (array) Request::post('item_amount', array());
        $accounts = (array) Request::post('item_account', array());
        foreach ($descriptions as $i => $desc) {
            $desc = trim((string) $desc);
            $amount = isset($amounts[$i]) ? trim((string) $amounts[$i]) : '';
            if ($desc === '' && $amount === '') {
                continue;
            }
            $account = isset($accounts[$i]) ? (string) $accounts[$i] : '';
            if ($desc === '' || !is_numeric($amount) || (float) $amount <= 0 || !isset($validAccounts[$account])) {
                $this->failWith('Each line needs a description, a positive amount and an income account.', '/invoices/create');
            }
            $items[] = array('description' => mb_substr($desc, 0, 255), 'amount' => $amount, 'account_code' => $account);
        }
        if (!$items) {
            $this->failWith('Add at least one line item.', '/invoices/create');
        }

        $invoice = new Invoice();
        try {
            $id = $invoice->createWithItems(array(
                'lease_id' => $l['id'], 'property_id' => $l['property_id'], 'unit_id' => $l['unit_id'], 'tenant_renter_id' => $l['tenant_renter_id'],
                'issue_date' => $data['issue_date'], 'due_date' => $data['due_date'], 'currency' => $l['rent_currency'], 'notes' => $data['notes'],
            ), $items, Request::post('issue_now') ? true : false);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/invoices/create');
        }
        if (Request::post('issue_now')) {
            NotificationHelper::invoiceIssued(Auth::tenantId(), $id);
        }
        $this->success('Invoice created.', '/invoices/' . $id);
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $row = $this->loadInvoice($id);
        $invoice = new Invoice();
        $this->render('invoices/show', array(
            'title' => 'Invoice ' . $row['invoice_number'],
            'invoice' => $row,
            'items' => $invoice->items($id),
            'payments' => $invoice->payments($id),
            'balance' => MoneyHelper::subtract($row['total_amount'], $row['amount_paid']),
            'canFinance' => Auth::hasRole(explode(',', self::FINANCE)),
            'methods' => PaymentHelper::methodOptions(),
            'today' => DateTimeHelper::today(),
        ));
    }

    public function issue($id)
    {
        $this->requireRole(explode(',', self::FINANCE));
        $this->loadInvoice($id);
        $this->guardPost();
        $invoice = new Invoice();
        try {
            $invoice->issue($id);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/invoices/' . $id);
        }
        $this->success('Invoice issued and the tenant was notified.', '/invoices/' . $id);
    }

    public function cancel($id)
    {
        $this->requireRole(explode(',', self::FINANCE));
        $this->loadInvoice($id);
        $this->guardPost();
        $invoice = new Invoice();
        try {
            $invoice->cancel($id);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/invoices/' . $id);
        }
        $this->success('Invoice canceled.', '/invoices/' . $id);
    }

    public function recordPayment($id)
    {
        $this->requireRole(explode(',', self::FINANCE));
        $this->loadInvoice($id);
        $this->guardPost();
        $data = Request::only(array('amount', 'method', 'payment_date', 'reference_number', 'notes'));
        $this->validateOrRedirect($data, array(
            'amount' => 'required|numeric|gt:0', 'method' => 'required|in:' . PaymentHelper::METHODS,
            'payment_date' => 'required|date', 'reference_number' => 'max:100', 'notes' => 'max:2000',
        ), '/invoices/' . $id);
        try {
            $paymentId = PaymentHelper::recordPayment(Auth::tenantId(), $id, $data['amount'], $data['method'],
                isset($data['reference_number']) ? $data['reference_number'] : null, $data['payment_date'], isset($data['notes']) ? $data['notes'] : null);
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/invoices/' . $id);
        }
        $this->success('Payment recorded.', '/payments/' . $paymentId);
    }

    public function generate()
    {
        $this->requireRole(explode(',', self::FINANCE));
        $this->guardPost();
        $invoice = new Invoice();
        $today = DateTimeHelper::today();
        $created = $invoice->generateDue($today, (int) config('invoice_lead_days', 5));
        $fees = $invoice->applyLateFees($today);
        $this->logActivity('invoice', null, 'created', "Manual billing run: $created rent invoice(s), $fees late fee(s)");
        $this->success("Billing run complete: $created rent invoice(s) and $fees late fee(s) issued.", '/invoices');
    }
}
