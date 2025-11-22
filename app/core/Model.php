<?php
// FILE: /app/core/Model.php

class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $tenantColumn = 'tenant_id';
    protected $timestamps = true;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    protected function getCurrentTenantId() {
        return Session::get('tenant_id');
    }

    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $sql .= " AND {$this->tenantColumn} = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $stmt->bindValue(':tenant_id', $this->getCurrentTenantId(), PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    public function all($conditions = [], $orderBy = null, $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table}";
        $where = [];
        $params = [];

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $where[] = "{$this->tenantColumn} = :tenant_id";
            $params[':tenant_id'] = $this->getCurrentTenantId();
        }

        foreach ($conditions as $key => $value) {
            $where[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }

        if ($limit) {
            $sql .= " LIMIT $limit";
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create($data) {
        if ($this->tenantColumn && !$this->isTenantTable() && !isset($data[$this->tenantColumn])) {
            $data[$this->tenantColumn] = $this->getCurrentTenantId();
        }

        if ($this->timestamps) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $columns = array_keys($data);
        $placeholders = array_map(function($col) { return ":$col"; }, $columns);

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ")
                VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $this->db->prepare($sql);

        foreach ($data as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        if ($this->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $sets = array_map(function($col) { return "$col = :$col"; }, array_keys($data));

        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) .
               " WHERE {$this->primaryKey} = :id";

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $sql .= " AND {$this->tenantColumn} = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $stmt->bindValue(':tenant_id', $this->getCurrentTenantId(), PDO::PARAM_INT);
        }

        foreach ($data as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        return $stmt->execute();
    }

    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $sql .= " AND {$this->tenantColumn} = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $stmt->bindValue(':tenant_id', $this->getCurrentTenantId(), PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    public function count($conditions = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $where = [];
        $params = [];

        if ($this->tenantColumn && !$this->isTenantTable()) {
            $where[] = "{$this->tenantColumn} = :tenant_id";
            $params[':tenant_id'] = $this->getCurrentTenantId();
        }

        foreach ($conditions as $key => $value) {
            $where[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int) $result['count'];
    }

    protected function query($sql, $params = []) {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected function isTenantTable() {
        return $this->table === 'tenants' || $this->table === 'users' || $this->table === 'plans';
    }
}
