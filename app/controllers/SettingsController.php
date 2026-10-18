<?php
// FILE: /app/controllers/SettingsController.php

class SettingsController extends Controller
{
    public function index()
    {
        $this->requireRole('tenant_admin');
        $tenant = new Tenant();
        $this->render('settings/index', array('title' => 'Company settings', 'tenant' => $tenant->find(Auth::tenantId())));
    }

    public function update()
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $data = Request::only(array('company_name', 'contact_name', 'email', 'phone', 'address', 'timezone', 'default_currency'));
        $this->validateOrRedirect($data, array(
            'company_name' => 'required|max:200', 'contact_name' => 'max:100', 'email' => 'email|max:190', 'phone' => 'phone',
            'address' => 'max:1000', 'timezone' => 'required|timezone', 'default_currency' => 'required|currency',
        ), '/settings');
        $tenant = new Tenant();
        $tenant->update(Auth::tenantId(), $data);
        Session::set('timezone', $data['timezone']);
        Session::set('currency', $data['default_currency']);
        Session::set('company_name', $data['company_name']);
        $this->logActivity('tenant', Auth::tenantId(), 'updated', 'Company settings updated');
        $this->success('Settings saved.', '/settings');
    }

    public function apiKeys()
    {
        $this->requireRole('tenant_admin');
        $keys = new TenantApiKey();
        $tenant = new Tenant();
        $this->render('settings/api_keys', array(
            'title' => 'API keys',
            'keys' => $keys->all(array(), 'id DESC'),
            'newKey' => Session::flash('new_api_key'),
            'apiEnabled' => $tenant->hasFeature(Auth::tenantId(), 'api_access'),
            'usage' => $tenant->usage(Auth::tenantId()),
        ));
    }

    public function createApiKey()
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $label = Request::post('label');
        $this->validateOrRedirect(array('label' => $label), array('label' => 'required|max:100'), '/settings/api-keys');
        $tenant = new Tenant();
        if (!$tenant->hasFeature(Auth::tenantId(), 'api_access')) {
            $this->failWith('API access is not included in your plan.', '/settings/api-keys');
        }
        $keys = new TenantApiKey();
        list($id, $plain) = $keys->generate($label);
        Session::flash('new_api_key', $plain);
        $this->logActivity('tenant', Auth::tenantId(), 'created', 'API key created: ' . $label);
        $this->success('API key created. Copy it now; it will not be shown again.', '/settings/api-keys');
    }

    public function revokeApiKey($id)
    {
        $this->requireRole('tenant_admin');
        $this->guardPost();
        $keys = new TenantApiKey();
        $row = $this->findOrFail($keys, $id);
        $keys->update($id, array('is_active' => 0));
        $this->logActivity('tenant', Auth::tenantId(), 'updated', 'API key revoked: ' . $row['label']);
        $this->success('API key revoked.', '/settings/api-keys');
    }

    public function billing()
    {
        $this->requireRole(array('tenant_admin', 'accountant'));
        $tenant = new Tenant();
        $saas = new SaasInvoice();
        $plan = new Plan();
        $this->render('settings/billing', array(
            'title' => 'Subscription & billing',
            'subscription' => $tenant->subscription(Auth::tenantId()),
            'readOnly' => $tenant->isReadOnly(Auth::tenantId()),
            'usage' => $tenant->usage(Auth::tenantId()),
            'invoices' => $saas->all(array(), 'due_date DESC'),
            'payments' => $saas->payments(),
            'plans' => $plan->active(),
        ));
    }

    public function payInvoice($id)
    {
        $this->requireRole(array('tenant_admin', 'accountant'));
        $this->guardPost(true);
        $saas = new SaasInvoice();
        $this->findOrFail($saas, $id);
        try {
            $saas->pay($id, Request::post('card_number'));
        } catch (DomainException $e) {
            $this->failWith($e->getMessage(), '/settings/billing');
        }
        $this->success('Payment received. Thank you!', '/settings/billing');
    }

    public function activity()
    {
        $this->requireRole('tenant_admin');
        $log = new ActivityLog();
        $type = Request::get('entity_type');
        if ($type !== null && !preg_match('/^[a-z_]+$/', $type)) {
            $type = null;
        }
        $this->render('settings/activity', array('title' => 'Activity log', 'entries' => $log->recent(200, $type), 'entityType' => $type));
    }
}
