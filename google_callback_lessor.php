<?php
session_start();
// Try to load via Composer autoload first
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
} else {
    // Manual loading if Composer autoload is not available
    require_once 'vendor/google/apiclient/src/autoload.php';
}
require_once 'email_notification.php';

// Database connection
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize Google Client
$googleClient = new Google_Client();
$googleClient->setClientId('994385547110-vpp37os9gsaf6ndiapala4jp6m8d8264.apps.googleusercontent.com');
$googleClient->setClientSecret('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');
$googleClient->setRedirectUri('http://localhost/STYDH/google_callback_lessor.php');
$googleClient->addScope('email');
$googleClient->addScope('profile');

// Process Google callback
if (isset($_GET['code'])) {
    $token = $googleClient->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (!isset($token['error'])) {
        $googleClient->setAccessToken($token['access_token']);
        
        // Get user profile
        $google_oauth = new Google_Service_Oauth2($googleClient);
        $google_account_info = $google_oauth->userinfo->get();
        
        $email = $google_account_info->email;
        $name = $google_account_info->name;
        $google_id = $google_account_info->id;
        
        // Check if user already exists
        $stmt = $conn->prepare("SELECT lessor_id FROM lessor WHERE email = ? OR google_id = ?");
        $stmt->bind_param("ss", $email, $google_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // User exists, log them in
            $user = $result->fetch_assoc();
            $_SESSION['lessor_id'] = $user['lessor_id'];
            $_SESSION['full_name'] = $name;
            $_SESSION['email'] = $email;
            $_SESSION['logged_in'] = true;
            
            // Update Google ID if it wasn't set before
            if (empty($user['google_id'])) {
                $update_stmt = $conn->prepare("UPDATE lessor SET google_id = ? WHERE lessor_id = ?");
                $update_stmt->bind_param("si", $google_id, $user['lessor_id']);
                $update_stmt->execute();
                $update_stmt->close();
            }
            
            header("Location: addmyproperty.php");
            exit();
        } else {
            // Create a new user
            // Generate a random password for Google users
            $random_password = bin2hex(random_bytes(8));
            $hashed_password = password_hash($random_password, PASSWORD_DEFAULT);
            
            // Since phone is required, set a placeholder - user can update later
            $phone_placeholder = "0000000000";
            
            // Check if we need to add google_id column
            $check_column = $conn->query("SHOW COLUMNS FROM lessor LIKE 'google_id'");
            if ($check_column->num_rows == 0) {
                $conn->query("ALTER TABLE lessor ADD COLUMN google_id VARCHAR(255) DEFAULT NULL");
            }
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO lessor (full_name, email, phone_no, password, google_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $email, $phone_placeholder, $hashed_password, $google_id);
            
            if ($stmt->execute()) {
                $lessor_id = $conn->insert_id;
                
                // Set session variables
                $_SESSION['lessor_id'] = $lessor_id;
                $_SESSION['full_name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['logged_in'] = true;
                $_SESSION['update_phone'] = true; // Flag to prompt user to update phone
                
                // Send welcome email
                sendWelcomeNotification($email, $name, 'lessor');
                
                header("Location: update_lessor_profile.php?source=google");
                exit();
            } else {
                $_SESSION['google_error'] = "Failed to create account. Please try again.";
                header("Location: signup1.php");
                exit();
            }
        }
        
        $stmt->close();
    } else {
        // Error in token
        $_SESSION['google_error'] = "Authentication failed. Please try again.";
        header("Location: signup1.php");
        exit();
    }
} else {
    // No code, redirect back
    header("Location: signup1.php");
    exit();
}

$conn->close();
?> 