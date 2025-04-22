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

// Check if it's a POST request and user_id is set
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Get user type
        $query = "SELECT user_type FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
        $user_type = $user['user_type'];
        
        // Delete based on user type
        if ($user_type === 'lessor') {
            // Delete lessor's properties and related data
            $query = "SELECT property_id FROM properties WHERE lessor_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $property_id = $row['property_id'];
                
                // Delete property images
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
                
                // Delete the property
                $query = "DELETE FROM properties WHERE property_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("i", $property_id);
                $stmt->execute();
            }
        } else if ($user_type === 'tenant') {
            // Delete tenant's bookings
            $query = "DELETE FROM bookings WHERE tenant_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            // Delete tenant's reviews
            $query = "DELETE FROM reviews WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            // Delete tenant's feedback
            $query = "DELETE FROM feedback WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        }
        
        // Delete user's activity logs
        $query = "DELETE FROM activity_logs WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Finally, delete the user
        $query = "DELETE FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Log the activity
        $admin_id = 1; // Assuming admin ID is 1, adjust as needed
        $activity = "User ID: $user_id ($user_type) deleted";
        $query = "INSERT INTO activity_logs (user_id, activity, timestamp) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $admin_id, $activity);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        $response['success'] = true;
        $response['message'] = 'User deleted successfully';
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $response['message'] = 'Error deleting user: ' . $e->getMessage();
    }
}

// Return JSON response
echo json_encode($response);

// Close connection
$conn->close();
?> 