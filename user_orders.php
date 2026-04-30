<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

session_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/order_items_helper.php';

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login first.']);
    exit;
}

$userEmail = (string)$_SESSION['user_email'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $method === 'GET'
    ? (isset($_GET['action']) ? trim($_GET['action']) : 'list')
    : (isset($_POST['action']) ? trim($_POST['action']) : '');

$conn = db_connect(true);
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

function tc_can_edit_order($orderRow)
{
    $stage = intval($orderRow['tracking_stage']);
    $status = strtolower((string)$orderRow['status']);
    if ($status === 'cancelled') {
        return false;
    }
    // Editable only before "Out for Delivery" and "Delivered"
    return $stage < 3;
}

function tc_material_catalog()
{
    return [
        'cement' => ['name' => 'Cement', 'price' => 380],
        'sand' => ['name' => 'Sand', 'price' => 60],
        'wash_sand' => ['name' => 'Wash Sand', 'price' => 80],
        'bricks' => ['name' => 'Bricks', 'price' => 8],
        'gravel' => ['name' => 'Gravel', 'price' => 50],
    ];
}

function tc_parse_legacy_items_from_material($materialStr)
{
    $materialStr = (string)$materialStr;
    $items = [];
    if ($materialStr === '') {
        return $items;
    }

    $pattern = '/([^,]+?)\s+x(\d+)\s+\(₹([\d,]+(?:\.\d+)?)\)/u';
    if (preg_match_all($pattern, $materialStr, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $idx => $m) {
            $name = trim($m[1]);
            $qty = intval($m[2]);
            $lineTotal = floatval(str_replace(',', '', $m[3]));
            $unit = $qty > 0 ? $lineTotal / $qty : 0;
            $items[] = [
                'id' => 'legacy_' . $idx,
                'material' => $name,
                'item_name' => $name,
                'unit_price' => number_format($unit, 2, '.', ''),
                'quantity' => $qty,
                'line_total' => number_format($lineTotal, 2, '.', '')
            ];
        }
    }

    return $items;
}

function tc_backfill_order_items_from_legacy($conn, $orderId, $materialStr)
{
    $parsed = tc_parse_legacy_items_from_material($materialStr);
    if (count($parsed) === 0) {
        return [];
    }

    $insertStmt = $conn->prepare('INSERT INTO order_items (order_id, material, item_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$insertStmt) {
        return [];
    }

    foreach ($parsed as $row) {
        $material = (string)$row['material'];
        $name = (string)$row['item_name'];
        $price = floatval($row['unit_price']);
        $qty = intval($row['quantity']);
        $lineTotal = floatval($row['line_total']);
        $insertStmt->bind_param('sssdid', $orderId, $material, $name, $price, $qty, $lineTotal);
        $insertStmt->execute();
    }
    $insertStmt->close();

    return tc_get_order_items($conn, $orderId);
}

if ($action === 'list') {
    $stmt = $conn->prepare('SELECT order_id, name, email, phone, material, quantity, address, payment_status, status, tracking_stage, submitted_at FROM orders WHERE email = ? ORDER BY submitted_at DESC');
    $stmt->bind_param('s', $userEmail);
    $stmt->execute();
    $res = $stmt->get_result();
    $orders = [];
    while ($row = $res->fetch_assoc()) {
        $items = tc_get_order_items($conn, $row['order_id']);
        $isLegacyItems = false;
        if (count($items) === 0) {
            // Auto-migrate this user's old order format into editable item rows.
            $items = tc_backfill_order_items_from_legacy($conn, $row['order_id'], $row['material']);
            if (count($items) === 0) {
                $items = tc_parse_legacy_items_from_material($row['material']);
                $isLegacyItems = true;
            }
        }
        $row['items'] = $items;
        $row['legacy_items'] = $isLegacyItems;
        $row['can_edit'] = tc_can_edit_order($row) && !$isLegacyItems;
        $orders[] = $row;
    }
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => true, 'orders' => $orders]);
    exit;
}

if ($method !== 'POST') {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if ($action === 'cancel') {
    $orderId = isset($_POST['order_id']) ? trim($_POST['order_id']) : '';
    if ($orderId === '') {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Missing order_id.']);
        exit;
    }

    $checkStmt = $conn->prepare('SELECT order_id, status, tracking_stage FROM orders WHERE order_id = ? AND email = ? LIMIT 1');
    $checkStmt->bind_param('ss', $orderId, $userEmail);
    $checkStmt->execute();
    $row = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if (!$row) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    if (!tc_can_edit_order($row)) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Order can no longer be cancelled.']);
        exit;
    }

    $newStatus = 'Cancelled';
    $stage = 0;
    $updateStmt = $conn->prepare('UPDATE orders SET status = ?, tracking_stage = ? WHERE order_id = ? AND email = ?');
    $updateStmt->bind_param('siss', $newStatus, $stage, $orderId, $userEmail);
    $ok = $updateStmt->execute();
    $updateStmt->close();
    $conn->close();

    echo json_encode(['success' => $ok, 'message' => $ok ? 'Order cancelled successfully.' : 'Failed to cancel order.']);
    exit;
}

if ($action === 'update_items') {
    $orderId = isset($_POST['order_id']) ? trim($_POST['order_id']) : '';
    $itemsJson = isset($_POST['items']) ? $_POST['items'] : '';
    $items = json_decode($itemsJson, true);

    if ($orderId === '' || !is_array($items) || count($items) === 0) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Invalid order update payload.']);
        exit;
    }

    $checkStmt = $conn->prepare('SELECT order_id, status, tracking_stage FROM orders WHERE order_id = ? AND email = ? LIMIT 1');
    $checkStmt->bind_param('ss', $orderId, $userEmail);
    $checkStmt->execute();
    $orderRow = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    if (!$orderRow) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }
    if (!tc_can_edit_order($orderRow)) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Order can no longer be edited.']);
        exit;
    }

    // Load current items.
    $currentItems = tc_get_order_items($conn, $orderId);
    $currentById = [];
    foreach ($currentItems as $ci) {
        $currentById[(string)$ci['id']] = $ci;
    }

    $catalog = tc_material_catalog();
    $updated = [];
    $incomingExistingIds = [];
    foreach ($items as $item) {
        $id = isset($item['id']) ? (string)$item['id'] : '';
        $qty = isset($item['quantity']) ? intval($item['quantity']) : 0;
        if ($qty <= 0) {
            continue;
        }

        // Existing row update
        if ($id !== '' && isset($currentById[$id])) {
            $incomingExistingIds[] = (string)$id;
            $base = $currentById[$id];
            $price = floatval($base['unit_price']);
            $lineTotal = $price * $qty;
            $updated[] = [
                'id' => intval($id),
                'material' => (string)$base['material'],
                'name' => (string)$base['item_name'],
                'price' => $price,
                'quantity' => $qty,
                'line_total' => $lineTotal,
                'is_new' => false
            ];
            continue;
        }

        // New row insertion by material key
        $material = isset($item['material']) ? trim((string)$item['material']) : '';
        if ($material === '' || !isset($catalog[$material])) {
            continue;
        }
        $price = floatval($catalog[$material]['price']);
        $name = (string)$catalog[$material]['name'];
        $lineTotal = $price * $qty;
        $updated[] = [
            'id' => 0,
            'material' => $material,
            'name' => $name,
            'price' => $price,
            'quantity' => $qty,
            'line_total' => $lineTotal,
            'is_new' => true
        ];
    }

    if (count($updated) === 0) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'No valid item quantities provided.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        // Delete removed existing rows
        foreach ($currentItems as $ci) {
            $cid = (string)$ci['id'];
            if (!in_array($cid, $incomingExistingIds, true)) {
                $deleteStmt = $conn->prepare('DELETE FROM order_items WHERE id = ? AND order_id = ?');
                $idInt = intval($cid);
                $deleteStmt->bind_param('is', $idInt, $orderId);
                if (!$deleteStmt->execute()) {
                    $deleteStmt->close();
                    throw new Exception('Item delete failed.');
                }
                $deleteStmt->close();
            }
        }

        $updateStmt = $conn->prepare('UPDATE order_items SET quantity = ?, line_total = ? WHERE id = ? AND order_id = ?');
        $insertStmt = $conn->prepare('INSERT INTO order_items (order_id, material, item_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');

        foreach ($updated as $row) {
            $q = intval($row['quantity']);
            $lineTotal = floatval($row['line_total']);
            if ($row['is_new']) {
                $material = (string)$row['material'];
                $name = (string)$row['name'];
                $price = floatval($row['price']);
                $insertStmt->bind_param('sssdid', $orderId, $material, $name, $price, $q, $lineTotal);
                if (!$insertStmt->execute()) {
                    throw new Exception('Item insert failed.');
                }
            } else {
                $id = intval($row['id']);
                $updateStmt->bind_param('idis', $q, $lineTotal, $id, $orderId);
                if (!$updateStmt->execute()) {
                    throw new Exception('Item update failed.');
                }
            }
        }
        $updateStmt->close();
        $insertStmt->close();

        $summaryData = tc_build_order_summary_from_items($updated);
        $materialStr = $summaryData['material_str'];
        $quantityStr = $summaryData['quantity_str'];

        $orderStmt = $conn->prepare('UPDATE orders SET material = ?, quantity = ? WHERE order_id = ? AND email = ?');
        $orderStmt->bind_param('ssss', $materialStr, $quantityStr, $orderId, $userEmail);
        if (!$orderStmt->execute()) {
            $orderStmt->close();
            throw new Exception('Order summary update failed.');
        }
        $orderStmt->close();

        $conn->commit();
        $conn->close();
        echo json_encode(['success' => true, 'message' => 'Order quantities updated successfully.']);
    } catch (Exception $e) {
        $conn->rollback();
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Update failed.']);
    }
    exit;
}

$conn->close();
echo json_encode(['success' => false, 'message' => 'Invalid action.']);

