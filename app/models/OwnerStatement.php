<?php
// FILE: /app/models/OwnerStatement.php

class OwnerStatement extends Model {
    protected $table = 'owner_statements';

    public function getByOwner($ownerId) {
        return $this->all(['owner_id' => $ownerId], 'period_start_date DESC');
    }
}
