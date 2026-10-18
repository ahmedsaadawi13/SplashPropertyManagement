<?php
// FILE: /app/models/Building.php

class Building extends Model
{
    protected $table = 'buildings';
    protected $fillable = array('property_id', 'name', 'code', 'address_line1', 'address_line2', 'floors_count');

    public function options($propertyId)
    {
        $out = array();
        foreach ($this->all(array('property_id' => $propertyId), 'name ASC') as $b) {
            $out[$b['id']] = $b['name'];
        }
        return $out;
    }
}
