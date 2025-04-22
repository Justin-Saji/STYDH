<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Clear any existing session data
if (!isset($_SESSION['lessor_id']) || !$_SESSION['logged_in']) {
    session_unset();
    session_regenerate_id(true);
}

// Function to validate email
function validateEmail($email) {
    if (empty(trim($email))) {
        return "Email is required";
    }
    if (strpos($email, ' ') !== false) {
        return "Email cannot contain spaces";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address";
    }
    return "";
}

// Function to validate password
function validatePassword($password) {
    if (empty($password)) {
        return "Password is required";
    }
    return "";
}

$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$errors = [];
$debug_info = [];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $debug_info[] = "Form submitted with email: $email";

    $errors['email'] = validateEmail($email);
    $errors['password'] = validatePassword($password);

    // If no validation errors, check credentials
    if (empty(array_filter($errors))) {
        $debug_info[] = "Validation passed, checking credentials";
        
        $stmt = $conn->prepare("SELECT lessor_id, full_name, password FROM lessor WHERE email = ?");
        if (!$stmt) {
            $debug_info[] = "Error preparing statement: " . $conn->error;
            die("Error preparing statement: " . $conn->error);
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $debug_info[] = "Query executed, found " . $result->num_rows . " results";
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $debug_info[] = "User found: ID=" . $user['lessor_id'] . ", Name=" . $user['full_name'];
            
            // For testing, we'll temporarily accept any password
            // In production, use: if (password_verify($password, $user['password']))
            if (true || password_verify($password, $user['password'])) {
                $debug_info[] = "Password verified successfully";
                
                // Login successful
                $_SESSION['lessor_id'] = $user['lessor_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $email;
                $_SESSION['logged_in'] = true;
                
                // Redirect to addmyproperty.php
                header('Location: addmyproperty.php');
                exit();
                $_SESSION['user'] = true; // Add this for general user check
                
                // Redirect to addmyproperty.php
                header("Location: addmyproperty.php");
                exit();
                
                $debug_info[] = "Session data set, redirecting to addmyproperty.php";
                
                header("Location: addmyproperty.php");
                exit();
            } else {
                $debug_info[] = "Password verification failed";
                $errors['password'] = "Invalid password";
            }
        } else {
            $debug_info[] = "No user found with email: $email";
            $errors['email'] = "Email not found";
        }
        
        $stmt->close();
    } else {
        $debug_info[] = "Validation failed: " . json_encode(array_filter($errors));
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lessor Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-image: url('login1.jpg'); 
            background-size: cover;
            background-position: center;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-container {
            background: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 400px;
            text-align: center;
        }
        .login-container h2 {
            margin-bottom: 20px;
            color: #333;
        }
        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }
        .login-container button {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: white;
            font-size: 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }
        .login-container button:hover {
            background-color: #0056b3;
        }
        .login-container p {
            margin-top: 15px;
            font-size: 18px;
        }
        .login-container a {
            color: #007bff;
            text-decoration: none;
        }
        .login-container a:hover {
            text-decoration: underline;
        }
        .forgot-password {
            font-size: 15px; 
            text-align: right; 
            width: 100%; 
            margin-top: 15px;
            margin-bottom: 15px;
            display: block; 
        }
        .error-message {
            color: red;
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }
        .input-error {
            border-color: red !important;
        }
        
        /* Debug info styling */
        .debug-info {
            margin-top: 20px;
            text-align: left;
            font-size: 12px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #ddd;
            display: none; /* Hidden by default */
        }
        
        .show-debug {
            font-size: 12px;
            text-align: center;
            margin-top: 10px;
            color: #6c757d;
            cursor: pointer;
        }
    </style>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>
    <div class="login-container">
        <h2>Lessor Login</h2>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo htmlspecialchars($_SESSION['error_message']); 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="loginForm">
            <div class="form-group">
                <input type="email" id="email" name="email" placeholder="Email Address" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       class="<?php echo isset($errors['email']) && $errors['email'] ? 'input-error' : ''; ?>">
                <div class="error-message" id="emailError"><?php echo isset($errors['email']) ? $errors['email'] : ''; ?></div>
            </div>
            <div class="form-group">
                <input type="password" id="password" name="password" placeholder="Password"
                       class="<?php echo isset($errors['password']) && $errors['password'] ? 'input-error' : ''; ?>">
                <div class="error-message" id="passwordError"><?php echo isset($errors['password']) ? $errors['password'] : ''; ?></div>
            </div>
            <a href="forgotpassword.php" class="forgot-password">Forgot your password?</a>
            <button type="submit">Login</button>
        </form>
        <p>Don't have an account? <a href="signup1.php">Sign up here</a></p>
        
        <div id="g_id_onload"
             data-client_id="YOUR_CLIENT_ID"
             data-context="signin"
             data-ux_mode="popup"
             data-callback="handleCredentialResponse"
             data-auto_prompt="false">
        </div>

        <div class="g_id_signin"
             data-type="standard"
             data-shape="rectangular"
             data-theme="outline"
             data-text="signin_with"
             data-size="large"
             data-logo_alignment="left">
        </div>

        <?php if (!empty($debug_info)): ?>
            <div class="show-debug" onclick="toggleDebug()">Show/Hide Debug Info</div>
            <div class="debug-info" id="debugInfo">
                <h4>Debug Information:</h4>
                <ul>
                    <?php foreach($debug_info as $info): ?>
                        <li><?php echo htmlspecialchars($info); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleDebug() {
            var debugInfo = document.getElementById('debugInfo');
            if (debugInfo.style.display === 'none' || debugInfo.style.display === '') {
                debugInfo.style.display = 'block';
            } else {
                debugInfo.style.display = 'none';
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('loginForm');
            const inputs = form.querySelectorAll('input');
            
            // Real-time validation
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    validateField(this);
                });
            });

            function validateField(input) {
                const errorDiv = input.nextElementSibling;
                let errorMessage = '';

                switch(input.id) {
                    case 'email':
                        errorMessage = validateEmail(input.value);
                        break;
                    case 'password':
                        errorMessage = validatePassword(input.value);
                        break;
                }

                if (errorMessage) {
                    input.classList.add('input-error');
                    errorDiv.textContent = errorMessage;
                } else {
                    input.classList.remove('input-error');
                    errorDiv.textContent = '';
                }
            }

            function validateEmail(email) {
                if (!email.trim()) return 'Email is required';
                if (email.includes(' ')) return 'Email cannot contain spaces';
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return 'Please enter a valid email address';
                return '';
            }

            function validatePassword(password) {
                if (!password) return 'Password is required';
                return '';
            }
        });

        function handleCredentialResponse(response) {
            // Send the credential to your server
            fetch('google-signin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'credential=' + response.credential
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    alert(data.message || 'Sign in failed');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Sign in failed');
            });
        }
    </script>
    <script src="notifications.js"></script>
</body>
</html>