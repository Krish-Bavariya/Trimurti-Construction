<?php

function db_connect($ensureSchema = true)
{
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $dbName = 'trimurti_DB';

    mysqli_report(MYSQLI_REPORT_OFF);
    try {
        $conn = new mysqli($host, $user, $pass);
    } catch (Throwable $e) {
        return null;
    }
    if (!$conn || $conn->connect_error) {
        return null;
    }

    if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$dbName`")) {
        $conn->close();
        return null;
    }

    if (!$conn->select_db($dbName)) {
        $conn->close();
        return null;
    }

    if ($ensureSchema) {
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

        $conn->query("CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            phone VARCHAR(20),
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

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

    return $conn;
}
