<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

try {
    $tenant_id = $_SESSION['tenant_id'];
    
    // Query to get pending payments
    $query = "SELECT pq.*, p.property_name, p.price 
              FROM payment_queue pq 
              JOIN property p ON pq.property_id = p.property_id 
              WHERE pq.tenant_id = ? 
              AND (pq.status = 'pending' OR pq.status = 'partial')
              AND pq.remaining_amount > 0";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $tenant_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $pending_payments = [];
    while ($row = $result->fetch_assoc()) {
        $pending_payments[] = [
            'property_name' => $row['property_name'],
            'remaining_amount' => $row['remaining_amount'],
            'next_due_date' => $row['next_due_date'],
            'payment_type' => $row['payment_type'],
            'property_id' => $row['property_id']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'pending_payments' => $pending_payments
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?> 