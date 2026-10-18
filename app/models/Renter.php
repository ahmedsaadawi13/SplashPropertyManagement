<?php
// FILE: /app/models/Renter.php
// Renter profile (spec: "tenants" entity). Stored in tenant_renters to avoid
// clashing with the SaaS tenants table.

class Renter extends Model
{
    protected $table = 'tenant_renters';
    protected $fillable = array('primary_contact_name', 'email', 'phone', 'national_id_or_passport', 'address', 'tenant_portal_user_id', 'notes');

    public function options()
    {
        $out = array();
        foreach ($this->all(array(), 'primary_contact_name ASC') as $r) {
            $out[$r['id']] = $r['primary_contact_name'] . ($r['email'] ? ' (' . $r['email'] . ')' : '');
        }
        return $out;
    }

    public function search($q, $limit, $offset)
    {
        list($sql, $params) = $this->searchSql($q);
        return $this->query('SELECT r.*, (SELECT COUNT(*) FROM leases l WHERE l.tenant_renter_id = r.id AND l.status = \'active\') AS active_leases '
            . $sql . ' ORDER BY r.primary_contact_name LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset, $params)->fetchAll();
    }

    public function searchCount($q)
    {
        list($sql, $params) = $this->searchSql($q);
        return (int) $this->query('SELECT COUNT(*) ' . $sql, $params)->fetchColumn();
    }

    private function searchSql($q)
    {
        $params = array(':t' => $this->tenantId());
        $sql = 'FROM tenant_renters r WHERE r.tenant_id = :t';
        if ($q !== null && $q !== '') {
            $like = '%' . str_replace(array('%', '_'), array('\%', '\_'), $q) . '%';
            $sql .= ' AND (r.primary_contact_name LIKE :q OR r.email LIKE :q2 OR r.phone LIKE :q3)';
            $params += array(':q' => $like, ':q2' => $like, ':q3' => $like);
        }
        return array($sql, $params);
    }

    public function findByPortalUser($userId)
    {
        return $this->first(array('tenant_portal_user_id' => $userId));
    }

    public function contacts($renterId)
    {
        return $this->query('SELECT * FROM tenant_contacts WHERE tenant_renter_id = :r AND tenant_id = :t ORDER BY name',
            array(':r' => $renterId, ':t' => $this->tenantId()))->fetchAll();
    }

    public function addContact($renterId, $data)
    {
        $this->query('INSERT INTO tenant_contacts (tenant_id, tenant_renter_id, name, email, phone, relationship, created_at, updated_at)
                      VALUES (:t, :r, :n, :e, :p, :rel, UTC_TIMESTAMP(), UTC_TIMESTAMP())', array(
            ':t' => $this->tenantId(), ':r' => $renterId, ':n' => $data['name'], ':e' => $data['email'],
            ':p' => $data['phone'], ':rel' => $data['relationship'],
        ));
    }

    public function deleteContact($renterId, $contactId)
    {
        $this->query('DELETE FROM tenant_contacts WHERE id = :id AND tenant_renter_id = :r AND tenant_id = :t',
            array(':id' => $contactId, ':r' => $renterId, ':t' => $this->tenantId()));
    }

    public function hasLeases($id)
    {
        return (int) $this->query('SELECT COUNT(*) FROM leases WHERE tenant_renter_id = :r AND tenant_id = :t',
            array(':r' => $id, ':t' => $this->tenantId()))->fetchColumn() > 0;
    }
}
