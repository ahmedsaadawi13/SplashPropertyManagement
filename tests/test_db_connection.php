<?php
// FILE: /tests/test_db_connection.php

echo "Testing Database Connection...\n";

require_once dirname(__DIR__) . '/app/core/Database.php';

// Load .env
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    echo "✓ Database connection successful!\n";

    // Test query
    $stmt = $conn->query("SELECT COUNT(*) as count FROM tenants");
    $result = $stmt->fetch();

    echo "✓ Found {$result['count']} tenant(s) in database\n";

    echo "\nDatabase connection test PASSED!\n";
} catch (Exception $e) {
    echo "✗ Database connection FAILED: " . $e->getMessage() . "\n";
    exit(1);
}
