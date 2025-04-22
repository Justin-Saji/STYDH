<?php
// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

// Log the logout action if admin was logged in
if (isset($_SESSION['admin_id'])) {
    $admin_id = $_SESSION['admin_id'];
    
    try {
        // Log admin logout
        $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'logout', 'Admin logged out')");
        $log_stmt->bind_param("i", $admin_id);
        $log_stmt->execute();
    } catch (Exception $e) {
        // Continue with logout even if logging fails
        error_log("Failed to log admin logout: " . $e->getMessage());
    }
}

// Store the logout message before destroying the session
$logout_message = 'You have been successfully logged out.';

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Start a new session for the message
session_start();
$_SESSION['logout_message'] = $logout_message;

// Redirect to login page
header("Location: admin_login.php");
exit();
?> 