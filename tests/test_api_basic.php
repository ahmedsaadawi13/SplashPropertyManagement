<?php
// FILE: /tests/test_api_basic.php

echo "Testing API Endpoints...\n\n";

$baseUrl = $argv[1] ?? 'http://localhost';
$apiKey = 'demo_api_key_12345';

function apiRequest($method, $endpoint, $data = null) {
    global $baseUrl, $apiKey;

    $url = $baseUrl . $endpoint;
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-API-KEY: ' . $apiKey,
        'Content-Type: application/json'
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'code' => $httpCode,
        'body' => json_decode($response, true)
    ];
}

// Test 1: Get Properties
echo "Test 1: GET /api/properties\n";
$result = apiRequest('GET', '/api/properties');
echo "Status: {$result['code']}\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

if ($result['code'] === 200) {
    echo "✓ API Test PASSED\n";
} else {
    echo "✗ API Test FAILED\n";
}
