<?php
// FILE: /app/controllers/ReportController.php
// All reports accept ?export=csv.

class ReportController extends Controller
{
    const VIEW = 'tenant_admin,property_manager,accountant';

    private function dateParam($key, $default)
    {
        $value = Request::get($key, $default);
        $v = new ValidationHelper();
        return $v->validate(array('d' => $value), array('d' => 'date')) ? $value : $default;
    }

    private function wantsCsv()
    {
        return Request::get('export') === 'csv';
    }

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $this->render('reports/index', array('title' => 'Reports'));
    }

    public function rentRoll()
    {
        $this->requireRole(explode(',', self::VIEW));
        $asOf = $this->dateParam('as_of', DateTimeHelper::today());
        $propertyId = (int) Request::get('property_id');
        $report = new Report();
        $rows = $report->rentRoll($asOf, $propertyId ?: null, $this->propertyScope());
        if ($this->wantsCsv()) {
            Response::csv('rent-roll-' . $asOf . '.csv',
                array('Property', 'Unit', 'Type', 'Unit status', 'Tenant', 'Lease', 'Start', 'End', 'Rent', 'Currency', 'Frequency', 'Open balance'),
                array_map(function ($r) {
                    return array($r['property_name'], $r['unit_number'], $r['unit_type'], $r['unit_status'], $r['renter_name'], $r['lease_number'],
                        $r['start_date'], $r['end_date'], $r['rent_amount'], $r['rent_currency'], $r['rent_frequency'], $r['balance']);
                }, $rows));
        }
        $property = new Property();
        $this->render('reports/rent_roll', array('title' => 'Rent roll', 'rows' => $rows, 'asOf' => $asOf, 'propertyId' => $propertyId,
            'propertyOptions' => $property->options($this->propertyScope())));
    }

    public function agedReceivables()
    {
        $this->requireRole(explode(',', self::VIEW));
        $asOf = $this->dateParam('as_of', DateTimeHelper::today());
        $report = new Report();
        $rows = $report->agedReceivables($asOf, $this->propertyScope());
        if ($this->wantsCsv()) {
            Response::csv('aged-receivables-' . $asOf . '.csv', array('Tenant', 'Lease', 'Property', 'Unit', '0-30', '31-60', '61-90', '90+', 'Total'),
                array_map(function ($r) {
                    return array($r['renter_name'], $r['lease_number'], $r['property_name'], $r['unit_number'],
                        $r['bucket_0_30'], $r['bucket_31_60'], $r['bucket_61_90'], $r['bucket_90_plus'], $r['total']);
                }, $rows));
        }
        $this->render('reports/aged_receivables', array('title' => 'Aged receivables', 'rows' => $rows, 'asOf' => $asOf));
    }

    public function incomeExpense()
    {
        $this->requireRole(explode(',', self::VIEW));
        $today = DateTimeHelper::today();
        $from = $this->dateParam('from', substr($today, 0, 4) . '-01-01');
        $to = $this->dateParam('to', $today);
        $report = new Report();
        $rows = $report->incomeExpense($from, $to, $this->propertyScope());
        if ($this->wantsCsv()) {
            Response::csv('income-expense-' . $from . '-' . $to . '.csv', array('Property', 'Income', 'Expenses', 'Net'),
                array_map(function ($r) {
                    return array($r['property_name'], $r['income'], $r['expenses'], $r['net']);
                }, $rows));
        }
        $this->render('reports/income_expense', array('title' => 'Income & expense', 'rows' => $rows, 'from' => $from, 'to' => $to));
    }

    public function occupancy()
    {
        $this->requireRole(explode(',', self::VIEW));
        $report = new Report();
        $rows = $report->occupancy($this->propertyScope());
        if ($this->wantsCsv()) {
            Response::csv('occupancy.csv', array('Property', 'Units', 'Occupied', 'Vacant', 'Reserved', 'Occupancy %', 'Vacancy %'),
                array_map(function ($r) {
                    return array($r['property_name'], $r['total_units'], $r['occupied'], $r['vacant'], $r['reserved'], $r['occupancy_rate'], $r['vacancy_rate']);
                }, $rows));
        }
        $this->render('reports/occupancy', array('title' => 'Occupancy', 'rows' => $rows));
    }

    public function ownerStatements()
    {
        $this->requireRole(array('tenant_admin', 'accountant'));
        $today = DateTimeHelper::today();
        $lastMonth = DateTimeHelper::addMonths(DateTimeHelper::startOfMonth($today), -1);
        $from = $this->dateParam('from', $lastMonth);
        $to = $this->dateParam('to', DateTimeHelper::endOfMonth($lastMonth));
        $report = new Report();
        $rows = $report->ownerSummary($from, $to);
        if ($this->wantsCsv()) {
            Response::csv('owner-summary-' . $from . '-' . $to . '.csv', array('Owner', 'Rent collected (share)', 'Maintenance', 'Management fee', 'Total expenses', 'Net'),
                array_map(function ($r) {
                    return array($r['owner']['name'], $r['total_income'], $r['maintenance'], $r['management_fee'], $r['total_expenses'], $r['net_income']);
                }, $rows));
        }
        $statements = new OwnerStatement();
        $this->render('reports/owner_statements', array('title' => 'Owner statements', 'rows' => $rows, 'from' => $from, 'to' => $to,
            'statements' => $statements->listAll()));
    }

    public function generateOwnerStatement()
    {
        $this->requireRole(array('tenant_admin', 'accountant'));
        $this->guardPost();
        $data = Request::only(array('owner_id', 'from', 'to'));
        $this->validateOrRedirect($data, array('owner_id' => 'required|integer', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from'), '/reports/owner-statements');
        $owner = new Owner();
        $this->findOrFail($owner, $data['owner_id']);
        $statements = new OwnerStatement();
        $id = $statements->generate($data['owner_id'], $data['from'], $data['to']);
        $this->success('Statement generated and the owner was notified.', '/reports/owner-statements/' . $id);
    }

    public function viewOwnerStatement($id)
    {
        $this->requireRole(array('tenant_admin', 'accountant'));
        $statements = new OwnerStatement();
        $row = $this->findOrFail($statements, $id);
        $this->sendStatement($statements, $row);
    }

    // Shared with the owner portal: the stored HTML is a standalone, printable document.
    public static function sendStatement(OwnerStatement $model, $row)
    {
        $path = $model->htmlPath($row);
        if (!$path) {
            Response::notFound();
        }
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
        if (Request::get('download')) {
            header('Content-Disposition: attachment; filename="owner-statement-' . $row['period_start_date'] . '.html"');
        }
        readfile($path);
        exit;
    }
}
