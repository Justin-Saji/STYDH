<?php
session_start();

function checkAdminAuth() {
    // Check for session timeout (30 minutes)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        // Session expired
        session_destroy();
        header('Location: admin_login.php?clear=1');
        exit;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    // Check if admin is logged in
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: admin_login.php?clear=1');
        exit;
    }
}
?> 