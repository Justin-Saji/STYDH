<?php
session_start();
require_once 'db_connect.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => ''
];

// Check if user is logged in as a tenant
if (!isset($_SESSION['tenant_id'])) {
    $response['message'] = 'User not logged in as tenant';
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
$property_id = intval($_POST['property_id']);

try {
    // Insert into property_views table
    $stmt = $conn->prepare("INSERT INTO property_views (tenant_id, property_id, viewed_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("ii", $tenant_id, $property_id);
    $stmt->execute();
    $stmt->close();
    
    // Update property's last viewed time
    $stmt = $conn->prepare("UPDATE property SET viewed_at = NOW() WHERE property_id = ?");
    $stmt->bind_param("i", $property_id);
    $stmt->execute();
    $stmt->close();
    
    $response['success'] = true;
    $response['message'] = 'Property view recorded successfully';
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

// Close database connection
if (isset($conn)) {
    $conn->close();
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
