<?php
// Include database connection
require_once 'db_connect (1).php';

// Set header to JSON
header('Content-Type: application/json');

// Initialize response array
$response = [
    'stats' => [],
    'properties' => [],
    'users' => [],
    'activity_logs' => []
];

// Fetch statistics
$stats = [];

// Total properties
$query = "SELECT COUNT(*) as total FROM properties";
$result = $conn->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $stats['total_properties'] = $row['total'];
}

// Total tenants
$query = "SELECT COUNT(*) as total FROM users WHERE user_type = 'tenant'";
$result = $conn->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $stats['total_tenants'] = $row['total'];
}

// Total lessors
$query = "SELECT COUNT(*) as total FROM users WHERE user_type = 'lessor'";
$result = $conn->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $stats['total_lessors'] = $row['total'];
}

// Pending approvals
$query = "SELECT COUNT(*) as total FROM properties WHERE status = 'Pending'";
$result = $conn->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $stats['pending_approvals'] = $row['total'];
}

// Total payments
$query = "SELECT SUM(amount) as total FROM payments WHERE status = 'Completed'";
$result = $conn->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $stats['total_payments'] = $row['total'] ? $row['total'] : 0;
}

// Total feedback
$query = "SELECT COUNT(*) as total FROM feedback";
$result = $conn->query($query);
if ($result) {
    $row = $result->fetch_assoc();
    $stats['total_feedback'] = $row['total'];
}

$response['stats'] = $stats;

// Fetch recent properties
$properties = [];
$query = "SELECT p.*, u.name as lessor_name 
          FROM properties p 
          JOIN users u ON p.lessor_id = u.user_id 
          ORDER BY p.created_at DESC 
          LIMIT 10";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Get property images
        $images = [];
        $img_query = "SELECT image_path FROM property_images WHERE property_id = " . $row['property_id'];
        $img_result = $conn->query($img_query);
        
        if ($img_result) {
            while ($img_row = $img_result->fetch_assoc()) {
                $images[] = $img_row['image_path'];
            }
        }
        
        $row['images'] = $images;
        $properties[] = $row;
    }
}

$response['properties'] = $properties;

// Fetch users
$users = [];
$query = "SELECT * FROM users ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

$response['users'] = $users;

// Fetch activity logs
$activity_logs = [];
$query = "SELECT al.*, u.name as user_name, u.user_type, p.name as property_name 
          FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.user_id 
          LEFT JOIN properties p ON al.property_id = p.property_id 
          ORDER BY al.timestamp DESC 
          LIMIT 50";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $activity_logs[] = $row;
    }
}

$response['activity_logs'] = $activity_logs;

// Return JSON response
echo json_encode($response);

// Close connection
$conn->close();
?> 