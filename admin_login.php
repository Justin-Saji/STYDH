<?php
session_start();
require_once 'db_connect.php';

// Admin credentials for simulation purposes - NOT DISPLAYED IN FRONTEND
// These would typically be stored in a database
$ADMIN_CREDENTIALS = [
    'admin' => [
        'password' => 'admin123',
        'name' => 'Main Administrator'
    ],
    'manager' => [
        'password' => 'manager456',
        'name' => 'Property Manager'
    ]
];

// Process login form submission
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Check if username exists and password matches
    if (isset($ADMIN_CREDENTIALS[$username]) && 
        $ADMIN_CREDENTIALS[$username]['password'] === $password) {
        // Valid login
        $_SESSION['admin_id'] = $username;
        $_SESSION['admin_name'] = $ADMIN_CREDENTIALS[$username]['name'];
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin.php");
        exit();
    } else {
        $login_error = 'Invalid username or password';
    }
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Get logout message if exists
    $logout_message = '';
    if (isset($_SESSION['logout_message'])) {
        $logout_message = $_SESSION['logout_message'];
        unset($_SESSION['logout_message']); // Clear the message
    }
    
    // Show login form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login | STYDH</title>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            :root {
                --primary-color: #3498db;
                --secondary-color: #2980b9;
                --dark-color: #2c3e50;
                --light-color: #ecf0f1;
                --success-color: #2ecc71;
            }
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Poppins', sans-serif;
                background: linear-gradient(135deg, #3498db);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            
            .login-container {
                background-color: white;
                border-radius: 10px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                width: 100%;
                max-width: 400px;
                padding: 40px 30px;
            }
            
            .login-header {
                text-align: center;
                margin-bottom: 30px;
            }
            
            .login-header h1 {
                color: var(--dark-color);
                font-size: 28px;
                font-weight: 600;
            }
            
            .login-header p {
                color: #777;
                font-size: 14px;
                margin-top: 5px;
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-group label {
                display: block;
                margin-bottom: 8px;
                font-size: 14px;
                color: #555;
                font-weight: 500;
            }
            
            .form-control {
                width: 100%;
                padding: 12px 15px;
                border: 1px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
                transition: all 0.3s ease;
            }
            
            .form-control:focus {
                border-color: var(--primary-color);
                outline: none;
                box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            }
            
            .login-btn {
                background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
                color: white;
                border: none;
                border-radius: 5px;
                padding: 12px 15px;
                font-size: 16px;
                font-weight: 500;
                width: 100%;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .login-btn:hover {
                background: linear-gradient(to right, var(--secondary-color), var(--primary-color));
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            .login-error {
                color: #ff0000;
                margin-bottom: 15px;
                text-align: center;
                padding: 10px;
                background-color: #ffe6e6;
                border-radius: 4px;
            }
            
            .logout-message {
                color: #28a745;
                margin-bottom: 15px;
                text-align: center;
                padding: 10px;
                background-color: #d4edda;
                border-radius: 4px;
            }
            
            .back-to-site {
                text-align: center;
                margin-top: 20px;
            }
            
            .back-to-site a {
                color: var(--primary-color);
                text-decoration: none;
                font-size: 14px;
                transition: all 0.3s ease;
            }
            
            .back-to-site a:hover {
                color: var(--secondary-color);
                text-decoration: underline;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="login-header">
                <h1>STYDH Admin</h1>
                <p>Enter your credentials to access the dashboard</p>
            </div>
            
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($login_error)): ?>
                <div class="login-error">
                    <?php echo htmlspecialchars($login_error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($logout_message)): ?>
                <div class="logout-message">
                    <?php echo htmlspecialchars($logout_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                
                <button type="submit" name="admin_login" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <div class="back-to-site">
                <a href="index.html"><i class="fas fa-arrow-left"></i> Back to Website</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}