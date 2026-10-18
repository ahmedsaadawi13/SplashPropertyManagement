<?php
// FILE: /app/helpers/PaymentHelper.php
// Rent payment processing. The online gateway is simulated: processOnlinePayment()
// only logs to /storage/logs/payments_log.txt. Replace it with a real gateway call
// (Stripe PaymentIntents, Adyen, PayPal...) and keep recordPayment() as is.

class PaymentHelper
{
    const METHODS = 'cash,bank_transfer,check,online';

    // Simulated gateway charge. Card numbers ending in 0002 are declined so the
    // failure path can be exercised. Only the last 4 digits are ever logged.
    public static function processOnlinePayment($tenantId, $invoiceId, $amount, $currency, $cardNumber)
    {
        $digits = preg_replace('/\D/', '', (string) $cardNumber);
        $last4 = substr($digits, -4);
        $approved = strlen($digits) >= 12 && strlen($digits) <= 19 && $last4 !== '0002' && MoneyHelper::toCents($amount) > 0;
        $reference = 'TXN-' . strtoupper(bin2hex(random_bytes(6)));

        file_put_contents(STORAGE_PATH . '/logs/payments_log.txt', json_encode(array(
            'timestamp' => gmdate('c'),
            'tenant_id' => (int) $tenantId,
            'invoice_id' => (int) $invoiceId,
            'amount' => MoneyHelper::fromCents(MoneyHelper::toCents($amount)),
            'currency' => $currency,
            'card_last4' => $last4,
            'transaction_reference' => $reference,
            'status' => $approved ? 'approved' : 'declined',
        )) . PHP_EOL, FILE_APPEND | LOCK_EX);

        return array(
            'success' => $approved,
            'transaction_reference' => $approved ? $reference : null,
            'message' => $approved ? 'Payment approved' : 'The card was declined.',
        );
    }

    // Charges the card and records the payment atomically against one invoice.
    public static function payInvoiceOnline($tenantId, $invoiceId, $amount, $cardNumber)
    {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $invoice = self::lockPayableInvoice($tenantId, $invoiceId, $amount);
            $charge = self::processOnlinePayment($tenantId, $invoiceId, $amount, $invoice['currency'], $cardNumber);
            if (!$charge['success']) {
                throw new DomainException($charge['message']);
            }
            $paymentId = self::insertPayment($tenantId, $invoice, $amount, 'online', $charge['transaction_reference'], gmdate('Y-m-d'), 'Online payment via tenant portal');
            $db->commit();
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
        NotificationHelper::paymentReceived($tenantId, $paymentId);
        return $paymentId;
    }

    // Records an offline payment (cash, check, transfer) entered by staff.
    public static function recordPayment($tenantId, $invoiceId, $amount, $method, $reference, $paymentDate, $notes = null)
    {
        if (!in_array($method, explode(',', self::METHODS), true)) {
            throw new DomainException('Invalid payment method.');
        }
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $invoice = self::lockPayableInvoice($tenantId, $invoiceId, $amount);
            $paymentId = self::insertPayment($tenantId, $invoice, $amount, $method, $reference, $paymentDate, $notes);
            $db->commit();
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
        NotificationHelper::paymentReceived($tenantId, $paymentId);
        return $paymentId;
    }

    // SELECT ... FOR UPDATE serialises concurrent payments on the same invoice,
    // so two payments can never push it past its total.
    protected static function lockPayableInvoice($tenantId, $invoiceId, $amount)
    {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = :id AND tenant_id = :t FOR UPDATE');
        $stmt->execute(array(':id' => $invoiceId, ':t' => $tenantId));
        $invoice = $stmt->fetch();
        if (!$invoice) {
            throw new DomainException('Invoice not found.');
        }
        if (!in_array($invoice['status'], array('issued', 'partially_paid'), true)) {
            throw new DomainException('This invoice is not open for payment.');
        }
        if (!$invoice['lease_id']) {
            throw new DomainException('Only lease invoices can be paid here.');
        }
        $cents = MoneyHelper::toCents($amount);
        $balance = MoneyHelper::toCents($invoice['total_amount']) - MoneyHelper::toCents($invoice['amount_paid']);
        if ($cents <= 0) {
            throw new DomainException('Payment amount must be greater than zero.');
        }
        if ($cents > $balance) {
            throw new DomainException('Payment exceeds the outstanding balance of ' . MoneyHelper::format(MoneyHelper::fromCents($balance), $invoice['currency']) . '.');
        }
        return $invoice;
    }

    protected static function insertPayment($tenantId, $invoice, $amount, $method, $reference, $paymentDate, $notes)
    {
        $pdo = Database::getInstance()->getConnection();
        $amount = MoneyHelper::fromCents(MoneyHelper::toCents($amount));
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare('INSERT INTO payments_lease (tenant_id, lease_id, property_id, unit_id, tenant_renter_id, invoice_id, payment_date, amount, currency, method, reference_number, notes, created_at, updated_at)
                               VALUES (:t, :lease, :prop, :unit, :renter, :inv, :date, :amount, :cur, :method, :ref, :notes, :now, :now2)');
        $stmt->execute(array(
            ':t' => $tenantId, ':lease' => $invoice['lease_id'], ':prop' => $invoice['property_id'], ':unit' => $invoice['unit_id'],
            ':renter' => $invoice['tenant_renter_id'], ':inv' => $invoice['id'], ':date' => $paymentDate, ':amount' => $amount,
            ':cur' => $invoice['currency'], ':method' => $method, ':ref' => $reference, ':notes' => $notes, ':now' => $now, ':now2' => $now,
        ));
        $paymentId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO payment_applications (tenant_id, payment_id, invoice_id, amount_applied, created_at) VALUES (:t, :p, :i, :a, :now)')
            ->execute(array(':t' => $tenantId, ':p' => $paymentId, ':i' => $invoice['id'], ':a' => $amount, ':now' => $now));

        $newPaid = MoneyHelper::add($invoice['amount_paid'], $amount);
        $status = MoneyHelper::compare($newPaid, $invoice['total_amount']) >= 0 ? 'paid' : 'partially_paid';
        $pdo->prepare('UPDATE invoices SET amount_paid = :paid, status = :s, updated_at = :now WHERE id = :id AND tenant_id = :t')
            ->execute(array(':paid' => $newPaid, ':s' => $status, ':now' => $now, ':id' => $invoice['id'], ':t' => $tenantId));

        if ($invoice['rent_schedule_id']) {
            // A schedule row stays "overdue" while any balance remains past its due date.
            $scheduleStatus = $status === 'partially_paid' && $invoice['due_date'] < gmdate('Y-m-d') ? 'overdue' : $status;
            $pdo->prepare('UPDATE rent_schedules SET status = :s, updated_at = :now WHERE id = :id AND tenant_id = :t')
                ->execute(array(':s' => $scheduleStatus, ':now' => $now, ':id' => $invoice['rent_schedule_id'], ':t' => $tenantId));
        }

        GlTransaction::post($tenantId, $paymentDate, 'Payment ' . $reference . ' for ' . $invoice['invoice_number'], '1000', '1100', $amount, array(
            'property_id' => $invoice['property_id'], 'unit_id' => $invoice['unit_id'], 'lease_id' => $invoice['lease_id'],
        ), 'payment', $paymentId);

        ActivityLog::record($tenantId, Auth::id(), 'payment', $paymentId, 'created',
            'Payment of ' . MoneyHelper::format($amount, $invoice['currency']) . ' (' . $method . ') applied to ' . $invoice['invoice_number']);

        return $paymentId;
    }

    public static function methodOptions()
    {
        return array('cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'check' => 'Check', 'online' => 'Online');
    }
}
