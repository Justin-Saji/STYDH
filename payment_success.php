<?php
require_once 'db_connect.php';
session_start();

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    header('Location: login.php');
    exit();
}

// Check if payment details are provided
if (!isset($_GET['payment_id']) || !isset($_GET['amount'])) {
    header('Location: favourites.php');
    exit();
}

// After session check, add this code
if (isset($_GET['status']) && $_GET['status'] === 'completed') {
    // Get property ID from payment queue
    $stmt = $conn->prepare("SELECT property_id FROM payment_queue WHERE id = ?");
    $stmt->bind_param("i", $_GET['payment_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $payment = $result->fetch_assoc();
    
    if ($payment) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update property status to sold
            $update_property = $conn->prepare("UPDATE property SET status = 'sold' WHERE property_id = ?");
            $update_property->bind_param("i", $payment['property_id']);
            $update_property->execute();
            
            // Remove from favorites
            $delete_favorite = $conn->prepare("DELETE FROM favourites WHERE lessor_property_id = ? AND tenant_id = ?");
            $delete_favorite->bind_param("ii", $payment['property_id'], $_SESSION['tenant_id']);
            $delete_favorite->execute();
            
            // Commit transaction
            $conn->commit();
            
            // Store property ID in session for JavaScript
            $_SESSION['sold_property_id'] = $payment['property_id'];
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error updating property status: " . $e->getMessage());
        }
    }
}

// Function to format number in Indian currency style
function formatIndianCurrency($number) {
    $number = (string)round($number, 2);
    $parts = explode('.', $number . '.00');
    $whole = $parts[0];
    $decimal = substr($parts[1] . '00', 0, 2);
    
    $len = strlen($whole);
    $formatted = '';
    
    if ($len <= 3) {
        $formatted = $whole;
    } else {
        $formatted = substr($whole, -3);
        $remaining = substr($whole, 0, -3);
        
        while (strlen($remaining) > 0) {
            $group = substr($remaining, -2);
            $remaining = substr($remaining, 0, -2);
            
            if ($group !== false) {
                $formatted = $group . ',' . $formatted;
            }
        }
    }
    
    if ($decimal !== '00') {
        $formatted .= '.' . $decimal;
    }
    
    return '₹' . $formatted;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - STYDH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .success-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-icon {
            font-size: 64px;
            color: #198754;
            margin-bottom: 20px;
        }
        .download-btn {
            background-color: #4098e0;
            color: white;
            padding: 12px 30px;
            border-radius: 5px;
            border: none;
            font-size: 16px;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .download-btn:hover {
            background-color: #357abd;
            color: white;
        }
        .payment-details {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        .continue-btn {
            background-color: #198754;
            color: white;
            padding: 12px 30px;
            border-radius: 5px;
            border: none;
            font-size: 16px;
            margin-top: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .continue-btn:hover {
            background-color: #146c43;
            color: white;
        }
        .floating-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 5px;
            color: white;
            font-size: 16px;
            z-index: 1050;
            display: none;
            align-items: center;
            gap: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease;
        }
        .notification-success {
            background-color: #198754;
        }
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        .sold-banner {
            position: absolute;
            top: 20px;
            right: -35px;
            background: #e74c3c;
            color: white;
            padding: 5px 40px;
            transform: rotate(45deg);
            font-weight: bold;
            z-index: 10;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="success-container">
        <i class="fas fa-check-circle success-icon"></i>
        <h2>Payment Successful!</h2>
        <p class="lead">Your payment has been processed successfully.</p>
        
        <div class="payment-details">
            <h4>Payment Details</h4>
            <p><strong>Amount Paid:</strong> <?php echo isset($_GET['amount']) ? formatIndianCurrency($_GET['amount']) : ''; ?></p>
            <?php if (isset($_GET['remaining_amount']) && $_GET['remaining_amount'] > 0): ?>
                <p><strong>Remaining Amount:</strong> <?php echo formatIndianCurrency($_GET['remaining_amount']); ?></p>
                <?php if (isset($_GET['next_due_date']) && $_GET['next_due_date']): ?>
                    <p><strong>Next Due Date:</strong> <?php echo date('d/m/Y', strtotime($_GET['next_due_date'])); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <button onclick="downloadReceipt(<?php echo $_GET['payment_id']; ?>)" class="download-btn">
            <i class="fas fa-download"></i> Download Receipt
        </button>
        
        <br>
        
        <a href="favourites.php" class="continue-btn">
            <i class="fas fa-home"></i> Continue to Home
        </a>
    </div>

    <div class="floating-notification notification-success">
        <i class="fas fa-check-circle"></i>
        <span>Receipt downloaded successfully!</span>
    </div>

    <script>
        function showNotification(message, type = 'success') {
            const notification = document.querySelector('.floating-notification');
            notification.querySelector('span').textContent = message;
            notification.style.display = 'flex';
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.5s ease forwards';
                setTimeout(() => {
                    notification.style.display = 'none';
                    notification.style.animation = '';
                }, 300);
            }, 3000);
        }

        function downloadReceipt(payment_id) {
            // Create a hidden form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'payments.php';
            
            // Add action parameter
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'generate_receipt';
            form.appendChild(actionInput);
            
            // Add payment_id parameter
            const paymentInput = document.createElement('input');
            paymentInput.type = 'hidden';
            paymentInput.name = 'payment_id';
            paymentInput.value = payment_id;
            form.appendChild(paymentInput);
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);

            // Show notification
            showNotification('Receipt download started!');
        }

        function showFloatingMessage(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `floating-notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_SESSION['sold_property_id'])): ?>
                // Show notification about property status
                showFloatingMessage('Property has been marked as sold and removed from favorites');
                
                // Clear the session variable
                <?php unset($_SESSION['sold_property_id']); ?>
                
                // Refresh favorites page in background if it's open
                if (window.opener && !window.opener.closed) {
                    if (window.opener.location.pathname.includes('favourites.php')) {
                        window.opener.location.reload();
                    }
                }
            <?php endif; ?>
        });
    </script>
</body>
</html> 