<?php
// FILE: /cron/generate_invoices.php
// Nightly: issue rent invoices due within INVOICE_LEAD_DAYS and apply late fees.

require __DIR__ . '/cron_bootstrap.php';

forEachTenant('generate_invoices', function ($tenantId, $today) {
    $tenant = new Tenant();
    if ($tenant->isReadOnly($tenantId)) {
        return 'skipped (subscription inactive)';
    }
    $invoice = new Invoice();
    $created = $invoice->generateDue($today, (int) config('invoice_lead_days', 5));
    $fees = $invoice->applyLateFees($today);
    return "$created rent invoice(s), $fees late fee(s)";
});
