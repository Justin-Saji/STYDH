<?php
session_start();

// Check if user is logged in and determine user type
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php"); // Redirect to login page instead of profile.php
    exit();
}

require_once 'db_connect.php';

// Determine if user is tenant or lessor and get correct ID
$user_id = null;
$user_type = null;
if (isset($_SESSION['tenant_id'])) {
    $user_id = $_SESSION['tenant_id'];
    $user_type = 'tenant';
} elseif (isset($_SESSION['lessor_id'])) {
    $user_id = $_SESSION['lessor_id'];
    $user_type = 'lessor';
} else {
    header("Location: profile.php");
    exit();
}

// Initialize variables for form data
$full_name = '';
$email = '';
$phone_number = '';
$state = '';
$country = '';
$district = '';
$profile_picture = 'default_profile.jpg';

// Check if profile exists in the database
if ($user_type === 'tenant') {
    $stmt = $conn->prepare("SELECT full_name, email, phone_no, state, country, district, profile_picture FROM tenant WHERE tenant_id = ?");
    $stmt->bind_param("i", $user_id);
} else {
    $stmt = $conn->prepare("SELECT full_name, email, phone_no, state, country, district, profile_picture FROM lessor WHERE lessor_id = ?");
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $profile = $result->fetch_assoc();
    $full_name = $profile['full_name'] ?? '';
    $email = $profile['email'] ?? '';
    $phone_number = $profile['phone_no'] ?? '';
    $state = $profile['state'] ?? '';
    $country = $profile['country'] ?? '';
    $district = $profile['district'] ?? '';
    $profile_picture = $profile['profile_picture'] ?? 'default_profile.jpg';
}
$stmt->close();

// Add this after session_start()
$error_message = '';
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
    // Get form data
        $state = trim($_POST['state'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $profile_picture = $_POST['existing_profile_picture'] ?? 'default_profile.jpg';

    // Handle profile picture upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
            
            // Create uploads directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Generate unique filename
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $file_name = $user_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $file_name;

            // Move uploaded file
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                // Delete old profile picture if it exists and is not the default
                if ($profile_picture !== 'default_profile.jpg' && file_exists($profile_picture)) {
                    unlink($profile_picture);
                }
            $profile_picture = $upload_path;
        }
    }

        // Update the appropriate table based on user type
        if ($user_type === 'tenant') {
            $stmt = $conn->prepare("UPDATE tenant SET 
                state = ?,
                country = ?,
                district = ?,
                profile_picture = ?
                WHERE tenant_id = ?");
    } else {
            $stmt = $conn->prepare("UPDATE lessor SET 
                state = ?,
                country = ?,
                district = ?,
                profile_picture = ?
                WHERE lessor_id = ?");
        }
        
        $stmt->bind_param("ssssi", 
            $state,
            $country,
            $district,
            $profile_picture,
            $user_id
        );

    if ($stmt->execute()) {
            $_SESSION['success_message'] = "Profile Updated Successfully!";
        } else {
            throw new Exception("Error updating profile: " . $stmt->error);
        }

        $stmt->close();
        header("Location: profile.php");
        exit();

    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header("Location: profile.php");
        exit();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile | Straight To Your Dream Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .profile-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            position: relative;
            transition: transform 0.3s ease;
        }

        

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-header h2 {
            color:rgb(86, 147, 209);
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .profile-picture-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-picture-label-text {
            color: #34495e;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 10px;
            text-align: center;
            display: block;
        }

        .profile-picture-label-text i {
            margin-right: 5px;
        }

        .profile-picture-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .profile-picture {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #fff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: filter 0.3s ease;
            background-color: #f5f5f5;
        }

        .profile-picture-label {
            display: block;
            position: relative;
            width: 100%;
            height: 100%;
            cursor: pointer;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            opacity: 0;
            transition: opacity 0.3s ease;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
        }

        .overlay i {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .overlay span {
            font-size: 12px;
            text-align: center;
        }

        .profile-picture-label:hover .overlay {
            opacity: 1;
        }

        .profile-picture-label:hover .profile-picture {
            filter: blur(2px);
        }

        .file-input {
            display: none;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #34495e;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #fff;
        }

        .form-group input:focus {
            border-color: #5395cc;
            box-shadow: 0 0 0 3px rgba(83, 149, 204, 0.2);
            outline: none;
        }

        .form-group i {
            position: absolute;
            right: 15px;
            top: 40px;
            color: #95a5a6;
        }

        .upload-btn-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .btn {
            width: 100%;
            padding: 15px;
            background: #5395cc;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn:hover {
            background: #4682b4;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(70, 130, 180, 0.4);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            margin-top: 20px;
            color: #5395cc;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-link i {
            margin-right: 5px;
        }

        .back-link:hover {
            color: #4682b4;
            transform: translateX(-5px);
        }

        .success-message {
            background: #2ecc71;
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        /* Remove the old file input field from the form */
        .form-group:has(input[type="file"]) {
            display: none;
        }

        .popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .popup-content {
            position: relative;
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 400px;
            text-align: center;
            animation: slideIn 0.3s ease;
        }

        .popup-close {
            position: absolute;
            right: 10px;
            top: 5px;
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .popup-close:hover {
            color: #555;
        }

        @keyframes slideIn {
            from {transform: translateY(-100px); opacity: 0;}
            to {transform: translateY(0); opacity: 1;}
        }

        .error-message {
            background: #e74c3c;
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
            animation: slideDown 0.5s ease;
        }

        .error-message.show {
            display: block;
        }

        .readonly-field {
            background-color: #f5f5f5 !important;
            cursor: not-allowed;
            color: #666;
        }

        .readonly-field:focus {
            border-color: #e0e0e0 !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body>
    <div id="popup" class="popup" style="display: none;">
        <div class="popup-content">
            <span class="popup-close">&times;</span>
            <p id="popup-message"></p>
        </div>
    </div>
    <div class="profile-container">
        <div class="profile-header">
            <h2>Seller Profile</h2>
            <p>Manage your personal information</p>
            <p class="locked-fields-note" style="color: #666; font-size: 0.9em; margin-top: 10px;">
                <i class="fas fa-lock"></i> Full Name, Email and Phone Number cannot be changed. Please contact support or logout and create a new account if you need to update these fields.
            </p>
        </div>
        
        <div id="successMessage" class="success-message" style="display: none;">
            Profile updated successfully!
        </div>

        <?php if (!empty($error_message)): ?>
        <div class="error-message" style="display: block;">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>

        <div class="profile-picture-section">
            <div class="profile-picture-label-text">
                <i class="fas fa-image"></i> Profile Picture
            </div>
            <div class="profile-picture-container">
                <label for="profile_picture" class="profile-picture-label">
                    <img src="<?php echo htmlspecialchars($profile_picture); ?>" 
                         class="profile-picture">
                    <div class="overlay">
                        <i class="fas fa-camera"></i>
                        <span>Change Photo</span>
                    </div>
                </label>
                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="file-input">
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data" id="profileForm">
            <!-- Add a hidden input for the profile picture -->
            <input type="hidden" name="existing_profile_picture" value="<?php echo htmlspecialchars($profile_picture); ?>">
            <div class="form-group">
                <label for="full_name"><i class="fas fa-user"></i> Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" readonly class="readonly-field">
            </div>

            <div class="form-row">
            <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" readonly class="readonly-field">
            </div>

            <div class="form-group">
                    <label for="phone_number"><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($phone_number); ?>" readonly class="readonly-field">
                </div>
            </div>

            <div class="form-row">
            <div class="form-group">
                    <label for="state"><i class="fas fa-map-marker-alt"></i> State</label>
                    <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($state); ?>" placeholder="Enter your state">
            </div>

            <div class="form-group">
                    <label for="country"><i class="fas fa-globe"></i> Country</label>
                    <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($country); ?>" placeholder="Enter your country">
            </div>
            </div>

            <div class="form-group">
                <label for="district"><i class="fas fa-city"></i> District</label>
                <input type="text" id="district" name="district" value="<?php echo htmlspecialchars($district); ?>" placeholder="Enter your district">
            </div>

            <button type="submit" class="btn">Save</button>
        </form>
        <a href="home.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

    <script>
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const successMessage = document.getElementById('successMessage');
            successMessage.style.display = 'block';
            setTimeout(() => {
                successMessage.style.display = 'none';
            }, 3000);
        });

        // Update the JavaScript for image preview
        document.getElementById('profile_picture').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const maxSize = 5 * 1024 * 1024; // 5MB

            if (file) {
                if (!file.type.startsWith('image/')) {
                    alert('Please select an image file');
                    this.value = '';
                    return;
                }
                
                if (file.size > maxSize) {
                    alert('File size must be less than 5MB');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    document.querySelector('.profile-picture').src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Check for success message in PHP session
            <?php if (isset($_SESSION['success_message'])): ?>
            showPopup("<?php echo $_SESSION['success_message']; ?>");
            <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
        });

        function showPopup(message) {
            const popup = document.getElementById('popup');
            const popupMessage = document.getElementById('popup-message');
            popupMessage.textContent = message;
            popup.style.display = 'block';

            // Close popup when clicking the close button
            document.querySelector('.popup-close').onclick = function() {
                popup.style.display = 'none';
            }

            // Close popup when clicking outside
            window.onclick = function(event) {
                if (event.target == popup) {
                    popup.style.display = 'none';
                }
            }

            // Automatically close after 3 seconds
            setTimeout(() => {
                popup.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>