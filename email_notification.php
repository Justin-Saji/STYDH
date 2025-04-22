<?php
require_once 'PHPMailer-6.8.1/src/PHPMailer.php';
require_once 'PHPMailer-6.8.1/src/SMTP.php';
require_once 'PHPMailer-6.8.1/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once 'db_connect.php';

// Function to send email notification
function sendEmailNotification($recipient_email, $recipient_name) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'justinsaji2027@mca.ajce.in';
        $mail->Password = 'mtlo rwfo hhox smop';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Recipients
        $mail->setFrom('justinsaji2027@mca.ajce.in', 'Straight To Your Dream Home Notifications');
        $mail->addAddress($recipient_email, $recipient_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Welcome to Straight To Your Dream Home!';
        
        // Email content
        $content = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h1 style='color: #45C1DE; text-align: center;'>Welcome to Straight To Your Dream Home!</h1>
                
                <p>Dear {$recipient_name},</p>
                
                <p>Thank you for choosing Straight To Your Dream Home (STYDH), your trusted platform for listing,selling and buying properties in Kerala. </p>
                
                <h2>About Us</h2>
                <p>STYDH is a comprehensive property platform that connects property owners and sellers with potential buyers. Our mission is to simplify the selling and buying process and help everyone find their perfect home. </p>
                
                <h2>What We Offer</h2>
                <ul>
                    <li>Extensive property listings across Kerala</li>
                    <li>Secure payment processing</li>
                    <li>Detailed property information and images</li>
                    <li>Easy communication between buyers and sellers</li>
                    <li>Installment payment options</li>
                </ul>
                
                <h2>Stay Updated</h2>
                <ul>
                    <li>New property listings</li>
                    <li>Payment confirmations</li>
                    <li>Account notifications</li>
                </ul>
                
                <p>Visit our website at <a href='http://localhost/Straight_To_Your_Dream_Home/index.html'> Straight To Your Dream Home </a> to explore more.</p>
                
                <p style='text-align: center; margin-top: 30px; color: #666;'>
                    &copy; " . date('Y') . " Straight To Your Dream Home. All rights reserved.
                </p>
            </div>
        ";
        
        $mail->Body = $content;
        $mail->AltBody = strip_tags($content);
        
        $mail->send();
        
        // Add notification to database
        addNotificationToDatabase("Email notification sent to {$recipient_name}");
        
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Function to add notification to database
function addNotificationToDatabase($message) {
    global $conn;
    
    // Check if notifications table exists, create if not
    $check_table_query = "SHOW TABLES LIKE 'notifications'";
    $table_exists = $conn->query($check_table_query)->num_rows > 0;
    
    if (!$table_exists) {
        // Create notifications table
        $create_table_query = "CREATE TABLE notifications (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            recipient_id INT(11),
            recipient_type VARCHAR(20),
            message TEXT NOT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        if (!$conn->query($create_table_query)) {
            error_log("Error creating notifications table: " . $conn->error);
            return false;
        }
    }
    
    // Get current user ID and type if logged in
    $recipient_id = null;
    $recipient_type = null;
    
    if (isset($_SESSION['tenant_id'])) {
        $recipient_id = $_SESSION['tenant_id'];
        $recipient_type = 'tenant';
    } elseif (isset($_SESSION['lessor_id'])) {
        $recipient_id = $_SESSION['lessor_id'];
        $recipient_type = 'lessor';
    } else {
        // If no user is logged in, create a system notification
        $recipient_id = 0;
        $recipient_type = 'system';
    }
    
    // Insert notification into database
    $insert_query = "INSERT INTO notifications (recipient_id, recipient_type, message) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    
    if ($stmt) {
        $stmt->bind_param("iss", $recipient_id, $recipient_type, $message);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }
    
    return false;
}

// Process form submission for sending notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    $recipient_email = $_POST['recipient_email'] ?? '';
    $recipient_name = $_POST['recipient_name'] ?? '';
    
    if (!empty($recipient_email) && !empty($recipient_name)) {
        $success = sendEmailNotification($recipient_email, $recipient_name);
        
        // Set session variable for success/error message
        if ($success) {
            $_SESSION['notification_message'] = [
                'type' => 'success',
                'text' => 'Notification Successfully Sent!'
            ];
            
            // Set a session variable to indicate a new notification was sent
            $_SESSION['new_notification_sent'] = true;
        } else {
            $_SESSION['notification_message'] = [
                'type' => 'error',
                'text' => 'Failed to send notification. Please try again.'
            ];
        }
    } else {
        $_SESSION['notification_message'] = [
            'type' => 'error',
            'text' => 'Please provide both email and name.'
        ];
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Notifications - STYDH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* General Styling */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        
        /* Header Styling */
        .header {
            background-color:rgb(81, 160, 197);
            color: white;
            padding: 15px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }
        
        .header h1 {
            margin: 0;
            font-size: 24px;
            text-align: center;
        }
        
        .header p.tagline {
            margin: 5px 0 0;
            font-size: 16px;
            text-align: center;
            color: #e6f7fc;
        }
        
        .header-links {
            display: flex;
            gap: 20px;
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        /* Back Button Styling */
        .back-button {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.3s;
            font-size: 14px;
        }
        
        .back-button:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }
        
        /* Main Content Styling */
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 20px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        h2 {
            color: #45C1DE;
            margin-top: 0;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }
        
        /* Form Styling */
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="email"],
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        button {
            background-color: #45C1DE;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        
        button:hover {
            background-color: #3aa8c1;
        }
        
        /* Notification Icon */
        .notification-icon {
            position: relative;
            cursor: pointer;
        }
        
        .notification-icon i {
            font-size: 24px;
            color: white;
        }
        
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: red;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        /* Success/Error Message Popup */
        .message-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 4px;
            color: white;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
            animation: slideIn 0.3s ease-out forwards;
        }
        
        .success {
            background-color: #4CAF50;
        }
        
        .error {
            background-color: #f44336;
        }
        
        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 0;
            margin-left: 10px;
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
        
        @keyframes fadeOut {
            from {
                opacity: 1;
            }
            to {
                opacity: 0;
            }
        }
        
        /* Notification Dropdown */
        .notification-dropdown {
            position: absolute;
            top: 40px;
            right: 0;
            background-color: white;
            min-width: 300px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            border-radius: 4px;
            display: none;
            z-index: 1000;
        }
        
        .notification-dropdown.show {
            display: block;
        }
        
        .notification-header {
            background-color: #45C1DE;
            color: white;
            padding: 10px 15px;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
        }
        
        .notification-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .empty-notification {
            padding: 15px;
            text-align: center;
            color: #666;
        }
        
        .highlight-badge {
            animation: highlightBadge 0.5s ease-out forwards;
        }
        
        @keyframes highlightBadge {
            from {
                background-color: red;
            }
            to {
                background-color: #ff69b4;
            }
        }
        
        .new-notification {
            animation: highlightNotification 0.5s ease-out forwards;
        }
        
        @keyframes highlightNotification {
            from {
                background-color: #f0f0f0;
            }
            to {
                background-color: #e6e6e6;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>Welcome to Notifications Page</h1>
        <p class="tagline">Stay informed with the latest updates and messages</p>
        <div class="header-links">
            <a href="home.php">Home</a>
            <div class="notification-icon" onclick="toggleNotifications()">
                <i class="fas fa-bell"></i>
                <span class="notification-badge" id="notificationBadge">0</span>
                
                <!-- Notification Dropdown -->
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">
                        <h3>Notifications</h3>
                    </div>
                    <div class="notification-list" id="notificationList">
                        <!-- Notifications will appear here -->
                    </div>
                    <div class="empty-notification" id="emptyNotification">No notifications found.</div>
                </div>
            </div>
            <?php if (isset($_SESSION['tenant_id']) || isset($_SESSION['lessor_id'])): ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
            <?php endif; ?>
        </div>
        <a href="index.html" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <h2>Send Email Notifications</h2>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="recipient_name">Recipient Name:</label>
                <input type="text" id="recipient_name" name="recipient_name" required>
            </div>
            
            <div class="form-group">
                <label for="recipient_email">Recipient Email:</label>
                <input type="email" id="recipient_email" name="recipient_email" required>
            </div>
            
            <button type="submit" name="send_notification">
                <i class="fas fa-paper-plane"></i> Send Notification
            </button>
        </form>
    </div>
    
    <!-- Success/Error Message Popup -->
    <?php if (isset($_SESSION['notification_message'])): ?>
        <div class="message-popup <?php echo $_SESSION['notification_message']['type']; ?>" id="messagePopup">
            <i class="fas <?php echo $_SESSION['notification_message']['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <span><?php echo $_SESSION['notification_message']['text']; ?></span>
            <button class="close-btn" onclick="closePopup()">&times;</button>
        </div>
        <?php unset($_SESSION['notification_message']); ?>
    <?php endif; ?>
    
    <!-- JavaScript -->
    <script>
        // Auto-hide the popup after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const popup = document.getElementById('messagePopup');
            if (popup) {
                setTimeout(function() {
                    popup.style.animation = 'fadeOut 0.5s forwards';
                    setTimeout(function() {
                        popup.remove();
                    }, 500);
                }, 5000);
            }
            
            // Fetch notifications
            fetchNotifications();
            
            // Check if a new notification was just sent
            <?php if (isset($_SESSION['new_notification_sent']) && $_SESSION['new_notification_sent']): ?>
                // Update notification badge to show "1 notification sent"
                const notificationBadge = document.getElementById('notificationBadge');
                const currentCount = parseInt(notificationBadge.innerText || '0');
                notificationBadge.innerText = currentCount + 1;
                
                // Highlight the notification badge to draw attention
                notificationBadge.classList.add('highlight-badge');
                setTimeout(() => {
                    notificationBadge.classList.remove('highlight-badge');
                }, 3000);
                
                // Add the new notification to the dropdown
                const newNotification = {
                    message: "Email notification sent successfully",
                    timestamp: "Just now"
                };
                addNotificationToDropdown(newNotification);
                
                // Remove the empty notification message if it's showing
                document.getElementById('emptyNotification').style.display = 'none';
                
                <?php 
                // Clear the flag
                unset($_SESSION['new_notification_sent']); 
                ?>
            <?php endif; ?>
        });
        
        // Close the popup
        function closePopup() {
            const popup = document.getElementById('messagePopup');
            popup.style.animation = 'fadeOut 0.5s forwards';
            setTimeout(function() {
                popup.remove();
            }, 500);
        }
        
        // Toggle notifications dropdown
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('show');
        }
        
        // Close the dropdown if clicked outside
        window.onclick = function(event) {
            if (!event.target.matches('.notification-icon') && !event.target.matches('.notification-icon *')) {
                const dropdowns = document.getElementsByClassName('notification-dropdown');
                for (let i = 0; i <dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
        
        // Add a notification to the dropdown
        function addNotificationToDropdown(notification) {
            const notificationList = document.getElementById('notificationList');
            const notificationItem = document.createElement('div');
            notificationItem.className = 'notification-item new-notification';
            notificationItem.innerHTML = `
                <p>${notification.message}</p>
                <small>${notification.timestamp}</small>
            `;
            
            // Insert at the beginning of the list
            if (notificationList.firstChild) {
                notificationList.insertBefore(notificationItem, notificationList.firstChild);
            } else {
                notificationList.appendChild(notificationItem);
            }
            
            // Highlight the new notification briefly
            setTimeout(() => {
                notificationItem.classList.remove('new-notification');
            }, 3000);
        }
        
        // Fetch notifications from server
        function fetchNotifications() {
            fetch('fetch_notifications.php')
                .then(response => response.json())
                .then(data => {
                    const notificationList = document.getElementById('notificationList');
                    const emptyNotification = document.getElementById('emptyNotification');
                    const notificationBadge = document.getElementById('notificationBadge');
                    
                    if (data.length > 0) {
                        // Display notifications
                        let notificationsHtml = '';
                        data.forEach(notification => {
                            notificationsHtml += `
                                <div class="notification-item">
                                    <p>${notification.message}</p>
                                    <small>${notification.timestamp}</small>
                                </div>
                            `;
                        });
                        notificationList.innerHTML = notificationsHtml;
                        emptyNotification.style.display = 'none';
                        notificationBadge.innerText = data.length;
                    } else {
                        // Display empty notification message
                        notificationList.innerHTML = '';
                        emptyNotification.style.display = 'block';
                        notificationBadge.innerText = '0';
                    }
                })
                .catch(error => {
                    console.error('Error fetching notifications:', error);
                    document.getElementById('emptyNotification').textContent = 'Error loading notifications.';
                    document.getElementById('emptyNotification').style.display = 'block';
                });
        }
    </script>
</body>
</html>