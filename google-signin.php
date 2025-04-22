<?php
session_start();
require_once 'db_connect.php'; // Database connection

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the POST data
error_log('Received POST data: ' . print_r($_POST, true));

if (!isset($_POST['credential'])) {
    error_log('No credential received');
    echo json_encode([
        'success' => false,
        'message' => 'No credential received'
    ]);
    exit;
}

$id_token = $_POST['credential'];
error_log('Received ID token: ' . substr($id_token, 0, 20) . '...');

try {
    // Decode the JWT token
    $token_parts = explode('.', $id_token);
    if (count($token_parts) !== 3) {
        throw new Exception('Invalid token format');
    }

    // Fix base64 padding
    $payload = str_replace(['-', '_'], ['+', '/'], $token_parts[1]);
    $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
    
    // Decode payload
    $payload = json_decode(base64_decode($payload), true);
    error_log('Decoded payload: ' . print_r($payload, true));
    
    if (!$payload) {
        throw new Exception('Failed to decode token payload');
    }

    if (!isset($payload['email']) || !isset($payload['name'])) {
        throw new Exception('Missing required fields in token payload');
    }

    $email = $payload['email'];
    $name = $payload['name'];
    error_log("User info - Email: $email, Name: $name");

    // Check if user exists in the tenant table
    $query = "SELECT * FROM tenant WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        error_log('Existing tenant found');
        $user = $result->fetch_assoc();
        $_SESSION['tenant_id'] = $user['tenant_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['logged_in'] = true;
        $_SESSION['user'] = true;
    } else {
        error_log('Creating new tenant');
        // Add required fields with default values - omit tenant_id to let MySQL auto-increment handle it
        $insert = "INSERT INTO tenant (full_name, email, phone_no, password) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($insert);
        $temp_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT); // Generate a random password
        $phone = ''; // Empty phone number for Google sign-in
        $stmt->bind_param('ssss', $name, $email, $phone, $temp_password);
        
        if (!$stmt->execute()) {
            error_log('SQL Error: ' . $stmt->error);
            throw new Exception('Failed to create tenant: ' . $stmt->error);
        }

        $tenant_id = $stmt->insert_id;
        error_log("Created new tenant with ID: $tenant_id");
        
        $_SESSION['tenant_id'] = $tenant_id;
        $_SESSION['full_name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['logged_in'] = true;
        $_SESSION['user'] = true;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Successfully signed in with Google',
        'redirect' => 'home.php'
    ]);
} catch (Exception $e) {
    error_log('Google Sign-In Error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'message' => 'Sign-in error: ' . $e->getMessage()
    ]);
}
?>