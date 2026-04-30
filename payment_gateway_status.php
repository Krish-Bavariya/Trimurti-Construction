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
    $keyId = isset($config['key_id']) ? trim((string)$config['key_id']) : '';
    $keySecret = isset($config['key_secret']) ? trim((string)$config['key_secret']) : '';

    $hasPlaceholders = (
        $keyId === '' ||
        $keySecret === '' ||
        strpos($keyId, 'rzp_test_your_key_id') !== false ||
        $keySecret === 'your_key_secret'
    );

    $mode = 'unknown';
    if (strpos($keyId, 'rzp_test_') === 0) {
        $mode = 'test';
    } elseif (strpos($keyId, 'rzp_live_') === 0) {
        $mode = 'live';
    }

    echo json_encode([
        'success' => true,
        'configured' => !$hasPlaceholders,
        'mode' => $mode,
        'message' => $hasPlaceholders
            ? 'Gateway not configured. Add keys in payment_config.local.php.'
            : 'Gateway configured successfully.'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'configured' => false,
        'mode' => 'unknown',
        'message' => 'Unable to read payment configuration.'
    ]);
}
