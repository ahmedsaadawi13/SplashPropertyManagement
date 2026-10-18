<?php
// FILE: /app/core/Session.php

class Session
{
    public static function start()
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        if (PHP_SAPI === 'cli') {
            // CLI (tests, cron): no cookies or headers involved.
            session_start();
            return;
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strpos(env('BASE_URL', ''), 'https://') === 0;

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        if (PHP_VERSION_ID >= 70300) {
            ini_set('session.cookie_samesite', 'Lax');
        }
        session_name('splash_sid');
        session_set_cookie_params(0, '/', '', $secure, true);
        session_start();
    }

    public static function set($key, $value)
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get($key, $default = null)
    {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }

    public static function has($key)
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove($key)
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function flash($key, $value = null)
    {
        self::start();
        if ($value === null) {
            $stored = isset($_SESSION['_flash'][$key]) ? $_SESSION['_flash'][$key] : null;
            unset($_SESSION['_flash'][$key]);
            return $stored;
        }
        $_SESSION['_flash'][$key] = $value;
    }

    public static function hasFlash($key)
    {
        self::start();
        return isset($_SESSION['_flash'][$key]);
    }

    public static function destroy()
    {
        self::start();
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function regenerate()
    {
        self::start();
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
    }
}
