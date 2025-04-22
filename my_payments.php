<?php
session_start();
require_once 'db_connect.php';

// Redirect if not logged in as tenant
if (!isset($_SESSION['tenant_id'])) {
    header("Location: login.php");
    exit;
}

$tenant_id = $_SESSION['tenant_id'];

// Fetch tenant information
$tenant_query = "SELECT * FROM tenant WHERE tenant_id = ?";
$tenant_stmt = $conn->prepare($tenant_query);
$tenant_stmt->bind_param("i", $tenant_id);
$tenant_stmt->execute();
$tenant_result = $tenant_stmt->get_result();
$tenant = $tenant_result->fetch_assoc();

// Fetch payment queue properties
$payments_query = "
    SELECT p.*, l.name as lessor_name, pq.status as payment_status, DATEDIFF(CURRENT_DATE, p.date_added) as days_added
    FROM payment_queue pq
    JOIN property p ON pq.property_id = p.property_id
    JOIN lessor l ON p.lessor_id = l.lessor_id
    WHERE pq.tenant_id = ?
    ORDER BY pq.created_at DESC
";
$payments_stmt = $conn->prepare($payments_query);
$payments_stmt->bind_param("i", $tenant_id);
$payments_stmt->execute();
$payments_result = $payments_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payment Queue - STYDH</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .property-box {
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.3s;
            position: relative;
        }
        
        .property-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .property-image {
            height: 200px;
            background-size: cover;
            background-position: center;
        }
        
        .property-info {
            padding: 15px;
        }
        
        .property-price {
            font-size: 1.25rem;
            font-weight: bold;
            color: #4CAF50;
        }
        
        .property-address {
            color: #666;
            margin-bottom: 10px;
        }
        
        .property-meta {
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #eee;
            padding-top: 10px;
            margin-top: 10px;
            color: #666;
        }
        
        .property-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 15px;
            background-color: #f9f9f9;
        }
        
        .property-actions .btn {
            padding: 8px 12px;
            font-size: 0.875rem;
            width: 100%;
        }
        
        .property-actions .btn-primary {
            background-color: #007bff;
            font-weight: bold;
        }
        
        .property-actions .btn-danger {
            background-color: #dc3545;
        }
        
        .new-listing-banner {
            position: absolute;
            top: 20px;
            right: -35px;
            background: #ff5252;
            color: white;
            padding: 5px 40px;
            transform: rotate(45deg);
            font-size: 12px;
            font-weight: bold;
            z-index: 1;
        }
        
        .payment-status {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            z-index: 2;
        }
        
        .payment-status.pending {
            background: #ff9800;
            color: white;
        }
        
        .payment-status.approved {
            background: #4CAF50;
            color: white;
        }
        
        .payment-status.rejected {
            background: #f44336;
            color: white;
        }
        
        .no-payments {
            text-align: center;
            padding: 50px;
            background: #f9f9f9;
            border-radius: 8px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <h2>My Payment Queue</h2>
                
                <?php if ($payments_result && $payments_result->num_rows > 0): ?>
                    <div class="property-grid">
                        <?php while ($property = $payments_result->fetch_assoc()): ?>
                            <div class="property-box">
                                <?php if ($property['days_added'] <= 7): ?>
                                    <div class="new-listing-banner">NEW LISTING</div>
                                <?php endif; ?>
                                
                                <div class="payment-status <?php echo $property['payment_status']; ?>">
                                    <?php echo ucfirst($property['payment_status']); ?>
                                </div>
                                
                                <div class="property-image" style="background-image: url('uploads/<?php echo $property['image']; ?>')"></div>
                                
                                <div class="property-info">
                                    <div class="property-price">₹<?php echo number_format($property['price']); ?></div>
                                    <div class="property-address"><?php echo $property['location']; ?></div>
                                    <div class="property-description"><?php echo substr($property['description'], 0, 100); ?>...</div>
                                    
                                    <div class="property-meta">
                                        <span><i class="fas fa-home"></i> <?php echo $property['property_type'] ?? $property['type'] ?? 'Unknown'; ?></span>
                                        <span><i class="fas fa-user"></i> <?php echo $property['lessor_name']; ?></span>
                                    </div>
                                </div>
                                
                                <div class="property-actions">
                                    <a href="property_details.php?id=<?php echo $property['property_id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                                    <button class="btn btn-danger btn-sm remove-payment" data-property-id="<?php echo $property['property_id']; ?>">
                                        <i class="fas fa-times"></i> Remove
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-payments">
                        <i class="fas fa-credit-card" style="font-size: 48px; color: #ddd; margin-bottom: 20px;"></i>
                        <h4>Your payment queue is empty</h4>
                        <p>Add properties to your payment queue to see them here</p>
                        <a href="home.php" class="btn btn-primary mt-3">Browse Properties</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Handle remove from payment queue
            $('.remove-payment').click(function() {
                var propertyId = $(this).data('property-id');
                var propertyBox = $(this).closest('.property-box');
                
                $.ajax({
                    url: 'remove_from_payment.php',
                    type: 'POST',
                    data: {
                        property_id: propertyId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            propertyBox.fadeOut(300, function() {
                                $(this).remove();
                                
                                // Check if there are any properties left
                                if ($('.property-box').length === 0) {
                                    $('.property-grid').replaceWith(
                                        '<div class="no-payments">' +
                                        '<i class="fas fa-credit-card" style="font-size: 48px; color: #ddd; margin-bottom: 20px;"></i>' +
                                        '<h4>Your payment queue is empty</h4>' +
                                        '<p>Add properties to your payment queue to see them here</p>' +
                                        '<a href="home.php" class="btn btn-primary mt-3">Browse Properties</a>' +
                                        '</div>'
                                    );
                                }
                            });
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function() {
                        alert('An error occurred. Please try again.');
                    }
                });
            });
        });
    </script>
</body>
</html> 