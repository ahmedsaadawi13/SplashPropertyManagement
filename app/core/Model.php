<?php
// FILE: /app/core/Model.php

class Model
{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    // Column used for tenant isolation; null only for global tables (tenants, plans).
    protected $tenantColumn = 'tenant_id';
    // true = created_at + updated_at, 'created' = created_at only, false = none.
    protected $timestamps = true;
    // Columns that create()/update() accept. Anything else is silently dropped.
    protected $fillable = array();

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    protected function tenantId()
    {
        $tenantId = Auth::tenantId();
        if ($this->tenantColumn && !$tenantId) {
            // Fail closed: a tenant-scoped query without a tenant context is a bug, never "all tenants".
            throw new RuntimeException('No tenant context for ' . get_class($this));
        }
        return $tenantId;
    }

    protected function scope($alias = '')
    {
        if (!$this->tenantColumn) {
            return array('1=1', array());
        }
        $col = ($alias ? $alias . '.' : '') . $this->tenantColumn;
        return array($col . ' = :__tenant_id', array(':__tenant_id' => $this->tenantId()));
    }

    public function find($id)
    {
        list($where, $params) = $this->scope();
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :__id AND $where LIMIT 1");
        $stmt->execute(array_merge($params, array(':__id' => (int) $id)));
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // $conditions: column => value (null => IS NULL). Column names must come from code, never from input.
    public function all($conditions = array(), $orderBy = null, $limit = null, $offset = null)
    {
        list($where, $params) = $this->buildWhere($conditions);
        $sql = "SELECT * FROM {$this->table} WHERE $where";
        if ($orderBy) {
            $sql .= ' ORDER BY ' . $this->safeOrderBy($orderBy);
        }
        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
            if ($offset !== null) {
                $sql .= ' OFFSET ' . (int) $offset;
            }
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function first($conditions = array(), $orderBy = null)
    {
        $rows = $this->all($conditions, $orderBy, 1);
        return $rows ? $rows[0] : null;
    }

    public function count($conditions = array())
    {
        list($where, $params) = $this->buildWhere($conditions);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function create($data)
    {
        $data = $this->onlyFillable($data);
        if ($this->tenantColumn) {
            $data[$this->tenantColumn] = $this->tenantId();
        }
        $now = gmdate('Y-m-d H:i:s');
        if ($this->timestamps) {
            $data['created_at'] = $now;
            if ($this->timestamps === true) {
                $data['updated_at'] = $now;
            }
        }

        $columns = array_keys($data);
        $placeholders = array();
        $params = array();
        foreach ($columns as $i => $col) {
            $placeholders[] = ':v' . $i;
            $params[':v' . $i] = $data[$col];
        }
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $this->db->prepare($sql)->execute($params);
        return (int) $this->db->lastInsertId();
    }

    public function update($id, $data)
    {
        $data = $this->onlyFillable($data);
        if ($this->timestamps === true) {
            $data['updated_at'] = gmdate('Y-m-d H:i:s');
        }
        if (!$data) {
            return false;
        }
        $sets = array();
        $params = array();
        $i = 0;
        foreach ($data as $col => $value) {
            $sets[] = "$col = :v$i";
            $params[":v$i"] = $value;
            $i++;
        }
        list($where, $scopeParams) = $this->scope();
        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE {$this->primaryKey} = :__id AND $where";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_merge($params, $scopeParams, array(':__id' => (int) $id)));
        return $stmt->rowCount() > 0;
    }

    public function delete($id)
    {
        list($where, $params) = $this->scope();
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = :__id AND $where");
        $stmt->execute(array_merge($params, array(':__id' => (int) $id)));
        return $stmt->rowCount() > 0;
    }

    // Raw query helper. Callers must include the tenant filter themselves (use $this->tenantId()).
    protected function query($sql, $params = array())
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected function buildWhere($conditions)
    {
        list($where, $params) = $this->scope();
        $clauses = array($where);
        $i = 0;
        foreach ($conditions as $col => $value) {
            if (!preg_match('/^[a-z_]+$/', $col)) {
                throw new InvalidArgumentException('Invalid column name');
            }
            if ($value === null) {
                $clauses[] = "$col IS NULL";
            } elseif (is_array($value)) {
                if (!$value) {
                    $clauses[] = '1=0';
                    continue;
                }
                $in = array();
                foreach (array_values($value) as $j => $v) {
                    $in[] = ":c{$i}_$j";
                    $params[":c{$i}_$j"] = $v;
                }
                $clauses[] = "$col IN (" . implode(',', $in) . ')';
            } else {
                $clauses[] = "$col = :c$i";
                $params[":c$i"] = $value;
            }
            $i++;
        }
        return array(implode(' AND ', $clauses), $params);
    }

    protected function safeOrderBy($orderBy)
    {
        if (!preg_match('/^[a-z_]+( (ASC|DESC))?(, ?[a-z_]+( (ASC|DESC))?)*$/i', $orderBy)) {
            throw new InvalidArgumentException('Invalid ORDER BY');
        }
        return $orderBy;
    }

    protected function onlyFillable($data)
    {
        if (!$this->fillable) {
            throw new LogicException(get_class($this) . ' must declare $fillable');
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
