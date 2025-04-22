<?php
session_start();
require_once 'db_connect.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => 'An error occurred',
    'redirect_url' => null
];

// Check if the user is logged in as a tenant
if (!isset($_SESSION['tenant_id'])) {
    $response['message'] = 'Please login as a tenant to add properties to payment';
    echo json_encode($response);
    exit;
}

// Check if property_id is provided
if (!isset($_POST['property_id']) || empty($_POST['property_id'])) {
    $response['message'] = 'Property ID is required';
    echo json_encode($response);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$property_id = $_POST['property_id'];

// Check if the payment table exists, if not create it
$table_check_query = "SHOW TABLES LIKE 'payment_queue'";
$table_exists = $conn->query($table_check_query)->num_rows > 0;

if (!$table_exists) {
    // Create the payment_queue table if it doesn't exist
    $create_table_query = "CREATE TABLE payment_queue (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT(11) NOT NULL,
        property_id INT(11) NOT NULL,
        status VARCHAR(50) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (tenant_id) REFERENCES tenant(tenant_id) ON DELETE CASCADE
    )";
    
    if (!$conn->query($create_table_query)) {
        $response['message'] = 'Error creating payment queue table: ' . $conn->error;
        echo json_encode($response);
        exit;
    }
}

// Check if this property is already in the tenant's payment queue
$check_query = "SELECT id FROM payment_queue WHERE tenant_id = ? AND property_id = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("ii", $tenant_id, $property_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    $response['success'] = true;
    $response['message'] = 'This property is already in your payment queue';
    $response['redirect_url'] = "payments.php?property_id=" . $property_id;
    echo json_encode($response);
    exit;
}

// Insert into payment_queue
$insert_query = "INSERT INTO payment_queue (tenant_id, property_id) VALUES (?, ?)";
$insert_stmt = $conn->prepare($insert_query);
$insert_stmt->bind_param("ii", $tenant_id, $property_id);

if ($insert_stmt->execute()) {
    $response['success'] = true;
    $response['message'] = 'Property added to payment queue successfully';
    $response['redirect_url'] = "payments.php?property_id=" . $property_id;
} else {
    $response['message'] = 'Error adding to payment queue: ' . $conn->error;
}

echo json_encode($response);
$conn->close();
?> 