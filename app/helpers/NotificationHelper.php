<?php
// FILE: /app/helpers/NotificationHelper.php

class NotificationHelper {
    protected static $logPath;

    public static function init() {
        self::$logPath = dirname(__DIR__, 2) . '/storage/logs';

        if (!file_exists(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }
    }

    public static function sendEmail($to, $subject, $body, $from = null) {
        self::init();

        if (!$from) {
            $from = $_ENV['MAIL_FROM'] ?? 'noreply@splashproperty.com';
        }

        $logEntry = [
            'type' => 'email',
            'timestamp' => date('Y-m-d H:i:s'),
            'to' => $to,
            'from' => $from,
            'subject' => $subject,
            'body' => $body
        ];

        $logFile = self::$logPath . '/email_log.txt';
        $logLine = json_encode($logEntry) . PHP_EOL;
        file_put_contents($logFile, $logLine, FILE_APPEND);

        return true;
    }

    public static function sendSms($to, $message) {
        self::init();

        $logEntry = [
            'type' => 'sms',
            'timestamp' => date('Y-m-d H:i:s'),
            'to' => $to,
            'message' => $message
        ];

        $logFile = self::$logPath . '/sms_log.txt';
        $logLine = json_encode($logEntry) . PHP_EOL;
        file_put_contents($logFile, $logLine, FILE_APPEND);

        return true;
    }

    public static function createNotification($userId, $tenantId, $type, $title, $message) {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("
                INSERT INTO notifications (tenant_id, user_id, type, title, message, is_read, created_at)
                VALUES (:tenant_id, :user_id, :type, :title, :message, 0, NOW())
            ");

            $stmt->execute([
                ':tenant_id' => $tenantId,
                ':user_id' => $userId,
                ':type' => $type,
                ':title' => $title,
                ':message' => $message
            ]);

            return true;
        } catch (Exception $e) {
            error_log("Failed to create notification: " . $e->getMessage());
            return false;
        }
    }

    public static function notifyLeaseStarting($leaseId, $daysUntil = 7) {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT l.*, t.email as tenant_email, t.primary_contact_name,
                   u.email as portal_user_email, p.name as property_name, un.unit_number
            FROM leases l
            JOIN tenants t ON l.tenant_id = t.id
            LEFT JOIN users u ON t.tenant_portal_user_id = u.id
            JOIN properties p ON l.property_id = p.id
            JOIN units un ON l.unit_id = un.id
            WHERE l.id = :lease_id
        ");

        $stmt->execute([':lease_id' => $leaseId]);
        $lease = $stmt->fetch();

        if ($lease) {
            $subject = "Your lease is starting soon";
            $body = "Dear {$lease['primary_contact_name']},\n\n";
            $body .= "Your lease for {$lease['property_name']} - Unit {$lease['unit_number']} ";
            $body .= "will start on " . DateTimeHelper::formatDateForDisplay($lease['start_date']) . ".\n\n";
            $body .= "Please contact us if you have any questions.\n\n";
            $body .= "Best regards,\nSplashProperty Management";

            $email = $lease['portal_user_email'] ?? $lease['tenant_email'];
            return self::sendEmail($email, $subject, $body);
        }

        return false;
    }

    public static function notifyLeaseEnding($leaseId, $daysUntil = 30) {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT l.*, t.email as tenant_email, t.primary_contact_name,
                   u.email as portal_user_email, p.name as property_name, un.unit_number
            FROM leases l
            JOIN tenants t ON l.tenant_id = t.id
            LEFT JOIN users u ON t.tenant_portal_user_id = u.id
            JOIN properties p ON l.property_id = p.id
            JOIN units un ON l.unit_id = un.id
            WHERE l.id = :lease_id
        ");

        $stmt->execute([':lease_id' => $leaseId]);
        $lease = $stmt->fetch();

        if ($lease) {
            $subject = "Your lease is expiring soon";
            $body = "Dear {$lease['primary_contact_name']},\n\n";
            $body .= "Your lease for {$lease['property_name']} - Unit {$lease['unit_number']} ";
            $body .= "will expire on " . DateTimeHelper::formatDateForDisplay($lease['end_date']) . ".\n\n";
            $body .= "Please contact us to discuss renewal options.\n\n";
            $body .= "Best regards,\nSplashProperty Management";

            $email = $lease['portal_user_email'] ?? $lease['tenant_email'];
            return self::sendEmail($email, $subject, $body);
        }

        return false;
    }

    public static function notifyRentDue($invoiceId) {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT i.*, t.email as tenant_email, t.primary_contact_name,
                   u.email as portal_user_email, p.name as property_name, un.unit_number
            FROM invoices i
            JOIN tenants t ON i.tenant_id = t.id
            LEFT JOIN users u ON t.tenant_portal_user_id = u.id
            JOIN properties p ON i.property_id = p.id
            JOIN units un ON i.unit_id = un.id
            WHERE i.id = :invoice_id
        ");

        $stmt->execute([':invoice_id' => $invoiceId]);
        $invoice = $stmt->fetch();

        if ($invoice) {
            $subject = "Rent Invoice #{$invoice['invoice_number']}";
            $body = "Dear {$invoice['primary_contact_name']},\n\n";
            $body .= "Your rent payment of " . MoneyHelper::format($invoice['total_amount'], $invoice['currency']) . " ";
            $body .= "is due on " . DateTimeHelper::formatDateForDisplay($invoice['due_date']) . ".\n\n";
            $body .= "Property: {$invoice['property_name']} - Unit {$invoice['unit_number']}\n";
            $body .= "Invoice Number: {$invoice['invoice_number']}\n\n";
            $body .= "Please log in to your tenant portal to make a payment.\n\n";
            $body .= "Best regards,\nSplashProperty Management";

            $email = $invoice['portal_user_email'] ?? $invoice['tenant_email'];
            return self::sendEmail($email, $subject, $body);
        }

        return false;
    }

    public static function notifyPaymentReceived($paymentId) {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT p.*, t.email as tenant_email, t.primary_contact_name,
                   u.email as portal_user_email
            FROM payments_lease p
            JOIN tenants t ON p.tenant_id = t.id
            LEFT JOIN users u ON t.tenant_portal_user_id = u.id
            WHERE p.id = :payment_id
        ");

        $stmt->execute([':payment_id' => $paymentId]);
        $payment = $stmt->fetch();

        if ($payment) {
            $subject = "Payment Received - Confirmation";
            $body = "Dear {$payment['primary_contact_name']},\n\n";
            $body .= "We have received your payment of " . MoneyHelper::format($payment['amount'], $payment['currency']) . ".\n\n";
            $body .= "Payment Date: " . DateTimeHelper::formatDateForDisplay($payment['payment_date']) . "\n";
            $body .= "Reference Number: {$payment['reference_number']}\n\n";
            $body .= "Thank you for your payment.\n\n";
            $body .= "Best regards,\nSplashProperty Management";

            $email = $payment['portal_user_email'] ?? $payment['tenant_email'];
            return self::sendEmail($email, $subject, $body);
        }

        return false;
    }

    public static function notifyMaintenanceRequest($requestId) {
        return true;
    }

    public static function notifyMaintenanceUpdate($requestId, $updateMessage) {
        return true;
    }
}
