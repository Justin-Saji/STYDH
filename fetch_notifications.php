<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'db_connect.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['tenant_id']) && !isset($_SESSION['lessor_id'])) {
    // Return empty array if not logged in
    echo json_encode([]);
    exit;
}

// Get user ID and type
$user_id = isset($_SESSION['tenant_id']) ? $_SESSION['tenant_id'] : $_SESSION['lessor_id'];
$user_type = isset($_SESSION['tenant_id']) ? 'tenant' : 'lessor';

try {
    // Create database connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Query to get notifications for the user
    $sql = "SELECT * FROM notifications WHERE recipient_id = ? AND recipient_type = ? ORDER BY created_at DESC LIMIT 10";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("is", $user_id, $user_type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $notifications[] = [
                    'id' => $row['id'],
                    'message' => $row['message'],
                    'timestamp' => date('M d, Y h:i A', strtotime($row['created_at'])),
                    'is_read' => (bool)$row['is_read']
                ];
            }
        }
        
        echo json_encode($notifications);
    } else {
        throw new Exception("Failed to prepare statement: " . $conn->error);
    }
    
    // Close connection
    $conn->close();
    
} catch (Exception $e) {
    // Log the error
    error_log("Error fetching notifications: " . $e->getMessage());
    
    // Return empty array in case of error
    echo json_encode([]);
}
?>
