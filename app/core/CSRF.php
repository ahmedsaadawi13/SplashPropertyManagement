<?php
// FILE: /app/core/CSRF.php

class CSRF {
    const TOKEN_NAME = 'csrf_token';
    const TOKEN_EXPIRY = 3600; // 1 hour

    public static function generateToken() {
        Session::start();

        $token = bin2hex(random_bytes(32));
        $timestamp = time();

        Session::set(self::TOKEN_NAME, [
            'token' => $token,
            'timestamp' => $timestamp
        ]);

        return $token;
    }

    public static function getToken() {
        Session::start();
        $tokenData = Session::get(self::TOKEN_NAME);

        if (!$tokenData || !isset($tokenData['token'])) {
            return self::generateToken();
        }

        if (time() - $tokenData['timestamp'] > self::TOKEN_EXPIRY) {
            return self::generateToken();
        }

        return $tokenData['token'];
    }

    public static function validateToken($token) {
        Session::start();
        $tokenData = Session::get(self::TOKEN_NAME);

        if (!$tokenData || !isset($tokenData['token'])) {
            return false;
        }

        if (time() - $tokenData['timestamp'] > self::TOKEN_EXPIRY) {
            return false;
        }

        return hash_equals($tokenData['token'], $token);
    }

    public static function verify() {
        $token = Request::input(self::TOKEN_NAME);

        if (!$token) {
            $token = Request::header('X-CSRF-Token');
        }

        if (!$token || !self::validateToken($token)) {
            Response::json([
                'status' => 'error',
                'message' => 'CSRF token validation failed',
                'code' => 403
            ], 403);
            exit;
        }

        return true;
    }

    public static function field() {
        $token = self::getToken();
        return '<input type="hidden" name="' . self::TOKEN_NAME . '" value="' . htmlspecialchars($token) . '">';
    }

    public static function meta() {
        $token = self::getToken();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
    }
}
