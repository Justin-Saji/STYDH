<?php
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");

// Get all overdue payments
$stmt = $conn->prepare("SELECT * FROM payments 
    WHERE status = 'partial' 
    AND next_due_date < CURDATE()");
$stmt->execute();
$overdue_payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($overdue_payments as $payment) {
    // Delete the property booking
    $stmt = $conn->prepare("UPDATE property 
        SET status = 'available' 
        WHERE property_id = ?");
    $stmt->bind_param("i", $payment['property_id']);
    $stmt->execute();
    
    // Update payment status to 'cancelled'
    $stmt = $conn->prepare("UPDATE payments 
        SET status = 'cancelled' 
        WHERE payment_id = ?");
    $stmt->bind_param("i", $payment['payment_id']);
    $stmt->execute();
}

$stmt->close();
$conn->close();