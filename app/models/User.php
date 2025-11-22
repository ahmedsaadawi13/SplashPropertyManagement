<?php
// FILE: /app/models/User.php

class User extends Model {
    protected $table = 'users';
    protected $tenantColumn = 'tenant_id';

    public function createUser($data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $data['is_active'] = $data['is_active'] ?? 1;

        return $this->create($data);
    }

    public function updatePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        return $this->update($userId, [
            'password' => $hashedPassword
        ]);
    }

    public function findByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = :email AND tenant_id = :tenant_id";
        $stmt = $this->query($sql, [
            ':email' => $email,
            ':tenant_id' => $this->getCurrentTenantId()
        ]);
        return $stmt->fetch();
    }

    public function getByRole($role) {
        return $this->all(['role' => $role]);
    }

    public function activate($userId) {
        return $this->update($userId, ['is_active' => 1]);
    }

    public function deactivate($userId) {
        return $this->update($userId, ['is_active' => 0]);
    }
}
