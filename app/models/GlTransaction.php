<?php
// FILE: /app/models/GlTransaction.php
// Simplified double-entry ledger: every posting writes one debit and one credit row.

class GlTransaction extends Model
{
    protected $table = 'gl_transactions';
    protected $fillable = array('date', 'description', 'account_code', 'debit_amount', 'credit_amount', 'property_id', 'unit_id', 'lease_id', 'source_type', 'source_id');

    public static function post($tenantId, $date, $description, $debitAccount, $creditAccount, $amount, $context, $sourceType, $sourceId)
    {
        if (MoneyHelper::toCents($amount) === 0) {
            return;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('INSERT INTO gl_transactions (tenant_id, date, description, account_code, debit_amount, credit_amount,
                                  property_id, unit_id, lease_id, source_type, source_id, created_at, updated_at)
                              VALUES (:t, :d, :desc, :acct, :dr, :cr, :p, :u, :l, :st, :sid, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
        $base = array(
            ':t' => $tenantId, ':d' => $date, ':desc' => mb_substr($description, 0, 255),
            ':p' => isset($context['property_id']) ? $context['property_id'] : null,
            ':u' => isset($context['unit_id']) ? $context['unit_id'] : null,
            ':l' => isset($context['lease_id']) ? $context['lease_id'] : null,
            ':st' => $sourceType, ':sid' => $sourceId,
        );
        $stmt->execute($base + array(':acct' => $debitAccount, ':dr' => $amount, ':cr' => 0));
        $stmt->execute($base + array(':acct' => $creditAccount, ':dr' => 0, ':cr' => $amount));
    }

    public static function isPosted($tenantId, $sourceType, $sourceId)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT 1 FROM gl_transactions WHERE tenant_id = :t AND source_type = :st AND source_id = :sid LIMIT 1');
        $stmt->execute(array(':t' => $tenantId, ':st' => $sourceType, ':sid' => $sourceId));
        return (bool) $stmt->fetchColumn();
    }

    // Writes the mirror image of every row posted for a source document (used when voiding).
    public static function reverse($tenantId, $sourceType, $sourceId, $date, $description)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('INSERT INTO gl_transactions (tenant_id, date, description, account_code, debit_amount, credit_amount,
                                  property_id, unit_id, lease_id, source_type, source_id, created_at, updated_at)
                              SELECT tenant_id, :d, :desc, account_code, credit_amount, debit_amount, property_id, unit_id, lease_id,
                                     CONCAT(source_type, \'_void\'), source_id, UTC_TIMESTAMP(), UTC_TIMESTAMP()
                              FROM gl_transactions WHERE tenant_id = :t AND source_type = :st AND source_id = :sid');
        $stmt->execute(array(':d' => $date, ':desc' => $description, ':t' => $tenantId, ':st' => $sourceType, ':sid' => $sourceId));
    }

    public function forLease($leaseId)
    {
        return $this->all(array('lease_id' => $leaseId), 'date DESC, id DESC', 200);
    }
}
