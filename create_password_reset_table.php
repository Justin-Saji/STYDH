<?php
// Include database connection
require_once 'db_connect.php';

// SQL to create the password_reset table
$sql = "CREATE TABLE IF NOT EXISTS password_reset (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expiry DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_type ENUM('tenant', 'lessor') NOT NULL
)";

// Styling for better presentation
echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Create Password Reset Table</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            margin: 20px;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        h1 {
            color: #2c3e50;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .instruction {
            background-color: #e2f0fd;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        code {
            background-color: #f8f9fa;
            padding: 2px 4px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <h1>Password Reset Table Creation</h1>";

// Execute the query
if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>
        <strong>Success!</strong> Table 'password_reset' created successfully or already exists.
    </div>";
    
    // Check if the table exists
    $tableExists = $conn->query("SHOW TABLES LIKE 'password_reset'")->num_rows > 0;
    if ($tableExists) {
        echo "<div class='success'>
            <strong>Confirmed:</strong> The 'password_reset' table exists in the database.
        </div>";
    }
    
    echo "<div class='instruction'>
        <p><strong>Next Steps to Enable the Password Reset Functionality:</strong></p>
        <ol>
            <li>The password reset table has been created successfully. Now you need to configure the email settings.</li>
            <li>Open the file <code>send_reset_otp.php</code> in your code editor and locate the email configuration section.</li>
            <li>Replace these two lines with your Gmail credentials:
                <pre style='background-color: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;'>
$mail->Username = 'your_email@gmail.com'; // Replace with your Gmail address
$mail->Password = 'your_app_password';    // Replace with your App Password</pre>
            </li>
            <li>You must use an <strong>App Password</strong> for Gmail, not your regular password. To get an App Password:
                <ul style='margin-top: 5px;'>
                    <li>Go to your <a href='https://myaccount.google.com' target='_blank'>Google Account</a></li>
                    <li>Go to Security → 2-Step Verification (enable if not already)</li>
                    <li>Scroll down to 'App passwords' and click on it</li>
                    <li>Create a new app password for 'Mail' and your application</li>
                    <li>Copy the 16-character password Google provides</li>
                </ul>
            </li>
            <li>Also update the <code>setFrom()</code> line with the same email address</li>
            <li>Once configured, you can <a href='forgotpassword.php'>go to the Forgot Password page</a> and try the password reset process.</li>
        </ol>
    </div>";

    // Add index for faster lookups
    $sql_index = "CREATE INDEX idx_email_token ON password_reset(email, token)";
    try {
        $conn->query($sql_index);
        echo "<div class='success'>
            <strong>Success!</strong> Index 'idx_email_token' created successfully.
        </div>";
    } catch (Exception $e) {
        // Index might already exist, ignore error
    }
} else {
    echo "<div class='error'>
        <strong>Error:</strong> " . $conn->error . "
    </div>";
}

echo "</body></html>";

// Close the connection
$conn->close();
?> 