<?php
session_start();
require_once __DIR__ . '/db_connect.php'; // Database connection

if (isset($_POST['credential'])) {
    $id_token = $_POST['credential'];
    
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
        
        // Verify email is verified by Google
        if (!isset($payload['email_verified']) || !$payload['email_verified']) {
            throw new Exception('Email not verified by Google');
        }

        // Check if user exists in the lessor table
        $query = "SELECT * FROM lessor WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Lessor exists, log them in
            $user = $result->fetch_assoc();
            $_SESSION['lessor_id'] = $user['lessor_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['logged_in'] = true;
            $_SESSION['user'] = true;
            
            $response = [
                'success' => true,
                'redirect' => 'addmyproperty.php',
                'message' => 'Login successful.'
            ];
        } else {
            // Create new lessor
            $insert = "INSERT INTO lessor (full_name, email) VALUES (?, ?)";
            $stmt = $conn->prepare($insert);
            $stmt->bind_param('ss', $name, $email);
            
            if ($stmt->execute()) {
                $lessor_id = $stmt->insert_id;
                
                // Set session variables
                $_SESSION['lessor_id'] = $lessor_id;
                $_SESSION['full_name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['logged_in'] = true;
                $_SESSION['user'] = true;
                
                $response = [
                    'success' => true,
                    'redirect' => 'addmyproperty.php',
                    'message' => 'Account created successfully.'
                ];
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Error creating account. Please try again.'
                ];
            }
        }
    } catch (Exception $e) {
        error_log($e->getMessage());
        $response = [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lessor Signup - Straight To Your Dream Home</title>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <meta name="google-signin-client_id" content="994385547110-vpp37os9gsaf6ndiapala4jp6m8d8264.apps.googleusercontent.com">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-image: url('signup1.jpg'); 
            background-size: cover;
            background-position: center;
        }
        .signup-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 450px;
            text-align: center;
        }
        .signup-container h2 {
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
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }
        .signup-container button {
            width: 100%;
            padding: 12px;
            background-color: #34a6c9;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }
        .signup-container button:hover {
            background-color: #2b81b3;
        }
        .error-message {
            color: red;
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }
        .input-error {
            border-color: red !important;
        }
        .success-message {
            color: green;
            text-align: center;
            margin-bottom: 1rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <h2>Lessor Signup</h2>
        
        <!-- Google Sign In button -->
        <div id="g_id_onload"
             data-client_id="994385547110-vpp37os9gsaf6ndiapala4jp6m8d8264.apps.googleusercontent.com"
             data-context="signup"
             data-ux_mode="popup"
             data-callback="handleGoogleSignIn"
             data-auto_prompt="false">
        </div>

        <div class="g_id_signin"
             data-type="standard"
             data-shape="rectangular"
             data-theme="outline"
             data-text="signup_with"
             data-size="large"
             data-logo_alignment="left"
             data-width="100%">
        </div>

        <div style="text-align: center; margin: 15px 0;">OR</div>
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="signupForm">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" 
                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                       class="<?php echo isset($errors['name']) && $errors['name'] ? 'input-error' : ''; ?>">
                <div class="error-message"><?php echo isset($errors['name']) ? $errors['name'] : ''; ?></div>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Enter your Gmail address"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       class="<?php echo isset($errors['email']) && $errors['email'] ? 'input-error' : ''; ?>">
                <div class="error-message"><?php echo isset($errors['email']) ? $errors['email'] : ''; ?></div>
            </div>

            <div class="form-group">
                <label for="phone">Phone No:</label>
                <input type="tel" id="phone" name="phone" placeholder="Enter your 10-digit phone number"
                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                       class="<?php echo isset($errors['phone']) && $errors['phone'] ? 'input-error' : ''; ?>">
                <div class="error-message"><?php echo isset($errors['phone']) ? $errors['phone'] : ''; ?></div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password"
                       class="<?php echo isset($errors['password']) && $errors['password'] ? 'input-error' : ''; ?>">
                <div class="error-message"><?php echo isset($errors['password']) ? $errors['password'] : ''; ?></div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password"
                       class="<?php echo isset($errors['confirm_password']) && $errors['confirm_password'] ? 'input-error' : ''; ?>">
                <div class="error-message"><?php echo isset($errors['confirm_password']) ? $errors['confirm_password'] : ''; ?></div>
            </div>

            <button type="submit">Sign Up</button>
        </form>
        <p>Already have an account? <a href="login1.php">Login here</a></p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('signupForm');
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
                    case 'name':
                        errorMessage = validateName(input.value);
                        break;
                    case 'email':
                        errorMessage = validateEmail(input.value);
                        break;
                    case 'phone':
                        errorMessage = validatePhone(input.value);
                        break;
                    case 'password':
                        errorMessage = validatePassword(input.value);
                        // Also validate confirm password when password changes
                        const confirmInput = document.getElementById('confirm_password');
                        if (confirmInput.value) {
                            validateField(confirmInput);
                        }
                        break;
                    case 'confirm_password':
                        errorMessage = validateConfirmPassword(input.value);
                        break;
                }

                if (errorMessage) {
                    input.classList.add('input-error');
                    errorDiv.textContent = errorMessage;
                    errorDiv.style.color = 'red';
                    errorDiv.style.fontSize = '0.8rem';
                    errorDiv.style.marginTop = '0.25rem';
                } else {
                    input.classList.remove('input-error');
                    errorDiv.textContent = '';
                }
            }

            function validateName(name) {
                if (!name.trim()) return 'Name is required';
                if (name.trim().split(' ').length < 2) return 'Please enter your full name';
                if (!/^[A-Za-z\s]+$/.test(name)) return 'Name should only contain letters and spaces';
                return '';
            }

            function validateEmail(email) {
                if (!email.trim()) return 'Email is required';
                if (email.includes(' ')) return 'Email cannot contain spaces';
                if (!/@gmail\.com$/.test(email)) return 'Email must be a Gmail address';
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return 'Please enter a valid email address';
                return '';
            }

            function validatePhone(phone) {
                const cleanedPhone = phone.replace(/\s/g, '');
                if (!cleanedPhone) return 'Phone number is required';
                if (cleanedPhone.length !== 10) return 'Phone number must be exactly 10 digits';
                if (!/^[7-9][0-9]{9}$/.test(cleanedPhone)) return 'Phone number must start with 7, 8, or 9';
                return '';
            }

            function validatePassword(password) {
                if (!password) return 'Password is required';
                if (password.length < 8) return 'Password must be at least 8 characters long';
                if (!/[A-Z]/.test(password)) return 'Password must contain at least one uppercase letter';
                if (!/[a-z]/.test(password)) return 'Password must contain at least one lowercase letter';
                if (!/[0-9]/.test(password)) return 'Password must contain at least one number';
                if (!/[!@#$%^&*()\-_=+{};:,<.>]/.test(password)) return 'Password must contain at least one special character';
                return '';
            }

            function validateConfirmPassword(confirmPassword) {
                const password = document.getElementById('password').value;
                if (!confirmPassword) return 'Please confirm your password';
                if (password !== confirmPassword) return 'Passwords do not match';
                return '';
            }
        });

        function handleGoogleSignIn(response) {
            if (!response.credential) {
                console.error('No credential received');
                return;
            }

            console.log('Sending credential to backend...');
            
            // Send the credential to your backend
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'credential=' + encodeURIComponent(response.credential)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                console.log('Raw response:', response);
                return response.text().then(text => {
                    console.log('Response text:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Failed to parse JSON:', text);
                        throw new Error('Invalid JSON response');
                    }
                });
            })
            .then(data => {
                console.log('Parsed response:', data);
                if (data.success) {
                    window.location.href = data.redirect || 'addmyproperty.php';
                } else {
                    alert(data.message || 'Failed to sign in with Google');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to sign in with Google. Please try again.');
            });
        }
    </script>
</body>
</html>
