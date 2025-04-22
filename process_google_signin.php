<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");

// Check for connection errors
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => "Connection failed: " . $conn->connect_error
    ]));
}

// Debug logging
error_log("Google signin process started");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['google_signin'])) {
    // Get post data
    $google_email = $_POST['google_email'] ?? '';
    $google_name = $_POST['google_name'] ?? '';
    $user_type = $_POST['user_type'] ?? 'tenant'; // Default to tenant if not specified
    
    error_log("Processing Google signin for $google_name ($google_email) as $user_type");
    
    // Validate email
    if (empty($google_email) || !filter_var($google_email, FILTER_VALIDATE_EMAIL)) {
        error_log("Invalid email: $google_email");
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email address'
        ]);
        exit;
    }
    
    // Set table based on user type
    $table = ($user_type === 'lessor') ? 'lessor' : 'tenant';
    $id_field = ($user_type === 'lessor') ? 'lessor_id' : 'tenant_id';
    $name_field = ($user_type === 'lessor') ? 'name' : 'full_name';
    
    // Check if user exists
    $check_sql = "SELECT * FROM $table WHERE email = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $google_email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // User exists, log them in
        $user = $result->fetch_assoc();
        $_SESSION[$id_field] = $user[$id_field];
        $_SESSION['full_name'] = $user[$name_field];
        $_SESSION['email'] = $user['email'];
        
        error_log("Existing user logged in: " . $user[$id_field]);
        
        echo json_encode([
            'success' => true,
            'redirect' => 'home.php',
            'message' => 'Login successful'
        ]);
    } else {
        // Create new user
        $phone_placeholder = '0000000000'; // Placeholder for required field
        
        // For tenant
        if ($user_type === 'tenant') {
            $sql = "INSERT INTO tenant (full_name, email, phone_no, google_signin) VALUES (?, ?, ?, 1)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $google_name, $google_email, $phone_placeholder);
        } 
        // For lessor
        else {
            $sql = "INSERT INTO lessor (name, email, phone_no, google_signin) VALUES (?, ?, ?, 1)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $google_name, $google_email, $phone_placeholder);
        }
        
        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            $_SESSION[$id_field] = $new_id;
            $_SESSION['full_name'] = $google_name;
            $_SESSION['email'] = $google_email;
            
            error_log("New user created: $new_id");
            
            echo json_encode([
                'success' => true,
                'redirect' => 'home.php',
                'message' => 'Account created successfully'
            ]);
        } else {
            error_log("DB Error: " . $stmt->error);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to create account: ' . $stmt->error
            ]);
        }
    }
    
    $check_stmt->close();
    if (isset($stmt)) $stmt->close();
} else {
    error_log("Invalid request to process_google_signin.php");
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}

$conn->close();
?>
