<?php
// FILE: /app/controllers/PaymentController.php

class PaymentController extends Controller
{
    const VIEW = 'tenant_admin,property_manager,accountant';

    public function index()
    {
        $this->requireRole(explode(',', self::VIEW));
        $filters = array('from' => Request::get('from'), 'to' => Request::get('to'), 'method' => Request::get('method'));
        $v = new ValidationHelper();
        if (!$v->validate($filters, array('from' => 'date', 'to' => 'date', 'method' => 'in:' . PaymentHelper::METHODS))) {
            $filters = array();
        }
        $payment = new Payment();
        $scope = $this->propertyScope();
        $paginator = new PaginatorHelper($payment->countFiltered($filters, $scope), 25, $this->page());
        $this->render('payments/index', array(
            'title' => 'Payments',
            'payments' => $payment->listFiltered($filters, $scope, $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
            'filters' => $filters,
        ));
    }

    public function show($id)
    {
        $this->requireRole(explode(',', self::VIEW));
        $payment = new Payment();
        $row = $payment->detail($id);
        if (!$row) {
            Response::notFound();
        }
        $this->assertPropertyAccess($row['property_id']);
        $this->render('payments/receipt', array('title' => 'Receipt #' . $row['id'], 'payment' => $row, 'backUrl' => '/payments'));
    }
}
