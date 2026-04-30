<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/db.php';
    $config = require __DIR__ . '/payment_config.php';

    $webhookSecret = isset($config['webhook_secret']) ? $config['webhook_secret'] : '';
    if ($webhookSecret === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Webhook secret not configured.']);
        exit;
    }

    $payload = file_get_contents('php://input');
    $receivedSignature = isset($_SERVER['HTTP_X_RAZORPAY_SIGNATURE']) ? $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] : '';
    $expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);

    if (!hash_equals($expectedSignature, $receivedSignature)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid webhook signature.']);
        exit;
    }

    $data = json_decode($payload, true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid payload.']);
        exit;
    }

    $event = isset($data['event']) ? $data['event'] : '';
    $paymentId = isset($data['payload']['payment']['entity']['id']) ? $data['payload']['payment']['entity']['id'] : '';

    if ($paymentId === '') {
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'No payment id in payload.']);
        exit;
    }

    $paymentStatus = 'Pending';
    if ($event === 'payment.captured') {
        $paymentStatus = 'Paid';
    } elseif ($event === 'payment.failed') {
        $paymentStatus = 'Failed';
    } elseif ($event === 'refund.processed') {
        $paymentStatus = 'Refunded';
    }

    $conn = db_connect(true);
    if ($conn) {
        $stmt = $conn->prepare('UPDATE orders SET payment_status = ? WHERE payment_id = ?');
        if ($stmt) {
            $stmt->bind_param('ss', $paymentStatus, $paymentId);
            $stmt->execute();
            $stmt->close();
        }
        $conn->close();
    }

    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Webhook processed.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Webhook processing failed.']);
}
