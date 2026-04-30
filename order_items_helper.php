<?php

function tc_ensure_order_items_table($conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS order_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id VARCHAR(20) NOT NULL,
        material VARCHAR(100) NOT NULL,
        item_name VARCHAR(120) NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
        quantity INT NOT NULL DEFAULT 1,
        line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_order_id (order_id)
    )");
}

function tc_build_order_summary_from_items($items)
{
    $orderSummary = [];
    $totalAmount = 0;

    foreach ($items as $item) {
        $material = isset($item['material']) ? htmlspecialchars((string)$item['material']) : 'item';
        $name = isset($item['name']) ? htmlspecialchars((string)$item['name']) : $material;
        $quantity = isset($item['quantity']) ? intval($item['quantity']) : 0;
        $price = isset($item['price']) ? floatval($item['price']) : 0;
        if ($quantity <= 0 || $price < 0) {
            continue;
        }
        $itemTotal = $price * $quantity;
        $totalAmount += $itemTotal;
        $orderSummary[] = [
            'material' => $material,
            'name' => $name,
            'quantity' => $quantity,
            'price' => $price,
            'line_total' => $itemTotal,
            'line_text' => $material . ' x' . $quantity . ' (₹' . number_format($itemTotal, 2) . ')'
        ];
    }

    return [
        'summary_items' => $orderSummary,
        'total' => $totalAmount,
        'material_str' => implode(', ', array_map(function ($x) {
            return $x['line_text'];
        }, $orderSummary)),
        'quantity_str' => 'Total: ₹' . number_format($totalAmount, 2)
    ];
}

function tc_insert_order_items($conn, $orderId, $summaryItems)
{
    tc_ensure_order_items_table($conn);
    $stmt = $conn->prepare('INSERT INTO order_items (order_id, material, item_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return false;
    }

    foreach ($summaryItems as $row) {
        $material = (string)$row['material'];
        $name = (string)$row['name'];
        $price = floatval($row['price']);
        $quantity = intval($row['quantity']);
        $lineTotal = floatval($row['line_total']);
        $stmt->bind_param('sssdid', $orderId, $material, $name, $price, $quantity, $lineTotal);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
    }

    $stmt->close();
    return true;
}

function tc_get_order_items($conn, $orderId)
{
    tc_ensure_order_items_table($conn);
    $stmt = $conn->prepare('SELECT id, material, item_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id ASC');
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('s', $orderId);
    $stmt->execute();
    $res = $stmt->get_result();
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();
    return $items;
}

