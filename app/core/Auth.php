<?php
// FILE: /app/core/Auth.php

class Auth {
    const MAX_LOGIN_ATTEMPTS = 5;
    const LOCKOUT_TIME = 900; // 15 minutes

    public static function attempt($email, $password) {
        if (self::isLockedOut($email)) {
            return [
                'success' => false,
                'message' => 'Too many login attempts. Please try again later.'
            ];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email AND is_active = 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            self::incrementLoginAttempts($email);
            return [
                'success' => false,
                'message' => 'Invalid credentials'
            ];
        }

        self::clearLoginAttempts($email);
        self::login($user);

        self::logActivity($user['id'], $user['tenant_id'], 'login');

        return [
            'success' => true,
            'user' => $user
        ];
    }

    public static function login($user) {
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('tenant_id', $user['tenant_id']);
        Session::set('email', $user['email']);
        Session::set('name', $user['name']);
        Session::set('role', $user['role']);
        Session::set('is_authenticated', true);
    }

    public static function logout() {
        $userId = Session::get('user_id');
        $tenantId = Session::get('tenant_id');

        if ($userId) {
            self::logActivity($userId, $tenantId, 'logout');
        }

        Session::destroy();
    }

    public static function check() {
        return Session::get('is_authenticated') === true;
    }

    public static function user() {
        if (!self::check()) {
            return null;
        }

        return [
            'id' => Session::get('user_id'),
            'tenant_id' => Session::get('tenant_id'),
            'email' => Session::get('email'),
            'name' => Session::get('name'),
            'role' => Session::get('role')
        ];
    }

    public static function id() {
        return Session::get('user_id');
    }

    public static function tenantId() {
        return Session::get('tenant_id');
    }

    public static function hasRole($role) {
        $userRole = Session::get('role');
        if (is_array($role)) {
            return in_array($userRole, $role);
        }
        return $userRole === $role;
    }

    protected static function isLockedOut($email) {
        $cacheKey = 'login_attempts_' . md5($email);
        $attempts = Session::get($cacheKey);

        if (!$attempts) {
            return false;
        }

        if ($attempts['count'] >= self::MAX_LOGIN_ATTEMPTS) {
            $timeSince = time() - $attempts['last_attempt'];
            return $timeSince < self::LOCKOUT_TIME;
        }

        return false;
    }

    protected static function incrementLoginAttempts($email) {
        $cacheKey = 'login_attempts_' . md5($email);
        $attempts = Session::get($cacheKey, ['count' => 0, 'last_attempt' => time()]);

        $attempts['count']++;
        $attempts['last_attempt'] = time();

        Session::set($cacheKey, $attempts);
    }

    protected static function clearLoginAttempts($email) {
        $cacheKey = 'login_attempts_' . md5($email);
        Session::remove($cacheKey);
    }

    protected static function logActivity($userId, $tenantId, $action) {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("
                INSERT INTO activity_logs (tenant_id, user_id, entity_type, entity_id, action, ip_address, user_agent, created_at)
                VALUES (:tenant_id, :user_id, 'user', :entity_id, :action, :ip, :user_agent, NOW())
            ");

            $stmt->execute([
                ':tenant_id' => $tenantId,
                ':user_id' => $userId,
                ':entity_id' => $userId,
                ':action' => $action,
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
}
