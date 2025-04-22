<?php
session_start();

// Include PHPMailer files
require 'PHPMailer-6.8.1/src/Exception.php';
require 'PHPMailer-6.8.1/src/PHPMailer.php';
require 'PHPMailer-6.8.1/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Database connection
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");

// Check for connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if email is set in session
if (!isset($_SESSION['reset_email'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$email = $_SESSION['reset_email'];

// Generate and send OTP
if (!isset($_SESSION['otp_sent']) || isset($_POST['resend_otp'])) {
    // Generate OTP
    $otp = rand(100000, 999999);
    $_SESSION['reset_otp'] = $otp;
    $_SESSION['otp_expiry'] = time() + (15 * 60); // 15 minutes expiry
    
    // Send OTP via email
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'justinsaji2027@mca.ajce.in';
        $mail->Password = 'ecou lpts ystn rrph';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Enable debug mode
        $mail->SMTPDebug = 2; // Enable verbose debug output
        $mail->Debugoutput = 'error_log'; // Write to error log
        
        // Recipients
        $mail->setFrom('justinsaji2027@mca.ajce.in', 'STYDH Support');
        $mail->addAddress($email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset OTP';
        $mail->Body = "Your OTP for password reset is: <b>$otp</b><br>This OTP will expire in 15 minutes.";
        
        $mail->send();
        $_SESSION['otp_sent'] = true;
        $success = "OTP has been sent to your email";
    } catch (Exception $e) {
        $error = "Error sending email: {$mail->ErrorInfo}";
    }
}

// Verify OTP
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_otp'])) {
    $entered_otp = trim($_POST['otp']);
    
    if (!isset($_SESSION['reset_otp']) || !isset($_SESSION['otp_expiry'])) {
        $error = "OTP has expired. Please request a new one.";
    } elseif (time() > $_SESSION['otp_expiry']) {
        $error = "OTP has expired. Please request a new one.";
        unset($_SESSION['reset_otp']);
        unset($_SESSION['otp_expiry']);
    } elseif ((string)$entered_otp === (string)$_SESSION['reset_otp']) {
        $_SESSION['otp_verified'] = true;
        unset($_SESSION['reset_otp']);
        unset($_SESSION['otp_expiry']);
        header("Location: resetpassword.php");
        exit();
    } else {
        $error = "Invalid OTP. You entered: " . $entered_otp . ", Expected: " . $_SESSION['reset_otp'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | STYDH</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        
        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }
        
        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        button:hover {
            background: #2980b9;
        }
        
        .resend-btn {
            background: #95a5a6;
        }
        
        .resend-btn:hover {
            background: #7f8c8d;
        }
        
        .error-message {
            color: #e74c3c;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .success-message {
            color: #2ecc71;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Verify OTP</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="otp">Enter OTP</label>
                <input type="text" id="otp" name="otp" required maxlength="6" pattern="[0-9]{6}" title="Please enter 6 digits">
            </div>
            
            <button type="submit" name="verify_otp">Verify OTP</button>
        </form>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <button type="submit" name="resend_otp" class="resend-btn">Resend OTP</button>
        </form>
    </div>
</body>
</html>
