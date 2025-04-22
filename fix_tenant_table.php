<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Drop the existing tenant table
$drop_table = "DROP TABLE IF EXISTS tenant";
if (!$conn->query($drop_table)) {
    die("Error dropping table: " . $conn->error);
}

// First, let's check the current table structure
$check_table = "SHOW CREATE TABLE tenant";
$result = $conn->query($check_table);
if ($result) {
    $row = $result->fetch_assoc();
    echo "Current table structure:\n";
    echo $row['Create Table'] . "\n\n";
}

// Create the tenant table with proper structure
$create_table = "CREATE TABLE tenant (
    tenant_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone_no VARCHAR(15),
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($create_table)) {
    echo "Table structure fixed successfully!";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
