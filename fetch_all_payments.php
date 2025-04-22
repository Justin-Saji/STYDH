<?php
session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    // Query to get all payments with detailed information
    $query = "SELECT 
                pq.id,
                pq.total_amount,
                pq.remaining_amount,
                pq.payment_type,
                pq.status,
                pq.created_at,
                pq.last_payment_date,
                p.property_name,
                t.full_name as tenant_name,
                COALESCE(SUM(ph.amount_paid), 0) as amount_paid
            FROM payment_queue pq
            JOIN property p ON pq.property_id = p.property_id
            JOIN tenant t ON pq.tenant_id = t.tenant_id
            LEFT JOIN payment_history ph ON pq.id = ph.payment_queue_id
            GROUP BY pq.id
            ORDER BY pq.last_payment_date DESC";

    $result = $conn->query($query);
    $payments = [];

    while ($row = $result->fetch_assoc()) {
        $payments[] = [
            'tenant_name' => $row['tenant_name'],
            'property_name' => $row['property_name'],
            'amount' => $row['amount_paid'],
            'total_amount' => $row['total_amount'],
            'remaining_amount' => $row['remaining_amount'],
            'payment_type' => $row['payment_type'],
            'payment_date' => $row['last_payment_date'],
            'status' => ucfirst($row['status'])
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($payments);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}
?> 