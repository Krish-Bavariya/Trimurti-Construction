<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

try {
    $config = require __DIR__ . '/payment_config.php';

    $isPlaceholderKey =
        strpos($config['key_id'], 'rzp_test_your_key_id') !== false ||
        $config['key_secret'] === 'your_key_secret';
    if ($isPlaceholderKey) {
        echo json_encode([
            'success' => false,
            'message' => 'Payment gateway is not configured. Add your Razorpay keys in payment_config.local.php.'
        ]);
        exit;
    }

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;

    if ($name === '' || $email === '' || $phone === '' || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing or invalid payment details.']);
        exit;
    }

    $amountInPaise = (int) round($amount * 100);
    $receipt = 'rcpt_' . date('YmdHis') . '_' . mt_rand(1000, 9999);

    $payload = json_encode([
        'amount' => $amountInPaise,
        'currency' => $config['currency'],
        'receipt' => $receipt,
        'payment_capture' => 1,
        'notes' => [
            'customer_name' => $name,
            'customer_email' => $email,
            'customer_phone' => $phone
        ]
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, $config['key_id'] . ':' . $config['key_secret']);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode(['success' => false, 'message' => 'Payment service connection failed.']);
        exit;
    }

    $result = json_decode($response, true);
    if ($httpCode >= 400 || !isset($result['id'])) {
        $errorCode = isset($result['error']['code']) ? (string)$result['error']['code'] : '';
        $errorDescription = isset($result['error']['description']) ? (string)$result['error']['description'] : 'Unable to create payment order.';

        $errorMessage = $errorDescription;
        if (stripos($errorDescription, 'Authentication failed') !== false) {
            $errorMessage = 'Razorpay authentication failed. Double-check key_id/key_secret in payment_config.local.php (or env vars).';
        }

        echo json_encode([
            'success' => false,
            'message' => $errorMessage,
            'debug' => [
                'http_code' => $httpCode,
                'error_code' => $errorCode,
                'key_id_prefix' => substr((string)$config['key_id'], 0, 12)
            ]
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'key' => $config['key_id'],
        'currency' => $config['currency'],
        'company_name' => $config['company_name'],
        'description' => $config['description'],
        'razorpay_order_id' => $result['id'],
        'amount' => $amountInPaise
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error while creating payment order.']);
}
