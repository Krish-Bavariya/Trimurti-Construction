<?php
// Fix database table structure
header('Content-Type: text/html; charset=utf-8');

$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = 'trimurti_DB';

echo "<h2>Database Fix Script</h2>";

$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname`");
$conn->select_db($dbname);
echo "Database selected: $dbname<br>";

// Create orders table with correct schema
$conn->query("DROP TABLE IF EXISTS orders");

$conn->query("CREATE TABLE orders (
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

echo "Orders table created successfully!<br>";

// Create contacts table
$conn->query("DROP TABLE IF EXISTS contacts");
$conn->query("CREATE TABLE contacts (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Contacts table created successfully!<br>";

$conn->close();

echo "<h3 style='color:green;'>Database fixed! Now try placing an order.</h3>";
echo "<p><a href='order.html'>Go to Order Page</a></p>";