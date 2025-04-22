<?php
// Database connection
function getDbConnection() {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "straight_to_your_dream_home";  // Changed from 'stydh' to 'straight_to_your_dream_home'
    
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Create payment record
function createPayment($tenant_id, $property_id, $total_amount, $payment_type, $installment_count = 2, $days_between_installments = 30) {
    $conn = getDbConnection();
    
    // First verify that the tenant and property exist
    $check_sql = "SELECT t.tenant_id, p.property_id 
                  FROM tenant t, property p 
                  WHERE t.tenant_id = ? AND p.property_id = ?";
    
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $tenant_id, $property_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        $check_stmt->close();
        $conn->close();
        throw new Exception("Invalid tenant_id or property_id");
    }
    
    // Insert the payment record
    $sql = "INSERT INTO payment_queue (tenant_id, property_id, total_amount, payment_type, installment_count, 
            remaining_installments, remaining_amount, created_at, next_due_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY))";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iidsiidi", 
        $tenant_id, 
        $property_id, 
        $total_amount, 
        $payment_type, 
        $installment_count, 
        $installment_count, 
        $total_amount,
        $days_between_installments
    );
    
    $result = $stmt->execute();
    $payment_id = $result ? $conn->insert_id : 0;
    
    $stmt->close();
    $conn->close();
    
    return $payment_id;
}

// Record an installment payment
function recordInstallmentPayment($payment_id, $amount, $transaction_id) {
    $conn = getDbConnection();
    
    // Get current payment details
    $sql = "SELECT * FROM payment_queue WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $payment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->close();
        return false;
    }
    
    $payment = $result->fetch_assoc();
    
    // Calculate new values
    $remaining_installments = $payment['remaining_installments'] - 1;
    $remaining_amount = $payment['remaining_amount'] - $amount;
    
    // Update payment record
    $sql = "UPDATE payment_queue SET 
            remaining_installments = ?, 
            remaining_amount = ?,
            last_payment_date = NOW(),
            next_due_date = " . ($remaining_installments > 0 ? "DATE_ADD(NOW(), INTERVAL ? DAY)" : "NULL") . "
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($remaining_installments > 0) {
        $days_between_installments = 30; // Default or you can get this from the payment record
        $stmt->bind_param("idii", 
            $remaining_installments, 
            $remaining_amount,
            $days_between_installments,
            $payment_id
        );
    } else {
        $stmt->bind_param("idi", 
            $remaining_installments, 
            $remaining_amount,
            $payment_id
        );
    }
    
    $result = $stmt->execute();
    
    // Record the installment
    $sql = "INSERT INTO payment_installments (payment_id, amount, transaction_id, paid_at) 
            VALUES (?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ids", 
        $payment_id, 
        $amount, 
        $transaction_id
    );
    
    $stmt->execute();
    $installment_id = $conn->insert_id;
    
    $stmt->close();
    $conn->close();
    
    return ['success' => $result, 'installment_id' => $installment_id];
}

// Get payment details
function getPaymentDetails($payment_id) {
    $conn = getDbConnection();
    
    // Get payment info
    $sql = "SELECT p.*, t.name as tenant_name, t.email as tenant_email, pr.address 
            FROM payment_queue p 
            JOIN tenants t ON p.tenant_id = t.id 
            JOIN properties pr ON p.property_id = pr.id 
            WHERE p.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $payment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->close();
        return false;
    }
    
    $payment = $result->fetch_assoc();
    
    // Get installments
    $sql = "SELECT * FROM payment_installments WHERE payment_id = ? ORDER BY paid_at";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $payment_id);
    $stmt->execute();
    $installments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $payment['installments'] = $installments;
    
    $stmt->close();
    $conn->close();
    
    return $payment;
}

// Check for expired payments and mark properties for deletion
function checkExpiredPayments() {
    $conn = getDbConnection();
    
    // Find payments that are past due
    $sql = "SELECT * FROM payment_queue 
            WHERE remaining_installments > 0 
            AND next_due_date < NOW()";
    
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Mark property for deletion or take appropriate action
            $property_id = $row['property_id'];
            $sql = "UPDATE properties SET status = 'pending_deletion' WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $property_id);
            $stmt->execute();
            $stmt->close();
            
            // Update payment status
            $sql = "UPDATE payments SET status = 'expired' WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $row['id']);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    $conn->close();
}

// Generate receipt data
function generateReceiptData($payment_id) {
    $payment = getPaymentDetails($payment_id);
    
    if (!$payment || $payment['remaining_installments'] > 0) {
        return false;
    }
    
    return [
        'payment_id' => $payment_id,
        'tenant_name' => $payment['tenant_name'],
        'tenant_email' => $payment['tenant_email'],
        'property_address' => $payment['address'],
        'total_amount' => $payment['total_amount'],
        'payment_type' => $payment['payment_type'],
        'installments' => $payment['installments'],
        'completed_date' => $payment['last_payment_date']
    ];
} 