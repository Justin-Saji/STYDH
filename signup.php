<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");

// Check for connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// Function to validate name
function validateName($name) {
    if (empty(trim($name))) return "Name is required";
    if (str_word_count(trim($name)) < 2) return "Please enter your full name";
    if (!preg_match("/^[A-Za-z\s]+$/", $name)) return "Name should only contain letters and spaces";
    return "";
}

// Function to validate email
function validateEmail($email) {
    if (empty(trim($email))) return "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return "Please enter a valid email address";
    if (!preg_match("/@gmail\.com$/", $email)) return "Email must be a Gmail address";
    return "";
}

// Function to validate phone number
function validatePhone($phone) {
    $cleanedPhone = str_replace(' ', '', $phone);
    if (empty($cleanedPhone)) return "Phone number is required";
    if (strlen($cleanedPhone) !== 10) return "Phone number must be exactly 10 digits";
    if (!preg_match("/^[7-9][0-9]{9}$/", $cleanedPhone)) return "Phone number must start with 7, 8, or 9";
    return "";
}

// Function to validate password
function validatePassword($password) {
    if (empty($password)) return "Password is required";
    if (strlen($password) < 8) return "Password must be at least 8 characters long";
    if (!preg_match("/[A-Z]/", $password)) return "Password must contain at least one uppercase letter";
    if (!preg_match("/[a-z]/", $password)) return "Password must contain at least one lowercase letter";
    if (!preg_match("/[0-9]/", $password)) return "Password must contain at least one number";
    if (!preg_match("/[!@#$%^&*()\-_=+{};:,<.>]/", $password)) return "Password must contain at least one special character";
    return "";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    $errors['name'] = validateName($name);
    $errors['email'] = validateEmail($email);
    $errors['phone'] = validatePhone($phone);
    $errors['password'] = validatePassword($password);
    if ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match";
    }
    
    if (empty(array_filter($errors))) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO tenant (full_name, email, phone_no, password) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("ssss", $name, $email, $phone, $hashedPassword);
            if ($stmt->execute()) {
                $_SESSION['registration_success'] = true;
                header("Location: login.php");
                exit();
            } else {
                $errors['general'] = "Registration failed. Please try again.";
            }
            $stmt->close();
        } else {
            $errors['general'] = "Error preparing statement: " . $conn->error;
        }
    }
}
$conn->close();

echo '<script src="notifications.js"></script>';
echo '<script>
document.addEventListener("DOMContentLoaded", function() {
    triggerNotification("signup");
});
</script>';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Straight To Your Dream Home</title>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body, html {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: url("Sign Up.jpg") no-repeat center center;
            background-size: cover;
            backdrop-filter: blur(10px);
        }

        .form-container {
            width: 500px;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            text-align: left;
        }

        .form-container h2 {
            margin-bottom: 1.5rem;
            color: #2c3e50;
            text-align: center;
            font-size: 24px;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #020202;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group input:focus {
            border-color: #3498db;
            outline: none;
        }

        .auth-button {
            width: 100%;
            padding: 0.8rem;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .auth-button:hover {
            background-color: #2980b9;
            box-shadow: 0 4px 8px rgba(52, 152, 219, 0.4);
        }

        .toggle-link {
            margin-top: 1rem;
            display: inline-block;
            color: #3498db;
            text-decoration: none;
            font-size: 20px;
            justify-content: center;
        }

        .toggle-link:hover {
            color: #2980b9;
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

        .google-btn {
            display: none;
        }

        .or-divider {
            text-align: center;
            margin: 15px 0;
            color: #757575;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2 style="display: block; visibility: visible; margin-bottom: 1.5rem; color: #2c3e50; text-align: center; font-size: 24px;">Tenant Sign Up</h2>
        
        <?php if (isset($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>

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

        <form id="signupForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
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

            <button type="submit" class="auth-button">Sign Up</button>
        </form>
        <br>
        <p style="text-align: center;">Already have an account? <a href="login.php" class="toggle-link">Login</a></p>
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
                        break;
                    case 'confirm_password':
                        errorMessage = validateConfirmPassword(input.value);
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
    </script>
    <script>
    function handleGoogleSignIn(response) {
        if (!response.credential) {
            console.error('No credential received');
            return;
        }

        // Send the credential to your backend
        fetch('google-signin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'credential=' + encodeURIComponent(response.credential)
        })
        .then(response => response.json())
        .then(data => {
            console.log('Server response:', data);
            if (data.success) {
                window.location.href = 'home.php'; // Redirect to home page after successful sign-in
            } else {
                throw new Error(data.message || 'Sign-in failed');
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