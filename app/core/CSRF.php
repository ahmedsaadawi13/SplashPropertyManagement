<?php
// FILE: /app/core/CSRF.php

class CSRF
{
    const TOKEN_NAME = 'csrf_token';

    public static function generateToken()
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::TOKEN_NAME, $token);
        return $token;
    }

    // Per-session token, rotated at login; long-lived so open forms do not expire mid-edit.
    public static function getToken()
    {
        $token = Session::get(self::TOKEN_NAME);
        return $token ? $token : self::generateToken();
    }

    public static function validateToken($token)
    {
        $expected = Session::get(self::TOKEN_NAME);
        return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    public static function isValidRequest()
    {
        $token = isset($_POST[self::TOKEN_NAME]) ? $_POST[self::TOKEN_NAME] : Request::header('X-CSRF-Token');
        return self::validateToken($token);
    }

    public static function field()
    {
        return '<input type="hidden" name="' . self::TOKEN_NAME . '" value="' . htmlspecialchars(self::getToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function meta()
    {
        return '<meta name="csrf-token" content="' . htmlspecialchars(self::getToken(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
