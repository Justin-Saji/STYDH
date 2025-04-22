<?php
session_start();
require_once 'db_connect.php'; // Include database connection

// Check if the user is logged in as tenant or lessor
$is_logged_in = false;
$user_id = null;
$user_type = null;

if (isset($_SESSION['tenant_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['tenant_id'];
    $user_type = 'tenant';
} elseif (isset($_SESSION['lessor_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['lessor_id'];
    $user_type = 'lessor';
}

// If not logged in, show signup options
if (!$is_logged_in) {
    $_SESSION['error_message'] = "Please login or sign up to submit feedback.";
    $_SESSION['redirect_after_login'] = 'feedback.php'; // Set redirect destination after login
}

// Check if feedback table exists, create if not
$check_table_query = "SHOW TABLES LIKE 'feedback'";
$table_exists = $conn->query($check_table_query)->num_rows > 0;

if (!$table_exists) {
    // Create feedback table
    $create_table_query = "CREATE TABLE feedback (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        user_type VARCHAR(20) NOT NULL,
        comment TEXT NOT NULL,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (!$conn->query($create_table_query)) {
        $_SESSION['error_message'] = "Error creating feedback table: " . $conn->error;
    }
}

// Function to check for abusive content
function containsAbusiveContent($text) {
    // List of abusive words to filter
    $abusive_words = array(
        'idiot', 'stupid', 'dumb', 'moron', 'fool', 
        'bastard', 'damn', 'shit', 'crap', 'ass', 
        'asshole', 'bitch', 'fuck', 'fucking', 'wtf',
        'hell', 'dick', 'pussy', 'cunt', 'whore',
        'slut', 'retard', 'retarded', 'gay', 'fag',
        'faggot', 'nigger', 'nigga', 'negro', 'chink' , 'kaffir' , 'patti' , 'myre' ,'my**','thendi',
        'chetta','fucker','d*ck'
    );
    
    // Convert text to lowercase for case-insensitive matching
    $text_lower = strtolower($text);
    
    // Check for each abusive word
    foreach ($abusive_words as $word) {
        // Check if the word is in the text (as a whole word, not part of another word)
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $text_lower)) {
            return true;
        }
    }
    
    return false;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle feedback submission
    $comment = trim($_POST['comment']);
    $validation_result = array(
        'success' => false,
        'message' => '',
        'type' => 'error'
    );

    try {
        // Validate comment
        if (empty($comment)) {
            throw new Exception("Comment cannot be empty.");
        }
        
        // Check for minimum length
        if (strlen($comment) < 10) {
            throw new Exception("Feedback is too short. Please provide more details.");
        }
        
        // Check for maximum length
        if (strlen($comment) > 1000) {
            throw new Exception("Feedback is too long. Please limit to 1000 characters.");
        }
        
        // Check for abusive content
        if (containsAbusiveContent($comment)) {
            throw new Exception("Your feedback contains inappropriate language. Please revise and try again.");
        }

        // Insert feedback into the database
        $stmt = $conn->prepare("INSERT INTO feedback (user_id, user_type, comment) VALUES (?, ?, ?)");
        $stmt->bind_param('iss', $user_id, $user_type, $comment);

        if ($stmt->execute()) {
            $validation_result['success'] = true;
            $validation_result['message'] = "Thank you for your feedback! It has been submitted successfully.";
            $validation_result['type'] = "success";
        } else {
            throw new Exception("Failed to submit feedback: " . $stmt->error);
        }

        $stmt->close();
    } catch (Exception $e) {
        $validation_result['message'] = $e->getMessage();
    }
    
    // Return JSON for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($validation_result);
        exit;
    }
    
    // For non-AJAX requests, set session message and redirect
    if ($validation_result['success']) {
        $_SESSION['success_message'] = $validation_result['message'];
    } else {
        $_SESSION['error_message'] = $validation_result['message'];
    }
    
    header('Location: feedback.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Form - STYDH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { 
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .header { 
            background-color: rgb(81, 160, 197);
            color: white; 
            padding: 20px; 
            text-align: center;
            position: relative;
        }
        .notice { 
            background-color: #e9f7fe; 
            padding: 20px; 
            margin: 20px auto; 
            border-radius: 5px;
            max-width: 800px;
            border-left: 4px solid rgb(81, 160, 197);
        }
        .message { 
            margin: 20px auto; 
            padding: 15px; 
            border-radius: 5px;
            max-width: 800px;
        }
        .success { 
            background-color: #dff2d8; 
            color: #3c763d;
            border-left: 4px solid #3c763d;
        }
        .error { 
            background-color: #f8d7da; 
            color: #721c24;
            border-left: 4px solid #721c24;
        }
        form {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
        }
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            resize: vertical;
            font-family: Arial, sans-serif;
        }
        input[type="submit"] {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background-color: rgb(81, 160, 197);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        input[type="submit"]:hover {
            background-color: rgb(64, 140, 175);
        }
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
        
        /* Character counter */
        .char-counter {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            text-align: right;
        }
        
        /* Floating notification */
        .floating-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            max-width: 350px;
            animation: slideIn 0.3s ease-out forwards;
            opacity: 0;
            transform: translateX(30px);
        }
        
        .notification-success {
            background-color: #4CAF50;
            color: white;
        }
        
        .notification-error {
            background-color: #f44336;
            color: white;
        }
        
        .notification-warning {
            background-color: #ff9800;
            color: white;
        }
        
        .notification-icon {
            font-size: 24px;
        }
        
        .notification-close {
            margin-left: auto;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 18px;
            opacity: 0.7;
            transition: opacity 0.2s;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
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
        
        .signup-options {
            display: flex;
            justify-content: space-between;
            margin: 20px 0;
        }
        
        .signup-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        
        .buyer-btn {
            background-color: #4CAF50;
            color: white;
        }
        
        .buyer-btn:hover {
            background-color: #3e8e41;
        }
        
        .seller-btn {
            background-color: #ff9800;
            color: white;
        }
        
        .seller-btn:hover {
            background-color: #ff8a3d;
        }
        
        .login-text {
            font-size: 14px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <a href="index.html" class="back-button">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h1>Feedback Form</h1>
        <p>Your feedback brings dream home closer!</p>
        <?php if ($is_logged_in): ?>
            <p>Welcome, <?php echo $user_type === 'Seller' ? 'Seller' : 'Buyer'; ?></p>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i> 
            <?php 
                echo $_SESSION['success_message']; 
                unset($_SESSION['success_message']); 
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i> 
            <?php 
                echo $_SESSION['error_message']; 
                unset($_SESSION['error_message']); 
            ?>
        </div>
    <?php endif; ?>

    <?php if (!$is_logged_in): ?>
        <div class="notice">
            <h2>Please Sign Up to Submit Feedback</h2>
            <p>You need to create an account to share your feedback with us.</p>
            
            <div class="signup-options">
                <a href="signup.php" class="signup-btn buyer-btn">
                    <i class="fas fa-user"></i> Sign Up as Buyer
                </a>
                <a href="signup1.php" class="signup-btn seller-btn">
                    <i class="fas fa-store"></i> Sign Up as Seller
                </a>
            </div>
            
            <p class="login-text">Already have an account? <a href="login.php">Login here</a></p>
        </div>
    <?php endif; ?>
    
    <?php if ($is_logged_in): ?>
        <div class="notice">
            <h2>We Value Your Feedback</h2>
            <p>Your opinions help us improve our services. Please share your thoughts, suggestions, or concerns below.</p>
            <p><strong>Note:</strong> Please keep your feedback constructive and avoid using inappropriate language.</p>
        </div>
        
        <form id="feedbackForm" action="feedback.php" method="post">
            <label for="comment">Your feedback:</label>
            <textarea id="comment" name="comment" rows="6" placeholder="Please enter your feedback here (10-1000 characters)..." required minlength="10" maxlength="1000"></textarea>
            <div class="char-counter"><span id="charCount">0</span>/1000 characters</div>
            <br>
            <input type="submit" value="Submit Feedback">
        </form>
    <?php endif; ?>
    
    <!-- Floating notification will be inserted here by JavaScript -->
    
    <script>
        // Character counter
        const commentTextarea = document.getElementById('comment');
        const charCount = document.getElementById('charCount');
        
        commentTextarea.addEventListener('input', function() {
            const count = this.value.length;
            charCount.textContent = count;
            
            // Change color based on length
            if (count > 900) {
                charCount.style.color = '#f44336'; // Red when approaching limit
            } else if (count < 10) {
                charCount.style.color = '#f44336'; // Red when too short
            } else {
                charCount.style.color = '#666'; // Default color
            }
        });
        
        // Feedback form submission with AJAX
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const comment = commentTextarea.value.trim();
            
            // Client-side validation
            if (comment.length < 10) {
                showNotification('Feedback is too short. Please provide more details.', 'error');
                return;
            }
            
            if (comment.length > 1000) {
                showNotification('Feedback is too long. Please limit to 1000 characters.', 'error');
                return;
            }
            
            // Send AJAX request
            const formData = new FormData(this);
            
            fetch('feedback.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    commentTextarea.value = ''; // Clear the form
                    charCount.textContent = '0'; // Reset counter
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('An error occurred while submitting your feedback.', 'error');
                console.error('Error:', error);
            });
        });
        
        // Function to show floating notification
        function showNotification(message, type) {
            // Remove any existing notifications
            const existingNotifications = document.querySelectorAll('.floating-notification');
            existingNotifications.forEach(notification => {
                notification.remove();
            });
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `floating-notification notification-${type}`;
            
            // Set icon based on type
            let icon = '';
            if (type === 'success') {
                icon = '<i class="fas fa-check-circle notification-icon"></i>';
            } else if (type === 'error') {
                icon = '<i class="fas fa-exclamation-circle notification-icon"></i>';
            } else if (type === 'warning') {
                icon = '<i class="fas fa-exclamation-triangle notification-icon"></i>';
            }
            
            // Set content
            notification.innerHTML = `
                ${icon}
                <span>${message}</span>
                <button class="notification-close">&times;</button>
            `;
            
            // Add to document
            document.body.appendChild(notification);
            
            // Add event listener to close button
            notification.querySelector('.notification-close').addEventListener('click', function() {
                notification.style.animation = 'fadeOut 0.3s forwards';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            });
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.animation = 'fadeOut 0.3s forwards';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.remove();
                        }
                    }, 300);
                }
            }, 5000);
        }
    </script>
</body>
</html>