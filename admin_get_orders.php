<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once __DIR__ . '/db.php';

$conn = db_connect(true);
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = isset($_POST['order_id']) ? trim($_POST['order_id']) : '';
    $trackingStage = isset($_POST['tracking_stage']) ? intval($_POST['tracking_stage']) : -1;
    $statuses = array('Order Placed', 'Processing', 'Shipped', 'Out for Delivery', 'Delivered');

    if ($orderId === '' || !isset($statuses[$trackingStage])) {
        echo json_encode(array('success' => false, 'message' => 'Invalid order data'));
        $conn->close();
        exit;
    }

    $status = $statuses[$trackingStage];
    $stmt = $conn->prepare('UPDATE orders SET tracking_stage = ?, status = ? WHERE order_id = ?');
    if (!$stmt) {
        echo json_encode(array('success' => false, 'message' => 'Failed to prepare update query'));
        $conn->close();
        exit;
    }

    $stmt->bind_param('iss', $trackingStage, $status, $orderId);
    $ok = $stmt->execute();
    $stmt->close();

    echo json_encode(array(
        'success' => $ok,
        'message' => $ok ? 'Order status updated' : 'Database error while updating order'
    ));
    $conn->close();
    exit;
}

$result = $conn->query('SELECT * FROM orders ORDER BY submitted_at DESC');
if (!$result) {
    echo json_encode(array('success' => false, 'message' => 'Failed to fetch orders'));
    $conn->close();
    exit;
}

$orders = array();
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

echo json_encode(array('success' => true, 'orders' => $orders));
$conn->close();