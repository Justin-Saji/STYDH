<?php
// Include database connection
require_once 'db_connect (1).php';

// Set header to JSON
header('Content-Type: application/json');

// Initialize response array
$response = [
    'success' => false,
    'message' => 'Invalid request'
];

// Check if it's a POST request and property_id is set
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $property_id = intval($_POST['property_id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete property images first
        $query = "DELETE FROM property_images WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Delete property amenities
        $query = "DELETE FROM property_amenities WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Delete property reviews
        $query = "DELETE FROM reviews WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Delete property bookings
        $query = "DELETE FROM bookings WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Delete property payments
        $query = "DELETE FROM payments WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Delete property feedback
        $query = "DELETE FROM feedback WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Finally, delete the property
        $query = "DELETE FROM properties WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $property_id);
        $stmt->execute();
        
        // Log the activity
        $admin_id = 1; // Assuming admin ID is 1, adjust as needed
        $activity = "Property ID: $property_id deleted";
        $query = "INSERT INTO activity_logs (user_id, activity, timestamp) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $admin_id, $activity);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        $response['success'] = true;
        $response['message'] = 'Property deleted successfully';
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $response['message'] = 'Error deleting property: ' . $e->getMessage();
    }
}

// Return JSON response
echo json_encode($response);

// Close connection
$conn->close();
?> 