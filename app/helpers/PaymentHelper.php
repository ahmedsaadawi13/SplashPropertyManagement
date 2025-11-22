<?php
// FILE: /app/helpers/PaymentHelper.php

class PaymentHelper {
    protected static $logPath;

    public static function init() {
        self::$logPath = dirname(__DIR__, 2) . '/storage/logs';

        if (!file_exists(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }
    }

    public static function processOnlinePayment($leaseId, $amount, $currency, $invoiceId = null, $method = 'online') {
        self::init();

        $transactionReference = self::generateTransactionReference();

        $logEntry = [
            'type' => 'online_payment',
            'timestamp' => date('Y-m-d H:i:s'),
            'lease_id' => $leaseId,
            'invoice_id' => $invoiceId,
            'amount' => $amount,
            'currency' => $currency,
            'method' => $method,
            'transaction_reference' => $transactionReference,
            'status' => 'success',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ];

        $logFile = self::$logPath . '/payments_log.txt';
        $logLine = json_encode($logEntry) . PHP_EOL;
        file_put_contents($logFile, $logLine, FILE_APPEND);

        return [
            'success' => true,
            'transaction_reference' => $transactionReference,
            'message' => 'Payment processed successfully'
        ];
    }

    public static function processRefund($paymentId, $amount, $currency) {
        self::init();

        $refundReference = 'REF-' . self::generateTransactionReference();

        $logEntry = [
            'type' => 'refund',
            'timestamp' => date('Y-m-d H:i:s'),
            'payment_id' => $paymentId,
            'amount' => $amount,
            'currency' => $currency,
            'refund_reference' => $refundReference,
            'status' => 'success',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ];

        $logFile = self::$logPath . '/payments_log.txt';
        $logLine = json_encode($logEntry) . PHP_EOL;
        file_put_contents($logFile, $logLine, FILE_APPEND);

        return [
            'success' => true,
            'refund_reference' => $refundReference,
            'message' => 'Refund processed successfully'
        ];
    }

    protected static function generateTransactionReference() {
        return 'TXN-' . strtoupper(uniqid()) . '-' . time();
    }

    public static function calculateLateFee($amount, $feeType, $feeValue) {
        if ($feeType === 'none') {
            return 0;
        }

        if ($feeType === 'fixed') {
            return $feeValue;
        }

        if ($feeType === 'percentage') {
            return MoneyHelper::calculatePercentage($amount, $feeValue);
        }

        return 0;
    }

    public static function getPaymentMethods() {
        return [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'check' => 'Check',
            'online' => 'Online Payment',
            'card' => 'Credit/Debit Card'
        ];
    }

    public static function verifyPayment($transactionReference) {
        self::init();

        $logFile = self::$logPath . '/payments_log.txt';

        if (!file_exists($logFile)) {
            return false;
        }

        $lines = file($logFile);

        foreach ($lines as $line) {
            $entry = json_decode($line, true);
            if (isset($entry['transaction_reference']) && $entry['transaction_reference'] === $transactionReference) {
                return $entry;
            }
        }

        return false;
    }

    public static function recordPayment($leaseId, $tenantId, $propertyId, $unitId, $amount, $currency, $method, $reference, $invoiceId = null) {
        try {
            $db = Database::getInstance()->getConnection();

            $tenantIdFromSession = Session::get('tenant_id');

            $stmt = $db->prepare("
                INSERT INTO payments_lease
                (tenant_id, lease_id, property_id, unit_id, tenant_id, invoice_id, payment_date, amount, currency, method, reference_number, created_at, updated_at)
                VALUES
                (:tenant_id, :lease_id, :property_id, :unit_id, :tenant_entity_id, :invoice_id, NOW(), :amount, :currency, :method, :reference, NOW(), NOW())
            ");

            $stmt->execute([
                ':tenant_id' => $tenantIdFromSession,
                ':lease_id' => $leaseId,
                ':property_id' => $propertyId,
                ':unit_id' => $unitId,
                ':tenant_entity_id' => $tenantId,
                ':invoice_id' => $invoiceId,
                ':amount' => $amount,
                ':currency' => $currency,
                ':method' => $method,
                ':reference' => $reference
            ]);

            $paymentId = $db->lastInsertId();

            if ($invoiceId) {
                self::applyPaymentToInvoice($paymentId, $invoiceId, $amount);
            }

            NotificationHelper::notifyPaymentReceived($paymentId);

            return $paymentId;
        } catch (Exception $e) {
            error_log("Failed to record payment: " . $e->getMessage());
            return false;
        }
    }

    protected static function applyPaymentToInvoice($paymentId, $invoiceId, $amount) {
        try {
            $db = Database::getInstance()->getConnection();

            $stmt = $db->prepare("
                INSERT INTO payment_applications (tenant_id, payment_id, invoice_id, amount_applied, created_at)
                VALUES (:tenant_id, :payment_id, :invoice_id, :amount, NOW())
            ");

            $stmt->execute([
                ':tenant_id' => Session::get('tenant_id'),
                ':payment_id' => $paymentId,
                ':invoice_id' => $invoiceId,
                ':amount' => $amount
            ]);

            self::updateInvoiceStatus($invoiceId);

            return true;
        } catch (Exception $e) {
            error_log("Failed to apply payment to invoice: " . $e->getMessage());
            return false;
        }
    }

    protected static function updateInvoiceStatus($invoiceId) {
        try {
            $db = Database::getInstance()->getConnection();

            $stmt = $db->prepare("
                SELECT i.total_amount, COALESCE(SUM(pa.amount_applied), 0) as paid_amount
                FROM invoices i
                LEFT JOIN payment_applications pa ON i.id = pa.invoice_id
                WHERE i.id = :invoice_id
                GROUP BY i.id
            ");

            $stmt->execute([':invoice_id' => $invoiceId]);
            $result = $stmt->fetch();

            if ($result) {
                $totalAmount = $result['total_amount'];
                $paidAmount = $result['paid_amount'];

                $status = 'issued';
                if (bccomp($paidAmount, 0, 2) > 0 && bccomp($paidAmount, $totalAmount, 2) < 0) {
                    $status = 'partially_paid';
                } elseif (bccomp($paidAmount, $totalAmount, 2) >= 0) {
                    $status = 'paid';
                }

                $updateStmt = $db->prepare("UPDATE invoices SET status = :status WHERE id = :invoice_id");
                $updateStmt->execute([
                    ':status' => $status,
                    ':invoice_id' => $invoiceId
                ]);
            }

            return true;
        } catch (Exception $e) {
            error_log("Failed to update invoice status: " . $e->getMessage());
            return false;
        }
    }
}
