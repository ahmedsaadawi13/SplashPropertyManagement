<?php
// FILE: /app/models/Vendor.php

class Vendor extends Model
{
    protected $table = 'vendors';
    protected $fillable = array('name', 'contact_name', 'email', 'phone', 'address', 'vendor_type', 'notes');

    public function options()
    {
        $out = array();
        foreach ($this->all(array(), 'name ASC') as $v) {
            $out[$v['id']] = $v['name'];
        }
        return $out;
    }
}
