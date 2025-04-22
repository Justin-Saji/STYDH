<?php
session_start();

// Check if user is logged in and has the update_phone flag
if (!isset($_SESSION['lessor_id']) || !isset($_SESSION['update_phone'])) {
    header("Location: addmyproperty.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "straight_to_your_dream_home");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$errors = [];
$success = false;

// Function to validate phone number
function validatePhone($phone) {
    $cleanedPhone = str_replace(' ', '', $phone);
    if (empty($cleanedPhone)) return "Phone number is required";
    if (strlen($cleanedPhone) !== 10) return "Phone number must be exactly 10 digits";
    if (!preg_match("/^[7-9][0-9]{9}$/", $cleanedPhone)) return "Phone number must start with 7, 8, or 9";
    return "";
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = $_POST['phone'] ?? '';
    
    // Validate phone
    $phone_error = validatePhone($phone);
    
    if (empty($phone_error)) {
        // Update phone number in database
        $stmt = $conn->prepare("UPDATE lessor SET phone_no = ? WHERE lessor_id = ?");
        $stmt->bind_param("si", $phone, $_SESSION['lessor_id']);
        
        if ($stmt->execute()) {
            // Remove update_phone flag and redirect
            unset($_SESSION['update_phone']);
            $success = true;
            
            // Redirect after 2 seconds
            header("Refresh: 2; URL=addmyproperty.php");
        } else {
            $errors['general'] = "Failed to update phone number.";
        }
        
        $stmt->close();
    } else {
        $errors['phone'] = $phone_error;
    }
}

$source = isset($_GET['source']) ? $_GET['source'] : '';
$welcome_message = ($source === 'google') ? 
    'Thank you for signing up with Google as a Lessor! Please update your phone number to complete your profile.' : 
    'Please update your phone number.';

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profile - Straight To Your Dream Home</title>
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
            background-color: #f5f5f5;
        }

        .form-container {
            width: 500px;
            padding: 2rem;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            text-align: left;
        }

        .form-container h2 {
            margin-bottom: 1rem;
            color: #2c3e50;
            text-align: center;
            font-size: 24px;
        }
        
        .welcome-message {
            margin-bottom: 1.5rem;
            color: #555;
            text-align: center;
            font-size: 16px;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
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
            border-color: #34a6c9;
            outline: none;
        }

        .update-button {
            width: 100%;
            padding: 0.8rem;
            background-color: #34a6c9;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .update-button:hover {
            background-color: #2b81b3;
            box-shadow: 0 4px 8px rgba(43, 129, 179, 0.4);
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
            margin-bottom: 1.5rem;
            padding: 10px;
            font-weight: bold;
            background-color: rgba(46, 204, 113, 0.1);
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Update Your Lessor Profile</h2>
        
        <p class="welcome-message"><?php echo $welcome_message; ?></p>
        
        <?php if ($success): ?>
            <div class="success-message">
                Your phone number has been updated successfully! Redirecting to property management page...
            </div>
        <?php endif; ?>
        
        <?php if (isset($errors['general'])): ?>
            <div class="error-message" style="text-align: center; margin-bottom: 15px;">
                <?php echo $errors['general']; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="Enter your 10-digit phone number (e.g., 9876543210)"
                       class="<?php echo isset($errors['phone']) ? 'input-error' : ''; ?>">
                <div class="error-message"><?php echo isset($errors['phone']) ? $errors['phone'] : ''; ?></div>
                <small style="color: #666; font-size: 12px; margin-top: 4px; display: block;">
                    Must be 10 digits starting with 7, 8, or 9
                </small>
            </div>
            
            <button type="submit" class="update-button">Update Profile</button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const phoneInput = document.getElementById('phone');
            const errorDiv = document.querySelector('.error-message');
            
            phoneInput.addEventListener('input', function() {
                const phone = this.value.replace(/\s/g, '');
                let isValid = true;
                let errorMessage = '';
                
                if (phone.length === 0) {
                    isValid = false;
                    errorMessage = 'Phone number is required';
                } else if (phone.length !== 10) {
                    isValid = false;
                    errorMessage = 'Phone number must be exactly 10 digits';
                } else if (!/^[7-9]/.test(phone)) {
                    isValid = false;
                    errorMessage = 'Phone number must start with 7, 8, or 9';
                }
                
                if (!isValid) {
                    this.classList.add('input-error');
                    errorDiv.textContent = errorMessage;
                } else {
                    this.classList.remove('input-error');
                    errorDiv.textContent = '';
                }
            });
        });
    </script>
</body>
</html> 