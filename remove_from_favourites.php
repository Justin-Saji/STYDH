<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in as tenant
if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login as a tenant']);
    exit;
}

// Get the JSON POST data
$data = json_decode(file_get_contents('php://input'), true);
$favourite_id = isset($data['favourite_id']) ? intval($data['favourite_id']) : 0;
$tenant_id = $_SESSION['tenant_id'];

if ($favourite_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid favorite ID']);
    exit;
}

try {
    // Delete from favorites
    $delete_query = "DELETE FROM favourites WHERE favourite_id = ? AND tenant_id = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("ii", $favourite_id, $tenant_id);
    
    if ($delete_stmt->execute()) {
        if ($delete_stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Property removed from favorites']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Property not found in favorites']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error removing property from favorites']);
    }

} catch (Exception $e) {
    error_log("Error in remove_from_favourites.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error processing request']);
}

$conn->close();
?> 