<?php
// FILE: /app/models/TenantApiKey.php

class TenantApiKey extends Model {
    protected $table = 'tenant_api_keys';

    public function generate($label = 'API Key') {
        $apiKey = 'sk_' . bin2hex(random_bytes(32));

        return $this->create([
            'api_key' => hash('sha256', $apiKey),
            'label' => $label,
            'is_active' => 1
        ]);
    }

    public function verify($apiKey) {
        $hashedKey = hash('sha256', $apiKey);

        $sql = "SELECT * FROM tenant_api_keys
                WHERE api_key = :api_key AND is_active = 1";

        $stmt = $this->query($sql, [':api_key' => $hashedKey]);
        return $stmt->fetch();
    }
}
