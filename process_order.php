<?php
// Suppress HTML error output — errors must not corrupt JSON responses
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Start output buffering to catch any stray output
ob_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    exit;
}

try {
    require_once __DIR__ . '/email_helper.php';
    require_once __DIR__ . '/order_items_helper.php';
    $servername = 'localhost';
    $username = 'root';
    $password = '';
    $dbname = 'trimurti_DB';

    $conn = new mysqli($servername, $username, $password);
    if ($conn->connect_error) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]);
        exit;
    }

    $conn->query("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $conn->select_db($dbname);

    // Check if orders table has the correct schema (order_id AND email columns)
    $hasOrderId = $conn->query("SHOW COLUMNS FROM orders LIKE 'order_id'");
    $hasEmail   = $conn->query("SHOW COLUMNS FROM orders LIKE 'email'");
    $needsRebuild = ($hasOrderId && $hasOrderId->num_rows === 0)
                 || ($hasEmail   && $hasEmail->num_rows   === 0);
    if ($needsRebuild) {
        // Old schema detected — drop and recreate with correct schema
        $conn->query("DROP TABLE IF EXISTS orders");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS orders (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id VARCHAR(20) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        material VARCHAR(200) NOT NULL,
        quantity VARCHAR(100) NOT NULL,
        address TEXT NOT NULL,
        payment_id VARCHAR(100),
        payment_status VARCHAR(50) DEFAULT 'Pending',
        status VARCHAR(50) DEFAULT 'Order Placed',
        tracking_stage INT(1) DEFAULT 0,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS contacts (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        message TEXT NOT NULL,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        $conn->close();
        exit;
    }

    $name = isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '';
    $address = isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '';
    $itemsJson = isset($_POST['items']) ? $_POST['items'] : '';

    if (!$name || !$address || !$itemsJson) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
        $conn->close();
        exit;
    }

    $items = json_decode($itemsJson, true);
    if (!is_array($items) || count($items) === 0) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Please add at least one item.']);
        $conn->close();
        exit;
    }

    $summaryData = tc_build_order_summary_from_items($items);
    $orderSummary = $summaryData['summary_items'];
    $totalAmount = $summaryData['total'];
    $materialStr = $summaryData['material_str'];
    $quantityStr = $summaryData['quantity_str'];
    if (count($orderSummary) === 0) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Please add valid order items.']);
        $conn->close();
        exit;
    }

    // Generate unique order ID
    $orderId = 'TRM-' . strtoupper(uniqid());

    $status = 'Order Placed';
    $trackingStage = 0;
    $email = isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '';
    $paymentId = isset($_POST['payment_id']) ? htmlspecialchars($_POST['payment_id']) : '';
    $paymentStatus = isset($_POST['payment_status']) ? htmlspecialchars($_POST['payment_status']) : 'Pending';

    $stmt = $conn->prepare('INSERT INTO orders (order_id, name, email, phone, material, quantity, address, payment_id, payment_status, status, tracking_stage) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        $conn->close();
        exit;
    }
    $stmt->bind_param('ssssssssssi', $orderId, $name, $email, $phone, $materialStr, $quantityStr, $address, $paymentId, $paymentStatus, $status, $trackingStage);

    ob_end_clean();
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
        $response = ['success' => true, 'order_id' => $orderId, 'message' => "Thank you, $name! Your order has been placed successfully. Your Order ID is: $orderId. Total: ₹" . number_format($totalAmount) . ". Delivery will be made to: $address"];
    } else {
        $response = ['success' => false, 'message' => 'Database error: ' . $stmt->error];
    }
    $stmt->close();
    $conn->close();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
} catch (Error $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
