<?php
// FILE: /app/helpers/NotificationHelper.php
// Email and SMS are simulated by appending JSON lines to /storage/logs. Swap
// sendEmail()/sendSms() for a real provider (SMTP, SES, Twilio...) in production.
// In-app notifications are stored in the notifications table.

class NotificationHelper
{
    public static function sendEmail($to, $subject, $body)
    {
        if (!$to || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        return self::log('email_log.txt', array(
            'to' => $to,
            'from' => env('MAIL_FROM', 'noreply@splashproperty.example'),
            'subject' => str_replace(array("\r", "\n"), ' ', $subject),
            'body' => $body,
        ));
    }

    public static function sendSms($to, $text)
    {
        if (!$to) {
            return false;
        }
        return self::log('sms_log.txt', array('to' => preg_replace('/[^0-9+]/', '', $to), 'message' => mb_substr($text, 0, 480)));
    }

    public static function notify($tenantId, $userId, $type, $title, $message)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('INSERT INTO notifications (tenant_id, user_id, type, title, message, is_read, created_at)
                              VALUES (:t, :u, :type, :title, :msg, 0, UTC_TIMESTAMP())');
        $stmt->execute(array(':t' => $tenantId, ':u' => $userId, ':type' => $type, ':title' => mb_substr($title, 0, 255), ':msg' => $message));
    }

    public static function notifyRoles($tenantId, $roles, $type, $title, $message)
    {
        $db = Database::getInstance()->getConnection();
        $in = implode(',', array_fill(0, count($roles), '?'));
        $stmt = $db->prepare("SELECT id, email FROM users WHERE tenant_id = ? AND is_active = 1 AND role IN ($in)");
        $stmt->execute(array_merge(array($tenantId), $roles));
        foreach ($stmt->fetchAll() as $user) {
            self::notify($tenantId, $user['id'], $type, $title, $message);
            self::sendEmail($user['email'], $title, $message);
        }
    }

    // ---- Domain events -------------------------------------------------------

    public static function invoiceIssued($tenantId, $invoiceId)
    {
        $inv = self::invoiceContext($tenantId, $invoiceId);
        if (!$inv) {
            return;
        }
        $title = 'Rent invoice ' . $inv['invoice_number'] . ' issued';
        $msg = 'Invoice ' . $inv['invoice_number'] . ' for ' . MoneyHelper::format($inv['total_amount'], $inv['currency'])
            . ' (' . $inv['property_name'] . ' ' . $inv['unit_number'] . ') is due on ' . DateTimeHelper::formatDate($inv['due_date']) . '.';
        self::toRenter($tenantId, $inv, 'invoice_issued', $title, $msg);
    }

    public static function rentOverdue($tenantId, $invoiceId)
    {
        $inv = self::invoiceContext($tenantId, $invoiceId);
        if (!$inv) {
            return;
        }
        $balance = MoneyHelper::subtract($inv['total_amount'], $inv['amount_paid']);
        $title = 'Late notice: invoice ' . $inv['invoice_number'] . ' is overdue';
        $msg = 'Your balance of ' . MoneyHelper::format($balance, $inv['currency']) . ' was due on '
            . DateTimeHelper::formatDate($inv['due_date']) . '. Please pay as soon as possible to avoid late fees.';
        self::toRenter($tenantId, $inv, 'rent_overdue', $title, $msg);
        self::sendSms($inv['renter_phone'], $title);
    }

    public static function paymentReceived($tenantId, $paymentId)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT p.*, r.primary_contact_name, r.email AS renter_email, r.tenant_portal_user_id
                              FROM payments_lease p JOIN tenant_renters r ON r.id = p.tenant_renter_id
                              WHERE p.id = :id AND p.tenant_id = :t');
        $stmt->execute(array(':id' => $paymentId, ':t' => $tenantId));
        $p = $stmt->fetch();
        if (!$p) {
            return;
        }
        $title = 'Payment received';
        $msg = 'We received your payment of ' . MoneyHelper::format($p['amount'], $p['currency'])
            . ' on ' . DateTimeHelper::formatDate($p['payment_date']) . ' (ref ' . $p['reference_number'] . '). Thank you.';
        self::toRenter($tenantId, $p, 'payment_received', $title, $msg);
        self::notifyRoles($tenantId, array('accountant'), 'payment_received', 'Payment received from ' . $p['primary_contact_name'],
            MoneyHelper::format($p['amount'], $p['currency']) . ' via ' . $p['method'] . '.');
    }

    public static function leaseStartingSoon($tenantId, $leaseId)
    {
        $l = self::leaseContext($tenantId, $leaseId);
        if ($l) {
            self::toRenter($tenantId, $l, 'lease_starting', 'Your lease starts soon',
                'Your lease for ' . $l['property_name'] . ' ' . $l['unit_number'] . ' starts on ' . DateTimeHelper::formatDate($l['start_date']) . '.');
        }
    }

    public static function leaseEndingSoon($tenantId, $leaseId)
    {
        $l = self::leaseContext($tenantId, $leaseId);
        if (!$l) {
            return;
        }
        $msg = 'Lease ' . $l['lease_number'] . ' for ' . $l['property_name'] . ' ' . $l['unit_number'] . ' ends on ' . DateTimeHelper::formatDate($l['end_date']) . '.';
        self::toRenter($tenantId, $l, 'lease_ending', 'Your lease ends soon', $msg . ' Contact us to discuss renewal.');
        self::notifyRoles($tenantId, array('tenant_admin', 'property_manager'), 'lease_ending', 'Lease ending soon', $msg);
    }

    public static function maintenanceCreated($tenantId, $requestId)
    {
        $m = self::maintenanceContext($tenantId, $requestId);
        if ($m) {
            self::notifyRoles($tenantId, array('tenant_admin', 'property_manager'), 'maintenance_new',
                'New ' . $m['priority'] . ' maintenance request', $m['title'] . ' (' . $m['property_name'] . ($m['unit_number'] ? ' ' . $m['unit_number'] : '') . ')');
        }
    }

    public static function maintenanceStatusChanged($tenantId, $requestId)
    {
        $m = self::maintenanceContext($tenantId, $requestId);
        if ($m && $m['tenant_renter_id']) {
            self::toRenter($tenantId, $m, 'maintenance_updated', 'Maintenance request updated',
                'Your request "' . $m['title'] . '" is now ' . str_replace('_', ' ', $m['status']) . '.');
        }
    }

    public static function workOrderAssigned($tenantId, $userId, $workOrderId)
    {
        if ($userId) {
            self::notify($tenantId, $userId, 'work_order_assigned', 'Work order #' . (int) $workOrderId . ' assigned to you', 'Open the maintenance section for details.');
        }
    }

    public static function ownerStatementReady($tenantId, $statementId)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT s.*, o.email, o.name, o.portal_user_id FROM owner_statements s JOIN owners o ON o.id = s.owner_id
                              WHERE s.id = :id AND s.tenant_id = :t');
        $stmt->execute(array(':id' => $statementId, ':t' => $tenantId));
        $s = $stmt->fetch();
        if (!$s) {
            return;
        }
        $title = 'Owner statement ready';
        $msg = 'Your statement for ' . DateTimeHelper::formatDate($s['period_start_date']) . ' - ' . DateTimeHelper::formatDate($s['period_end_date'])
            . ' is ready. Net income: ' . MoneyHelper::format($s['net_income'], $s['currency']) . '.';
        if ($s['portal_user_id']) {
            self::notify($tenantId, $s['portal_user_id'], 'owner_statement', $title, $msg);
        }
        self::sendEmail($s['email'], $title, $msg);
    }

    // ---- Internals -----------------------------------------------------------

    protected static function toRenter($tenantId, $row, $type, $title, $msg)
    {
        if (!empty($row['tenant_portal_user_id'])) {
            self::notify($tenantId, $row['tenant_portal_user_id'], $type, $title, $msg);
        }
        $name = isset($row['primary_contact_name']) ? $row['primary_contact_name'] : 'tenant';
        self::sendEmail(isset($row['renter_email']) ? $row['renter_email'] : null, $title, "Dear $name,\n\n$msg\n\nSplashProperty");
    }

    protected static function invoiceContext($tenantId, $invoiceId)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT i.*, r.primary_contact_name, r.email AS renter_email, r.phone AS renter_phone, r.tenant_portal_user_id,
                                     p.name AS property_name, u.unit_number
                              FROM invoices i
                              JOIN tenant_renters r ON r.id = i.tenant_renter_id
                              JOIN properties p ON p.id = i.property_id
                              JOIN units u ON u.id = i.unit_id
                              WHERE i.id = :id AND i.tenant_id = :t');
        $stmt->execute(array(':id' => $invoiceId, ':t' => $tenantId));
        return $stmt->fetch();
    }

    protected static function leaseContext($tenantId, $leaseId)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT l.*, r.primary_contact_name, r.email AS renter_email, r.tenant_portal_user_id, p.name AS property_name, u.unit_number
                              FROM leases l
                              JOIN tenant_renters r ON r.id = l.tenant_renter_id
                              JOIN properties p ON p.id = l.property_id
                              JOIN units u ON u.id = l.unit_id
                              WHERE l.id = :id AND l.tenant_id = :t');
        $stmt->execute(array(':id' => $leaseId, ':t' => $tenantId));
        return $stmt->fetch();
    }

    protected static function maintenanceContext($tenantId, $requestId)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT m.*, p.name AS property_name, u.unit_number, r.primary_contact_name, r.email AS renter_email, r.tenant_portal_user_id
                              FROM maintenance_requests m
                              JOIN properties p ON p.id = m.property_id
                              LEFT JOIN units u ON u.id = m.unit_id
                              LEFT JOIN tenant_renters r ON r.id = m.tenant_renter_id
                              WHERE m.id = :id AND m.tenant_id = :t');
        $stmt->execute(array(':id' => $requestId, ':t' => $tenantId));
        return $stmt->fetch();
    }

    protected static function log($file, $entry)
    {
        $entry = array('timestamp' => gmdate('c')) + $entry;
        return file_put_contents(STORAGE_PATH . '/logs/' . $file, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
    }
}
