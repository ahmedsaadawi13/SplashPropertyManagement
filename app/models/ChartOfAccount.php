<?php
// FILE: /app/models/ChartOfAccount.php

class ChartOfAccount extends Model
{
    protected $table = 'chart_of_accounts';
    protected $fillable = array('code', 'name', 'type', 'is_active');

    const CASH = '1000';
    const RECEIVABLE = '1100';
    const DEPOSITS_HELD = '2000';
    const PAYABLE = '2100';
    const RENT_INCOME = '4000';
    const LATE_FEE_INCOME = '4100';
    const OTHER_INCOME = '4200';
    const MAINTENANCE_EXPENSE = '5000';

    public static function seedDefaults($tenantId)
    {
        $defaults = array(
            array('1000', 'Cash', 'asset'), array('1100', 'Accounts Receivable', 'asset'),
            array('2000', 'Security Deposits Held', 'liability'), array('2100', 'Accounts Payable', 'liability'),
            array('3000', 'Owner Equity', 'equity'), array('4000', 'Rental Income', 'income'),
            array('4100', 'Late Fee Income', 'income'), array('4200', 'Other Income', 'income'),
            array('5000', 'Repairs & Maintenance', 'expense'), array('5100', 'Management Fees', 'expense'),
        );
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('INSERT IGNORE INTO chart_of_accounts (tenant_id, code, name, type, is_active, created_at, updated_at)
                              VALUES (:t, :c, :n, :ty, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
        foreach ($defaults as $d) {
            $stmt->execute(array(':t' => $tenantId, ':c' => $d[0], ':n' => $d[1], ':ty' => $d[2]));
        }
    }

    public function incomeOptions()
    {
        $out = array();
        foreach ($this->all(array('type' => 'income', 'is_active' => 1), 'code ASC') as $a) {
            $out[$a['code']] = $a['code'] . ' - ' . $a['name'];
        }
        return $out;
    }
}
