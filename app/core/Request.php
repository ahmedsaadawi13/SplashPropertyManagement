<?php
// FILE: /app/core/Request.php

class Request {
    public static function method() {
        return $_SERVER['REQUEST_METHOD'];
    }

    public static function uri() {
        $uri = $_SERVER['REQUEST_URI'];
        $uri = parse_url($uri, PHP_URL_PATH);

        $baseUrl = $_ENV['BASE_URL'] ?? '';
        $basePath = parse_url($baseUrl, PHP_URL_PATH);

        if ($basePath && strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
        }

        return '/' . trim($uri, '/');
    }

    public static function get($key = null, $default = null) {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }

    public static function post($key = null, $default = null) {
        if ($key === null) {
            return $_POST;
        }
        return $_POST[$key] ?? $default;
    }

    public static function input($key = null, $default = null) {
        $input = array_merge($_GET, $_POST);

        if (self::method() === 'PUT' || self::method() === 'DELETE' || self::method() === 'PATCH') {
            parse_str(file_get_contents('php://input'), $putData);
            $input = array_merge($input, $putData);
        }

        if ($key === null) {
            return $input;
        }

        return $input[$key] ?? $default;
    }

    public static function json() {
        $json = file_get_contents('php://input');
        return json_decode($json, true);
    }

    public static function files($key = null) {
        if ($key === null) {
            return $_FILES;
        }
        return $_FILES[$key] ?? null;
    }

    public static function has($key) {
        $input = self::input();
        return isset($input[$key]);
    }

    public static function all() {
        return self::input();
    }

    public static function only($keys) {
        $input = self::input();
        $result = [];

        foreach ($keys as $key) {
            if (isset($input[$key])) {
                $result[$key] = $input[$key];
            }
        }

        return $result;
    }

    public static function except($keys) {
        $input = self::input();

        foreach ($keys as $key) {
            unset($input[$key]);
        }

        return $input;
    }

    public static function isGet() {
        return self::method() === 'GET';
    }

    public static function isPost() {
        return self::method() === 'POST';
    }

    public static function isAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public static function isJson() {
        return isset($_SERVER['CONTENT_TYPE']) &&
               strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false;
    }

    public static function ip() {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function userAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    public static function header($key) {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $_SERVER[$key] ?? null;
    }
}
