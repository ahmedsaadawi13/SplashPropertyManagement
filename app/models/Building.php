<?php
// FILE: /app/models/Building.php

class Building extends Model {
    protected $table = 'buildings';

    public function getByProperty($propertyId) {
        return $this->all(['property_id' => $propertyId]);
    }
}
