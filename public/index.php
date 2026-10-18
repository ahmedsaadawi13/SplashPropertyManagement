<?php
// FILE: /public/index.php

// Built-in dev server (php -S ... public/index.php): let it serve real files under /public directly.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($file && $file !== __FILE__ && is_file($file) && strpos($file, __DIR__ . DIRECTORY_SEPARATOR) === 0) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'self'; form-action 'self'");

$uri = Request::uri();
$isApi = strpos($uri, '/api/') === 0;

// The API is stateless (X-API-KEY), so it never touches the session cookie.
if (!$isApi) {
    Session::start();
}

try {
    $router = require BASE_PATH . '/config/routes.php';
    $router->dispatch(Request::method(), $uri);
} catch (Exception $e) {
    error_log('[' . get_class($e) . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if ($isApi) {
        Response::apiError('Internal server error', 500);
    }
    $message = env('APP_DEBUG', 'false') === 'true'
        ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Something went wrong. Please try again later.';
    Response::errorPage(500, 'Server error', $message);
}
