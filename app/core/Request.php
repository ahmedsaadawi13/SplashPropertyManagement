<?php
// FILE: /app/core/Request.php

class Request
{
    private static $json = false;

    public static function method()
    {
        return isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
    }

    public static function uri()
    {
        $uri = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
        $basePath = rtrim((string) parse_url(env('BASE_URL', ''), PHP_URL_PATH), '/');
        if ($basePath !== '' && strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
        }
        $uri = '/' . trim((string) $uri, '/');
        return $uri;
    }

    public static function get($key = null, $default = null)
    {
        if ($key === null) {
            return $_GET;
        }
        return isset($_GET[$key]) && !is_array($_GET[$key]) ? trim($_GET[$key]) : $default;
    }

    public static function post($key = null, $default = null)
    {
        if ($key === null) {
            return $_POST;
        }
        if (!isset($_POST[$key])) {
            return $default;
        }
        return is_array($_POST[$key]) ? $_POST[$key] : trim($_POST[$key]);
    }

    // Returns the listed POST fields, trimmed, with empty strings converted to null.
    public static function only($keys)
    {
        $result = array();
        foreach ($keys as $key) {
            if (array_key_exists($key, $_POST) && !is_array($_POST[$key])) {
                $value = trim($_POST[$key]);
                $result[$key] = $value === '' ? null : $value;
            }
        }
        return $result;
    }

    public static function json()
    {
        if (self::$json === false) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            self::$json = is_array($decoded) ? $decoded : null;
        }
        return self::$json;
    }

    public static function file($key)
    {
        return isset($_FILES[$key]) && is_array($_FILES[$key]) ? $_FILES[$key] : null;
    }

    public static function isPost()
    {
        return self::method() === 'POST';
    }

    public static function ip()
    {
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }

    public static function userAgent()
    {
        return isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 500) : '';
    }

    public static function header($name)
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) ? $_SERVER[$key] : null;
    }

    public static function wantsJson()
    {
        return strpos((string) self::header('Accept'), 'application/json') !== false
            || strpos(self::uri(), '/api/') === 0;
    }
}
