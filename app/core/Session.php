<?php
// FILE: /app/core/Session.php

class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get($key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove($key) {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function flash($key, $value = null) {
        self::start();

        if ($value === null) {
            $value = self::get($key);
            self::remove($key);
            return $value;
        }

        self::set($key, $value);
    }

    public static function hasFlash($key) {
        return self::has($key);
    }

    public static function destroy() {
        self::start();
        session_unset();
        session_destroy();
    }

    public static function regenerate() {
        self::start();
        session_regenerate_id(true);
    }

    public static function getId() {
        self::start();
        return session_id();
    }

    public static function all() {
        self::start();
        return $_SESSION;
    }
}
