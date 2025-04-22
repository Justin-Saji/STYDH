<?php
session_start();
require_once 'db_connect.php';

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    header('Location: login.php');
    exit();
}

// Function to format number in Indian currency style
function formatIndianCurrency($number) {
    $number = (int)$number;
    $str = (string)$number;
    $length = strlen($str);
    
    if ($length <= 3) {
        return $str;
    }
    
    $last_three = substr($str, -3);
    $remaining = substr($str, 0, -3);
    $remaining_length = strlen($remaining);
    
    $formatted = '';
    for ($i = 0; $i < $remaining_length; $i++) {
        if ($i > 0 && ($remaining_length - $i) % 2 == 0) {
            $formatted .= ',';
        }
        $formatted .= $remaining[$i];
    }
    
    return $formatted . ',' . $last_three;
}

// Fetch pending payments
$tenant_id = $_SESSION['tenant_id'];
$query = "SELECT pq.*, p.property_name, p.price, p.location, p.images
          FROM payment_queue pq 
          JOIN property p ON pq.property_id = p.property_id 
          WHERE pq.tenant_id = ? 
          AND (pq.status = 'pending' OR pq.status = 'partial')
          AND pq.remaining_amount > 0
          ORDER BY pq.next_due_date ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $tenant_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Queue - STYDH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .header {
            background: linear-gradient(135deg, #4098e0 0%, #3178c6 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .payment-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
            transition: transform 0.2s;
        }
        .payment-card:hover {
            transform: translateY(-5px);
        }
        .payment-card-header {
            background: #f8f9fa;
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        .payment-card-body {
            padding: 20px;
        }
        .payment-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .property-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .amount {
            font-size: 24px;
            color: #4098e0;
            font-weight: bold;
        }
        .due-date {
            color: #dc3545;
            font-weight: bold;
        }
        .continue-btn {
            background: #4098e0;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .continue-btn:hover {
            background: #357abd;
            color: white;
        }
        .back-button {
            text-decoration: none;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 20px;
            background: rgba(255,255,255,0.1);
            padding: 8px 15px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .back-button:hover {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        .empty-state i {
            font-size: 48px;
            color: #4098e0;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <a href="home.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
            <h1>Payment Queue</h1>
            <p>Continue your pending property payments</p>
        </div>
    </div>

    <div class="container">
        <?php if ($result->num_rows > 0): ?>
            <div class="row">
                <?php while ($payment = $result->fetch_assoc()): 
                    $images = json_decode($payment['images'], true);
                    $main_image = (!empty($images) && is_array($images)) ? $images[0] : 'images/default-property.jpg';
                ?>
                    <div class="col-md-6 mb-4">
                        <div class="payment-card">
                            <img src="<?php echo htmlspecialchars($main_image); ?>" 
                                 class="property-image" 
                                 alt="<?php echo htmlspecialchars($payment['property_name']); ?>">
                            
                            <div class="payment-card-header">
                                <h5 class="mb-0"><?php echo htmlspecialchars($payment['property_name']); ?></h5>
                                <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($payment['location']); ?></small>
                            </div>
                            
                            <div class="payment-card-body">
                                <div class="payment-info">
                                    <div>
                                        <p class="mb-1">Amount Due:</p>
                                        <div class="amount">₹<?php echo formatIndianCurrency($payment['remaining_amount']); ?></div>
                                    </div>
                                    <?php if ($payment['next_due_date']): ?>
                                        <div>
                                            <p class="mb-1">Due Date:</p>
                                            <div class="due-date">
                                                <?php echo date('d M Y', strtotime($payment['next_due_date'])); ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="payment-details mb-3">
                                    <p class="mb-1">
                                        <strong>Payment Type:</strong> 
                                        <?php echo ucfirst($payment['payment_type']); ?>
                                    </p>
                                    <?php if ($payment['payment_type'] == 'installment'): ?>
                                        <p class="mb-1">
                                            <strong>Installments Remaining:</strong>
                                            <?php echo $payment['remaining_installments']; ?> of <?php echo $payment['installment_count']; ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class="text-end">
                                    <a href="payments.php?property_id=<?php echo $payment['property_id']; ?>&continue_payment=true" 
                                       class="continue-btn">
                                        <i class="fas fa-arrow-right"></i> Continue Payment
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h2>No Pending Payments</h2>
                <p>You don't have any pending payments at the moment.</p>
                <a href="home.php" class="continue-btn mt-3">
                    Browse Properties
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 