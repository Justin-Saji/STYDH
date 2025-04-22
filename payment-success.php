<?php
require_once 'payments_db.php';

$payment_id = $_GET['payment_id'] ?? 0;
$installment = $_GET['installment'] ?? 0;
$completed = isset($_GET['completed']) && $_GET['completed'] === 'true';

$payment = null;
if ($payment_id > 0) {
    $payment = getPaymentDetails($payment_id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .success-container {
            max-width: 600px;
            margin: 100px auto;
            text-align: center;
            padding: 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            border-radius: 5px;
        }
        .success-icon {
            color: #28a745;
            font-size: 80px;
            margin-bottom: 20px;
        }
        .receipt-btn {
            background-color: #45C1DE;
            color: white;
            border: none;
        }
        .receipt-btn:hover {
            background-color: #3aa8c1;
            color: white;
        }
        .installment-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: left;
        }
        .next-payment {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
            </svg>
        </div>
        
        <?php if ($payment && $payment['payment_type'] == 'installment' && !$completed): ?>
            <h1 class="mb-4">Installment Payment Successful!</h1>
            <p class="mb-4">Your installment payment has been processed successfully.</p>
            
            <div class="installment-info">
                <h5>Payment Details</h5>
                <p class="mb-1">Property: <?php echo $payment['address']; ?></p>
                <p class="mb-1">Total Amount: ₹<?php echo number_format($payment['total_amount'], 2); ?></p>
                <p class="mb-1">Paid So Far: ₹<?php echo number_format($payment['total_amount'] - $payment['remaining_amount'], 2); ?></p>
                <p class="mb-1">Remaining Amount: ₹<?php echo number_format($payment['remaining_amount'], 2); ?></p>
                <p class="mb-0">Remaining Installments: <?php echo $payment['remaining_installments']; ?></p>
                
                <?php if ($payment['remaining_installments'] > 0): ?>
                    <p class="mb-0 mt-3">Next payment due on: <span class="next-payment"><?php echo date('F j, Y', strtotime($payment['next_due_date'])); ?></span></p>
                    <p class="mb-0"><small class="text-danger">Important: Your property listing will be removed if payment is not made by the due date.</small></p>
                <?php endif; ?>
            </div>
            
            <p class="mb-4">
                <?php if ($payment['remaining_installments'] > 0): ?>
                    <a href="payments.php?payment_id=<?php echo $payment_id; ?>&amount=<?php echo $payment['remaining_amount']; ?>&installment=2" class="btn btn-primary">Pay Next Installment</a>
                <?php endif; ?>
                <a href="index.html" class="btn btn-secondary ms-2">Return to Home</a>
            </p>
            
        <?php elseif ($completed || ($payment && $payment['remaining_installments'] == 0)): ?>
            <h1 class="mb-4">Payment Completed!</h1>
            <p class="mb-4">All payments have been completed successfully. Thank you for your payment.</p>
            
            <?php if ($payment): ?>
                <div class="installment-info">
                    <h5>Payment Details</h5>
                    <p class="mb-1">Property: <?php echo $payment['address']; ?></p>
                    <p class="mb-1">Total Amount: ₹<?php echo number_format($payment['total_amount'], 2); ?></p>
                    <p class="mb-1">Payment Type: <?php echo $payment['payment_type'] == 'full' ? 'Full Payment' : 'Installment Payment'; ?></p>
                    <p class="mb-0">Completed On: <?php echo date('F j, Y', strtotime($payment['last_payment_date'])); ?></p>
                </div>
            <?php endif; ?>
            
            <p class="mb-4">
                <a href="generate_receipt.php?payment_id=<?php echo $payment_id; ?>" class="btn receipt-btn">Download Receipt</a>
                <a href="index.html" class="btn btn-secondary ms-2">Return to Home</a>
            </p>
            
        <?php else: ?>
            <h1 class="mb-4">Payment Successful!</h1>
            <p class="mb-4">Your payment has been processed successfully. Thank you for your payment.</p>
            
            <?php if (isset($_GET['payment_id'])): ?>
                <div class="alert alert-success">Payment ID: <?php echo htmlspecialchars($_GET['payment_id']); ?></div>
            <?php endif; ?>
            
            <a href="index.html" class="btn btn-primary">Return to Home</a>
        <?php endif; ?>
    </div>
</body>
</html> 