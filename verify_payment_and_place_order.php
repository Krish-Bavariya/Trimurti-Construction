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
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/email_helper.php';
    require_once __DIR__ . '/order_items_helper.php';
    $config = require __DIR__ . '/payment_config.php';

    $name = isset($_POST['name']) ? htmlspecialchars(trim($_POST['name'])) : '';
    $email = isset($_POST['email']) ? htmlspecialchars(trim($_POST['email'])) : '';
    $phone = isset($_POST['phone']) ? htmlspecialchars(trim($_POST['phone'])) : '';
    $address = isset($_POST['address']) ? htmlspecialchars(trim($_POST['address'])) : '';
    $itemsJson = isset($_POST['items']) ? $_POST['items'] : '';

    $razorpayOrderId = isset($_POST['razorpay_order_id']) ? trim($_POST['razorpay_order_id']) : '';
    $razorpayPaymentId = isset($_POST['razorpay_payment_id']) ? trim($_POST['razorpay_payment_id']) : '';
    $razorpaySignature = isset($_POST['razorpay_signature']) ? trim($_POST['razorpay_signature']) : '';

    if ($name === '' || $address === '' || $itemsJson === '' || $razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
        echo json_encode(['success' => false, 'message' => 'Missing required order/payment details.']);
        exit;
    }

    $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $config['key_secret']);
    if (!hash_equals($generatedSignature, $razorpaySignature)) {
        echo json_encode(['success' => false, 'message' => 'Payment verification failed. Signature mismatch.']);
        exit;
    }

    $items = json_decode($itemsJson, true);
    if (!is_array($items) || count($items) === 0) {
        echo json_encode(['success' => false, 'message' => 'Please add at least one item.']);
        exit;
    }

    $summaryData = tc_build_order_summary_from_items($items);
    $orderSummary = $summaryData['summary_items'];
    $totalAmount = $summaryData['total'];
    if (count($orderSummary) === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid order items.']);
        exit;
    }

    $materialStr = $summaryData['material_str'];
    $quantityStr = $summaryData['quantity_str'];

    $conn = db_connect(true);
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
        exit;
    }

    $orderId = 'TRM-' . strtoupper(uniqid());
    $status = 'Order Placed';
    $trackingStage = 0;
    $paymentStatus = 'Paid';
    $paymentId = htmlspecialchars($razorpayPaymentId);

    $stmt = $conn->prepare('INSERT INTO orders (order_id, name, email, phone, material, quantity, address, payment_id, payment_status, status, tracking_stage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param(
        'ssssssssssi',
        $orderId,
        $name,
        $email,
        $phone,
        $materialStr,
        $quantityStr,
        $address,
        $paymentId,
        $paymentStatus,
        $status,
        $trackingStage
    );

    if ($stmt->execute()) {
        tc_insert_order_items($conn, $orderId, $orderSummary);
        // Send confirmation email (best-effort; do not fail the order if email fails)
        if (!empty($email)) {
            $summaryForEmail = implode("<br>", array_map(function ($line) {
                return htmlspecialchars($line['line_text'], ENT_QUOTES, 'UTF-8');
            }, $orderSummary));
            tc_send_order_confirmation_email(
                $email,
                $name,
                $orderId,
                $summaryForEmail,
                "₹" . number_format($totalAmount, 2),
                $address
            );
        }
        echo json_encode([
            'success' => true,
            'order_id' => $orderId,
            'message' => 'Payment successful and order placed. Order ID: ' . $orderId
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Order save failed: ' . $stmt->error]);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error while verifying payment/order.']);
}
