<?php
// FILE: /public/index.php

// Load environment variables
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

// Error reporting based on environment
if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Set timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// Autoloader
spl_autoload_register(function ($class) {
    $paths = [
        dirname(__DIR__) . '/app/core/' . $class . '.php',
        dirname(__DIR__) . '/app/models/' . $class . '.php',
        dirname(__DIR__) . '/app/controllers/' . $class . '.php',
        dirname(__DIR__) . '/app/helpers/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Start session
Session::start();

// Load and dispatch routes
try {
    $router = require dirname(__DIR__) . '/config/routes.php';
    $router->dispatch();
} catch (Exception $e) {
    error_log("Application error: " . $e->getMessage());

    if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
        echo "<h1>Application Error</h1>";
        echo "<pre>" . $e->getMessage() . "</pre>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } else {
        http_response_code(500);
        echo "<h1>500 Internal Server Error</h1>";
        echo "<p>An error occurred. Please try again later.</p>";
    }
}
