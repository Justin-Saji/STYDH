<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in as tenant
if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login as a tenant']);
    exit;
}

// Get the POST data
$property_id = isset($_POST['property_id']) ? intval($_POST['property_id']) : 0;
$tenant_id = $_SESSION['tenant_id'];

if ($property_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid property ID']);
    exit;
}

try {
    // Check if property is already in favorites
    $check_query = "SELECT favourite_id FROM favourites WHERE tenant_id = ? AND lessor_property_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ii", $tenant_id, $property_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Property already in favorites']);
        exit;
    }

    // Add to favorites
    $insert_query = "INSERT INTO favourites (tenant_id, lessor_property_id, added_at) VALUES (?, ?, NOW())";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("ii", $tenant_id, $property_id);
    
    if ($insert_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Property added to favorites']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error adding property to favorites']);
    }

} catch (Exception $e) {
    error_log("Error in add_to_favourites.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error processing request']);
}

$conn->close();
?>