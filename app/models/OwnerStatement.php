<?php
// FILE: /app/models/OwnerStatement.php

class OwnerStatement extends Model
{
    protected $table = 'owner_statements';
    protected $fillable = array('owner_id', 'period_start_date', 'period_end_date', 'total_income', 'total_expenses', 'net_income', 'currency', 'statement_html_path');

    // Computes figures, renders a standalone HTML statement into /storage/statements and upserts the row.
    public function generate($ownerId, $from, $to)
    {
        $tenantId = $this->tenantId();
        $report = new Report();
        $figures = $report->ownerFigures($ownerId, $from, $to);
        if (!$figures) {
            throw new DomainException('Owner not found.');
        }
        $tenant = new Tenant();
        $company = $tenant->find($tenantId);
        $currency = $company['default_currency'];

        ob_start();
        View::partial('owner_statement', array('figures' => $figures, 'company' => $company, 'currency' => $currency));
        $html = ob_get_clean();

        $relative = $tenantId . '/owner-' . (int) $ownerId . '-' . $from . '-' . $to . '.html';
        $dir = STORAGE_PATH . '/statements/' . $tenantId;
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        file_put_contents(STORAGE_PATH . '/statements/' . $relative, $html, LOCK_EX);

        $existing = $this->first(array('owner_id' => $ownerId, 'period_start_date' => $from, 'period_end_date' => $to));
        $data = array(
            'owner_id' => $ownerId, 'period_start_date' => $from, 'period_end_date' => $to,
            'total_income' => $figures['total_income'], 'total_expenses' => $figures['total_expenses'], 'net_income' => $figures['net_income'],
            'currency' => $currency, 'statement_html_path' => $relative,
        );
        if ($existing) {
            $this->update($existing['id'], $data);
            $id = (int) $existing['id'];
        } else {
            $id = $this->create($data);
        }
        ActivityLog::record($tenantId, Auth::id(), 'owner', $ownerId, 'created', 'Owner statement generated for ' . $from . ' to ' . $to);
        NotificationHelper::ownerStatementReady($tenantId, $id);
        return $id;
    }

    public function listAll($ownerId = null)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'SELECT s.*, o.name AS owner_name FROM owner_statements s JOIN owners o ON o.id = s.owner_id WHERE s.tenant_id = :t';
        if ($ownerId) {
            $sql .= ' AND s.owner_id = :o';
            $params[':o'] = $ownerId;
        }
        return $this->query($sql . ' ORDER BY s.period_start_date DESC, o.name', $params)->fetchAll();
    }

    public function htmlPath($statement)
    {
        $base = realpath(STORAGE_PATH . '/statements/' . (int) $statement['tenant_id']);
        $full = realpath(STORAGE_PATH . '/statements/' . $statement['statement_html_path']);
        return ($base && $full && strpos($full, $base . DIRECTORY_SEPARATOR) === 0) ? $full : null;
    }
}
