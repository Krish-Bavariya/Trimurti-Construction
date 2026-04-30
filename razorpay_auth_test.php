<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

try {
    $config = require __DIR__ . '/payment_config.php';

    $keyId = isset($config['key_id']) ? (string)$config['key_id'] : '';
    $keySecret = isset($config['key_secret']) ? (string)$config['key_secret'] : '';

    if ($keyId === '' || $keySecret === '') {
        echo json_encode(['success' => false, 'message' => 'Missing key_id/key_secret.']);
        exit;
    }

    // Create a minimal order to test auth
    $payload = json_encode([
        'amount' => 100, // ₹1.00 in paise
        'currency' => 'INR',
        'receipt' => 'rcpt_auth_test_' . date('YmdHis'),
        'payment_capture' => 1
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, $keyId . ':' . $keySecret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode(['success' => false, 'message' => 'cURL error: ' . $curlError]);
        exit;
    }

    $parsed = json_decode($response, true);

    $ok = $httpCode >= 200 && $httpCode < 300 && is_array($parsed) && isset($parsed['id']);

    echo json_encode([
        'success' => $ok,
        'http_code' => $httpCode,
        'key_id_prefix' => substr($keyId, 0, 16),
        'razorpay_response' => $parsed ?: $response
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error running auth test.']);
}

