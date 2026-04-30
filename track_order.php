<?php
// Error reporting and output buffering for clean JSON
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ob_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    exit;
}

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

$conn->select_db($dbname);

$orderId = isset($_GET['order_id']) ? htmlspecialchars($_GET['order_id']) : '';

if (!$orderId) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Please provide an Order ID']);
    exit;
}

$stmt = $conn->prepare('SELECT order_id, name, material, quantity, address, status, tracking_stage FROM orders WHERE order_id = ?');
$stmt->bind_param('s', $orderId);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $response = ['success' => true, 'order' => $row];
} else {
    $response = ['success' => false, 'message' => 'Order not found. Please check your Order ID and try again.'];
}

$stmt->close();
$conn->close();
ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
echo json_encode($response);