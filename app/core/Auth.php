<?php
// FILE: /app/core/Auth.php

class Auth
{
    const STAFF_ROLES = 'tenant_admin,property_manager,accountant,maintenance_staff';

    // Set by the API layer and cron jobs, which act for a tenant without a session.
    private static $tenantOverride = null;
    private static $currentUser = false;

    public static function actAsTenant($tenantId)
    {
        self::$tenantOverride = $tenantId === null ? null : (int) $tenantId;
    }

    public static function attempt($email, $password, $ip)
    {
        $email = strtolower(trim((string) $email));
        if (self::isLockedOut($email, $ip)) {
            return array('success' => false, 'message' => 'Too many failed attempts. Try again in ' . config('login_lockout_minutes') . ' minutes.');
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(array(':email' => $email));
        $user = $stmt->fetch();

        // Verify against a dummy hash when the user is unknown so timing does not reveal valid emails.
        $hash = $user ? $user['password'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $valid = password_verify((string) $password, $hash);

        if (!$user || !$valid || !$user['is_active'] || !self::tenantIsActive($user['tenant_id'])) {
            self::recordAttempt($email, $ip, false);
            return array('success' => false, 'message' => 'Invalid email or password.');
        }

        self::recordAttempt($email, $ip, true);

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $upd = $db->prepare('UPDATE users SET password = :p WHERE id = :id');
            $upd->execute(array(':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']));
        }

        self::login($user);
        ActivityLog::record($user['tenant_id'], $user['id'], 'user', $user['id'], 'login', 'User logged in');

        return array('success' => true, 'user' => $user);
    }

    public static function login($user)
    {
        Session::regenerate();
        CSRF::generateToken();

        $timezone = 'UTC';
        $currency = 'USD';
        $company = 'SplashProperty';
        if ($user['tenant_id']) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('SELECT company_name, timezone, default_currency FROM tenants WHERE id = :id');
            $stmt->execute(array(':id' => $user['tenant_id']));
            $tenant = $stmt->fetch();
            if ($tenant) {
                $timezone = $tenant['timezone'];
                $currency = $tenant['default_currency'];
                $company = $tenant['company_name'];
            }
        }

        Session::set('user_id', (int) $user['id']);
        Session::set('tenant_id', $user['tenant_id'] === null ? null : (int) $user['tenant_id']);
        Session::set('role', $user['role']);
        Session::set('name', $user['name']);
        Session::set('email', $user['email']);
        Session::set('timezone', $timezone);
        Session::set('currency', $currency);
        Session::set('company_name', $company);

        $db = Database::getInstance()->getConnection();
        $db->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = :id')->execute(array(':id' => $user['id']));
        self::$currentUser = false;
    }

    public static function logout()
    {
        $user = self::user();
        if ($user) {
            ActivityLog::record($user['tenant_id'], $user['id'], 'user', $user['id'], 'logout', 'User logged out');
        }
        Session::destroy();
        self::$currentUser = false;
    }

    // Re-validates the session user against the database once per request so that
    // deactivated users or suspended tenants lose access immediately.
    public static function user()
    {
        if (self::$currentUser !== false) {
            return self::$currentUser;
        }
        self::$currentUser = null;
        // API and cron act for a tenant without a user, and must never start a session.
        if (self::$tenantOverride !== null || PHP_SAPI === 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        $userId = Session::get('user_id');
        if (!$userId) {
            return null;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT id, tenant_id, name, email, role, is_active FROM users WHERE id = :id');
        $stmt->execute(array(':id' => $userId));
        $user = $stmt->fetch();
        if (!$user || !$user['is_active'] || !self::tenantIsActive($user['tenant_id'])) {
            Session::destroy();
            return null;
        }
        self::$currentUser = $user;
        return $user;
    }

    public static function check()
    {
        return self::user() !== null;
    }

    public static function id()
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function tenantId()
    {
        if (self::$tenantOverride !== null) {
            return self::$tenantOverride;
        }
        $user = self::user();
        return $user && $user['tenant_id'] !== null ? (int) $user['tenant_id'] : null;
    }

    public static function role()
    {
        $user = self::user();
        return $user ? $user['role'] : null;
    }

    public static function hasRole($roles)
    {
        $roles = is_array($roles) ? $roles : array($roles);
        return in_array(self::role(), $roles, true);
    }

    public static function isStaff()
    {
        return self::hasRole(explode(',', self::STAFF_ROLES));
    }

    public static function timezone()
    {
        if (self::$tenantOverride !== null || PHP_SAPI === 'cli') {
            return 'UTC';
        }
        return Session::get('timezone', 'UTC');
    }

    public static function currency()
    {
        return PHP_SAPI === 'cli' ? 'USD' : Session::get('currency', 'USD');
    }

    private static function tenantIsActive($tenantId)
    {
        if ($tenantId === null) {
            return true;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT is_active FROM tenants WHERE id = :id');
        $stmt->execute(array(':id' => $tenantId));
        $row = $stmt->fetch();
        return $row && (int) $row['is_active'] === 1;
    }

    private static function isLockedOut($email, $ip)
    {
        $minutes = (int) config('login_lockout_minutes', 15);
        $max = (int) config('login_max_attempts', 5);
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = :email AND success = 0
                              AND attempted_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $minutes . ' MINUTE)
                              AND attempted_at > COALESCE((SELECT MAX(s.attempted_at) FROM login_attempts s WHERE s.email = :email2 AND s.success = 1), \'1970-01-01\')');
        $stmt->execute(array(':email' => $email, ':email2' => $email));
        if ((int) $stmt->fetchColumn() >= $max) {
            return true;
        }

        // Separate, looser limit per IP to slow down password spraying across many accounts.
        $stmt = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND success = 0
                              AND attempted_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $minutes . ' MINUTE)');
        $stmt->execute(array(':ip' => $ip));
        return (int) $stmt->fetchColumn() >= $max * 4;
    }

    private static function recordAttempt($email, $ip, $success)
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('INSERT INTO login_attempts (email, ip_address, success, attempted_at) VALUES (:e, :ip, :s, UTC_TIMESTAMP())');
        $stmt->execute(array(':e' => substr($email, 0, 190), ':ip' => substr($ip, 0, 45), ':s' => $success ? 1 : 0));
    }
}
