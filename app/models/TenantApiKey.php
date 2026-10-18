<?php
// FILE: /app/models/TenantApiKey.php
// Only the SHA-256 hash is stored; the plaintext key is shown to the user once.

class TenantApiKey extends Model
{
    protected $table = 'tenant_api_keys';
    protected $timestamps = 'created';
    protected $fillable = array('api_key', 'key_prefix', 'label', 'is_active');

    public function generate($label)
    {
        $plain = 'sp_' . bin2hex(random_bytes(24));
        $id = $this->create(array(
            'api_key' => hash('sha256', $plain),
            'key_prefix' => substr($plain, 0, 10),
            'label' => $label,
            'is_active' => 1,
        ));
        return array($id, $plain);
    }

    // Global lookup by hash; used before any tenant context exists. Inactive tenants are rejected.
    public static function findActiveByKey($plain)
    {
        if (!is_string($plain) || strlen($plain) < 10 || strlen($plain) > 200) {
            return null;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT k.* FROM tenant_api_keys k JOIN tenants t ON t.id = k.tenant_id
                              WHERE k.api_key = :h AND k.is_active = 1 AND t.is_active = 1 LIMIT 1');
        $stmt->execute(array(':h' => hash('sha256', $plain)));
        $row = $stmt->fetch();
        if ($row) {
            $db->prepare('UPDATE tenant_api_keys SET last_used_at = UTC_TIMESTAMP() WHERE id = :id')->execute(array(':id' => $row['id']));
        }
        return $row ?: null;
    }
}
