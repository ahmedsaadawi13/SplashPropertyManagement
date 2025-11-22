<?php
// FILE: /app/models/InvoiceItem.php

class InvoiceItem extends Model {
    protected $table = 'invoice_items';

    public function getByInvoice($invoiceId) {
        return $this->all(['invoice_id' => $invoiceId]);
    }
}
