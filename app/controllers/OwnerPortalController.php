<?php
// FILE: /app/controllers/OwnerPortalController.php

class OwnerPortalController extends Controller
{
    private function owner()
    {
        $this->requireRole('owner_user');
        $owner = new Owner();
        $row = $owner->findByPortalUser(Auth::id());
        if (!$row) {
            Response::forbidden('Your login is not linked to an owner profile.');
        }
        $tenant = new Tenant();
        if (!$tenant->hasFeature(Auth::tenantId(), 'owner_portal')) {
            Response::forbidden('The owner portal is not enabled for this company.');
        }
        return $row;
    }

    public function dashboard()
    {
        $owner = $this->owner();
        $model = new Owner();
        $report = new Report();
        $statements = new OwnerStatement();
        $today = DateTimeHelper::today();
        $monthStart = DateTimeHelper::startOfMonth($today);
        $lastStart = DateTimeHelper::addMonths($monthStart, -1);
        $this->render('portal/owner/dashboard', array(
            'title' => 'Owner dashboard',
            'owner' => $owner,
            'properties' => $model->properties($owner['id']),
            'thisMonth' => $report->ownerFigures($owner['id'], $monthStart, $today),
            'lastMonth' => $report->ownerFigures($owner['id'], $lastStart, DateTimeHelper::endOfMonth($lastStart)),
            'statements' => array_slice($statements->listAll($owner['id']), 0, 5),
        ), 'portal');
    }

    public function statements()
    {
        $owner = $this->owner();
        $statements = new OwnerStatement();
        $this->render('portal/owner/statements', array('title' => 'Statements', 'statements' => $statements->listAll($owner['id'])), 'portal');
    }

    public function viewStatement($id)
    {
        $owner = $this->owner();
        $statements = new OwnerStatement();
        $row = $statements->find($id);
        if (!$row || (int) $row['owner_id'] !== (int) $owner['id']) {
            Response::notFound();
        }
        ReportController::sendStatement($statements, $row);
    }
}
