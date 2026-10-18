<?php
// FILE: /app/models/SaasInvoice.php
// Subscription billing between SplashProperty and its customers (tables saas_invoices / saas_payments).

class SaasInvoice extends Model
{
    protected $table = 'saas_invoices';
    protected $fillable = array('subscription_id', 'amount', 'currency', 'due_date', 'status', 'description');

    public function payments()
    {
        return $this->query('SELECT * FROM saas_payments WHERE tenant_id = :t ORDER BY paid_at DESC', array(':t' => $this->tenantId()))->fetchAll();
    }

    // Simulated card payment. Paying every open invoice reactivates a past_due subscription.
    public function pay($id, $cardNumber)
    {
        $tenantId = $this->tenantId();
        $db = Database::getInstance();
        $db->transaction(function () use ($id, $cardNumber, $tenantId) {
            $inv = $this->query('SELECT * FROM saas_invoices WHERE id = :id AND tenant_id = :t FOR UPDATE', array(':id' => $id, ':t' => $tenantId))->fetch();
            if (!$inv || $inv['status'] === 'paid') {
                throw new DomainException('This invoice is not payable.');
            }
            $charge = PaymentHelper::processOnlinePayment($tenantId, $id, $inv['amount'], $inv['currency'], $cardNumber);
            if (!$charge['success']) {
                throw new DomainException($charge['message']);
            }
            $this->query('INSERT INTO saas_payments (tenant_id, invoice_id, amount, currency, method, transaction_reference, paid_at, created_at)
                          VALUES (:t, :i, :a, :c, \'online\', :ref, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
                array(':t' => $tenantId, ':i' => $id, ':a' => $inv['amount'], ':c' => $inv['currency'], ':ref' => $charge['transaction_reference']));
            $this->update($id, array('status' => 'paid'));

            $open = (int) $this->query("SELECT COUNT(*) FROM saas_invoices WHERE tenant_id = :t AND status <> 'paid'", array(':t' => $tenantId))->fetchColumn();
            if ($open === 0) {
                $this->query("UPDATE tenant_subscriptions SET status = 'active', updated_at = UTC_TIMESTAMP()
                              WHERE tenant_id = :t AND status = 'past_due'", array(':t' => $tenantId));
                Tenant::clearCache();
            }
        });
        ActivityLog::record($tenantId, Auth::id(), 'tenant', $tenantId, 'updated', 'Subscription invoice #' . (int) $id . ' paid');
    }
}
