<?php
// FILE: /app/models/User.php

class User extends Model
{
    protected $table = 'users';
    protected $fillable = array('name', 'email', 'password', 'role', 'phone', 'is_active');

    const STAFF_ROLES = 'tenant_admin,property_manager,accountant,maintenance_staff';

    public static function roleOptions()
    {
        return array(
            'tenant_admin' => 'Tenant admin',
            'property_manager' => 'Property manager',
            'accountant' => 'Accountant',
            'maintenance_staff' => 'Maintenance staff',
        );
    }

    public function createUser($data)
    {
        $data['email'] = strtolower(trim($data['email']));
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['is_active'] = isset($data['is_active']) ? (int) $data['is_active'] : 1;
        return $this->create($data);
    }

    // Emails are unique across the whole platform because login is by email only.
    public function emailTaken($email, $exceptId = null)
    {
        $stmt = $this->query('SELECT id FROM users WHERE email = :e AND id <> :id', array(':e' => strtolower(trim($email)), ':id' => (int) $exceptId));
        return (bool) $stmt->fetch();
    }

    public function staff()
    {
        return $this->all(array('role' => explode(',', self::STAFF_ROLES)), 'name ASC');
    }

    public function byRole($role)
    {
        return $this->all(array('role' => $role, 'is_active' => 1), 'name ASC');
    }

    public function options($role)
    {
        $out = array();
        foreach ($this->byRole($role) as $u) {
            $out[$u['id']] = $u['name'];
        }
        return $out;
    }

    // Creates a portal login (tenant_user / owner_user) with a random password and emails a setup notice.
    public function createPortalUser($name, $email, $role)
    {
        $password = bin2hex(random_bytes(6));
        $id = $this->createUser(array('name' => $name, 'email' => $email, 'password' => $password, 'role' => $role));
        NotificationHelper::sendEmail($email, 'Your SplashProperty portal account',
            "Hello $name,\n\nA portal account was created for you.\nLogin: " . View::url('/login') . "\nEmail: $email\nTemporary password: $password\n\nPlease change it after logging in.");
        return array($id, $password);
    }
}
