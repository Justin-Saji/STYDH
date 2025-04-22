<?php
session_start();
require_once 'db_connect.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => 'An error occurred'
];

// Check if the user is logged in as a tenant
if (!isset($_SESSION['tenant_id'])) {
    $response['message'] = 'Please login as a tenant to manage payment queue';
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

// Delete from payment_queue
$delete_query = "DELETE FROM payment_queue WHERE tenant_id = ? AND property_id = ?";
$delete_stmt = $conn->prepare($delete_query);
$delete_stmt->bind_param("ii", $tenant_id, $property_id);

if ($delete_stmt->execute()) {
    if ($delete_stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = 'Property removed from payment queue successfully';
    } else {
        $response['message'] = 'Property was not in your payment queue';
        $response['success'] = true; // Still consider it a success
    }
} else {
    $response['message'] = 'Error removing from payment queue: ' . $conn->error;
}

echo json_encode($response);
$conn->close();
?> 