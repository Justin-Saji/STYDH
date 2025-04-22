<?php
session_start();
require_once 'db_connect.php';

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    header("Location: login.php");
    exit();
}

// Check if the database columns exist, if not create them
$column_check_query = "SHOW COLUMNS FROM tenant LIKE 'country'";
$column_exists = $conn->query($column_check_query)->num_rows > 0;

if (!$column_exists) {
    // Add new columns to tenant table if they don't exist
    $queries = [
        "ALTER TABLE tenant ADD COLUMN country VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE tenant ADD COLUMN state VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE tenant ADD COLUMN district VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE tenant ADD COLUMN address VARCHAR(255) DEFAULT NULL"
    ];
    
    foreach ($queries as $query) {
        $conn->query($query);
    }
}

// Check if favorites table exists, if not create it
$table_check_query = "SHOW TABLES LIKE 'favorites'";
$table_exists = $conn->query($table_check_query)->num_rows > 0;

if (!$table_exists) {
    // Create the favorites table if it doesn't exist
    $create_table_query = "CREATE TABLE favorites (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT(11) NOT NULL,
        property_id INT(11) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (tenant_id) REFERENCES tenant(tenant_id) ON DELETE CASCADE
    )";
    
    $conn->query($create_table_query);
}

// Get tenant information
$tenant_id = $_SESSION['tenant_id'];
$error_message = "";
$success_message = "";

// Handle profile update
if (isset($_POST['update_profile'])) {
    // Full name and email are locked and cannot be updated
    $phone_no = $_POST['phone'];
    $address = isset($_POST['address']) ? $_POST['address'] : '';
    $country = isset($_POST['country']) ? $_POST['country'] : '';
    $state = isset($_POST['state']) ? $_POST['state'] : '';
    $district = isset($_POST['district']) ? $_POST['district'] : '';
    
    // Start with update query without profile picture
    $query = "UPDATE tenant SET phone_no = ?, address = ?, country = ?, state = ?, district = ?";
    $params = array($phone_no, $address, $country, $state, $district);
    $types = "sssss";
    
    // Handle profile picture upload if exists
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        $filename = $_FILES['profile_picture']['name'];
        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed)) {
            $upload_dir = 'uploads/profiles/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $new_filename = 'tenant_' . $tenant_id . '_' . time() . '.' . $file_ext;
            $destination = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destination)) {
                // Add profile picture to query
                $query .= ", profile_picture = ?";
                $params[] = $destination;
                $types .= "s"; // Add another 's' for the profile picture parameter
            } else {
                $error_message = "Failed to upload profile picture.";
            }
        } else {
            $error_message = "Invalid file type. Allowed types: JPG, JPEG, PNG, GIF.";
        }
    }
    
    // Complete query with WHERE clause
    $query .= " WHERE tenant_id = ?";
    $params[] = $tenant_id;
    $types .= "i"; // Add 'i' for the integer tenant_id parameter
    
    // Prepare and execute query
    $stmt = $conn->prepare($query);
    
    // Use the spread operator to pass all elements of the params array as separate arguments
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        $success_message = "Profile updated successfully!";
    } else {
        $error_message = "Error updating profile: " . $conn->error;
    }
}

// Fetch current tenant data
$stmt = $conn->prepare("SELECT * FROM tenant WHERE tenant_id = ?");
$stmt->bind_param("i", $tenant_id);
$stmt->execute();
$result = $stmt->get_result();
$tenant = $result->fetch_assoc();

// Store in session
if ($tenant) {
    $_SESSION['full_name'] = $tenant['full_name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Profile | STYDH</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="back-button.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #f1c40f;
            --text-color: #2c3e50;
            --light-bg: #f5f6fa;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-color);
            line-height: 1.6;
        }

        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Header Styles */
        .profile-header {
            background: linear-gradient(to right, #3498db, rgb(80, 149, 196));
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .profile-header h1 {
            color: var(--white);
            font-size: 1.8rem;
            font-weight: 600;
            width: 100%;
            text-align: center;
            margin: 0;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 0.5rem 0;
            position: relative;
        }

        .navbar-left {
            width: 200px; /* Match width with user-info */
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            width: 200px; /* Fixed width to balance the layout */
            justify-content: flex-end;
        }

        .user-info img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }

        .user-info span {
            color: white;
            font-weight: 500;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .profile-btn {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .profile-btn:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 160px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 8px;
            overflow: hidden;
        }

        .dropdown-content a {
            color: var(--text-color);
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background-color 0.3s;
        }

        .dropdown-content a:hover {
            background-color: #f1f1f1;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #2ecc71;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #e74c3c;
        }

        /* Profile Content */
        .profile-content {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }

        .profile-sidebar {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .profile-picture-container {
            padding: 2rem;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #f5f6fa;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }

        .profile-stats {
            padding: 1.5rem;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .stat-item i {
            color: var(--secondary-color);
            font-size: 1.2rem;
            width: 25px;
            text-align: center;
        }

        .nav-links {
            list-style: none;
            padding: 0 1.5rem 1.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 0;
            color: var(--text-color);
            text-decoration: none;
            border-bottom: 1px solid #eee;
            transition: var(--transition);
        }

        .nav-link:hover {
            color: var(--secondary-color);
        }

        .nav-link i {
            width: 25px;
            text-align: center;
        }

        .profile-form-container {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 2rem;
        }

        .form-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .form-header h2 {
            color: var(--primary-color);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-header p {
            color: #666;
            margin-top: 0.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--secondary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .file-upload-container {
            border: 2px dashed #ddd;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            transition: var(--transition);
            position: relative;
        }

        .file-upload-container:hover {
            border-color: var(--secondary-color);
        }

        .upload-instructions {
            margin-top: 10px;
            font-size: 0.85rem;
            color: #666;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--secondary-color);
            color: var(--white);
        }

        .btn-danger {
            background: var(--accent-color);
            color: var(--white);
        }

        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .preview-container {
            margin-top: 1rem;
            display: none;
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
        }

        /* Responsive Design */
        @media (max-width: 900px) {
            .profile-content {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .profile-container {
                padding: 1rem;
            }

            .profile-header {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }

        /* Animations */
        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Back button overlay */
        .back-link {
            position: absolute;
            top: 15px;
            left: 15px;
            z-index: 100;
        }

        /* Locked field styles */
        .form-control.locked {
            background-color: #f5f5f5;
            color: #555;
            cursor: not-allowed;
            border-color: #ddd;
        }

        .locked-field-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.25rem;
            font-size: 0.8rem;
            color: #666;
        }

        .locked-field-info i {
            color: var(--accent-color);
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <!-- Profile Header -->
        <header class="profile-header">
            <a href="home.php" class="back-link">
                <div class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </div>
            </a>
            
            <div class="navbar">
                <div class="navbar-left"></div>
                <h1>Buyer Profile</h1>
                
                <div class="user-info">
                    <?php 
                    // Get profile picture
                    $profile_img = '';
                    
                    // Profile picture is already fetched in tenant data
                    if ($tenant && !empty($tenant['profile_picture']) && file_exists($tenant['profile_picture'])) {
                        $profile_img = $tenant['profile_picture'];
                    } else {
                        // Use default avatar if no profile picture is set
                        $name = urlencode($_SESSION['full_name'] ?? 'Tenant');
                        $profile_img = "https://ui-avatars.com/api/?name={$name}&background=4098e0&color=fff&bold=true&size=150";
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile"
                         onerror="this.src='https://ui-avatars.com/api/?name=Tenant&background=4098e0&color=fff&bold=true&size=150';">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Tenant'); ?></span>
                
                    <div class="dropdown">
                        <button class="profile-btn">
                            <i class="fas fa-user-circle"></i> Menu <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-content">
                            <a href="home.php"><i class="fas fa-home"></i> Dashboard</a>
                            <a href="favourites.php"><i class="fas fa-heart"></i> My Favorites</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Alert Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Content -->
        <div class="profile-content">
            <!-- Profile Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-picture-container">
                    <img src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile Picture" class="profile-picture"
                         onerror="this.src='https://ui-avatars.com/api/?name=Tenant&background=4098e0&color=fff&bold=true&size=150';">
                    <h3><?php echo htmlspecialchars($tenant['full_name'] ?? 'Tenant'); ?></h3>
                    <p><?php echo htmlspecialchars($tenant['email'] ?? ''); ?></p>
                </div>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <i class="fas fa-bookmark"></i>
                        <div>
                            <strong>Favorites</strong>
                            <p>
                                <?php
                                // Count favorites for this tenant
                                try {
                                    $favorites_count = 0;
                                    $stmt = $conn->prepare("SELECT COUNT(*) FROM favorites WHERE tenant_id = ?");
                                    if ($stmt) {
                                        $stmt->bind_param("i", $tenant_id);
                                        $stmt->execute();
                                        $result = $stmt->get_result();
                                        $favorites_count = $result->fetch_row()[0];
                                    }
                                    echo $favorites_count;
                                } catch (Exception $e) {
                                    echo "0";
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-calendar-alt"></i>
                        <div>
                            <strong>Member Since</strong>
                            <p>
                                <?php
                                // Format the registration date
                                echo isset($tenant['created_at']) ? date('F Y', strtotime($tenant['created_at'])) : 'N/A';
                                ?>
                            </p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Contact</strong>
                            <p><?php echo htmlspecialchars($tenant['phone_no'] ?? 'Not provided'); ?></p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Location</strong>
                            <p>
                                <?php
                                $location_parts = [];
                                if (!empty($tenant['district'])) $location_parts[] = $tenant['district'];
                                if (!empty($tenant['state'])) $location_parts[] = $tenant['state'];
                                if (!empty($tenant['country'])) $location_parts[] = $tenant['country'];
                                
                                echo !empty($location_parts) ? htmlspecialchars(implode(', ', $location_parts)) : 'Not provided';
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <ul class="nav-links">
                    <li><a href="home.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="favourites.php" class="nav-link"><i class="fas fa-heart"></i> My Favorites</a></li>
                    <li><a href="#" class="nav-link"><i class="fas fa-cog"></i> Account Settings</a></li>
                    <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
            
            <!-- Profile Form -->
            <div class="profile-form-container">
                <div class="form-header">
                    <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
                    <p>Update your personal information and profile picture</p>
                </div>
                
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-control locked" 
                                   value="<?php echo htmlspecialchars($tenant['full_name'] ?? ''); ?>" readonly>
                            <div class="locked-field-info">
                                <i class="fas fa-lock"></i> This field cannot be changed
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control locked" 
                                   value="<?php echo htmlspecialchars($tenant['email'] ?? ''); ?>" readonly>
                            <div class="locked-field-info">
                                <i class="fas fa-lock"></i> This field cannot be changed
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($tenant['phone_no'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" class="form-control" 
                                   value="<?php echo htmlspecialchars($tenant['address'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="country">Country</label>
                            <select id="country" name="country" class="form-control">
                                <option value="">Select Country</option>
                                <option value="India" <?php echo (isset($tenant['country']) && $tenant['country'] == 'India') ? 'selected' : ''; ?>>India</option>
                                <!-- Add more countries as needed -->
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="state">State</label>
                            <select id="state" name="state" class="form-control">
                                <option value="">Select State</option>
                                <option value="Kerala" <?php echo (isset($tenant['state']) && $tenant['state'] == 'Kerala') ? 'selected' : ''; ?>>Kerala</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="district">District</label>
                            <select id="district" name="district" class="form-control">
                                <option value="">Select District</option>
                                <option value="Ernakulam" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Ernakulam') ? 'selected' : ''; ?>>Ernakulam</option>
                                <option value="Thrissur" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Thrissur') ? 'selected' : ''; ?>>Thrissur</option>
                                <option value="Kozhikode" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Kozhikode') ? 'selected' : ''; ?>>Kozhikode</option>
                                <option value="Thiruvananthapuram" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Thiruvananthapuram') ? 'selected' : ''; ?>>Thiruvananthapuram</option>
                                <option value="Kottayam" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Kottayam') ? 'selected' : ''; ?>>Kottayam</option>
                                <option value="Kollam" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Kollam') ? 'selected' : ''; ?>>Kollam</option>
                                <option value="Palakkad" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Palakkad') ? 'selected' : ''; ?>>Palakkad</option>
                                <option value="Malappuram" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Malappuram') ? 'selected' : ''; ?>>Malappuram</option>
                                <option value="Kannur" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Kannur') ? 'selected' : ''; ?>>Kannur</option>
                                <option value="Idukki" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Idukki') ? 'selected' : ''; ?>>Idukki</option>
                                <option value="Pathanamthitta" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Pathanamthitta') ? 'selected' : ''; ?>>Pathanamthitta</option>
                                <option value="Wayanad" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Wayanad') ? 'selected' : ''; ?>>Wayanad</option>
                                <option value="Kasaragod" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Kasaragod') ? 'selected' : ''; ?>>Kasaragod</option>
                                <option value="Alappuzha" <?php echo (isset($tenant['district']) && $tenant['district'] == 'Alappuzha') ? 'selected' : ''; ?>>Alappuzha</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <!-- This empty div is for maintaining the grid layout -->
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_picture">Profile Picture</label>
                        <div class="file-upload-container">
                            <input type="file" id="profile_picture" name="profile_picture" class="form-control" accept="image/*">
                            <p class="upload-instructions">Upload a profile picture. Supported formats: JPG, PNG, GIF</p>
                        </div>
                        <div class="preview-container" id="previewContainer" style="<?php echo !empty($profile_img) && $profile_img !== 'https://ui-avatars.com/api/?name=' . $name . '&background=4098e0&color=fff&bold=true&size=150' ? 'display: block;' : ''; ?>">
                            <img src="<?php echo htmlspecialchars($profile_img); ?>" alt="Image Preview" class="image-preview" id="imagePreview">
                        </div>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Image preview functionality
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('profile_picture');
            const previewContainer = document.getElementById('previewContainer');
            const imagePreview = document.getElementById('imagePreview');
            
            // Keep track of current profile picture
            const currentProfilePic = imagePreview.getAttribute('src');
            
            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                
                if (file) {
                    const reader = new FileReader();
                    
                    reader.addEventListener('load', function() {
                        imagePreview.setAttribute('src', this.result);
                        previewContainer.style.display = 'block';
                    });
                    
                    reader.readAsDataURL(file);
                } else if (currentProfilePic && currentProfilePic.includes('ui-avatars.com') === false) {
                    // If no new file is selected but we have a current profile pic, keep showing it
                    imagePreview.setAttribute('src', currentProfilePic);
                    previewContainer.style.display = 'block';
                } else {
                    previewContainer.style.display = 'none';
                }
            });
            
            // Add smooth transitions for alerts
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.remove();
                    }, 300);
                }, 5000);
            });
        });

        // Dynamic dropdown for states and districts
        const countrySelect = document.getElementById('country');
        const stateSelect = document.getElementById('state');
        const districtSelect = document.getElementById('district');

        // State data organized by country
        const statesByCountry = {
            'India': ['Kerala', 'Tamil Nadu', 'Karnataka', 'Maharashtra', 'Delhi']
        };

        // District data organized by state
        const districtsByState = {
            'Kerala': ['Ernakulam', 'Thrissur', 'Kozhikode', 'Thiruvananthapuram', 'Kottayam', 'Kollam', 'Palakkad', 'Malappuram', 'Kannur', 'Alappuzha', 'Idukki', 'Pathanamthitta', 'Wayanad', 'Kasaragod'],
            'Tamil Nadu': ['Chennai', 'Coimbatore', 'Madurai', 'Salem', 'Tiruchirapalli', 'Tirunelveli', 'Vellore'],
            'Karnataka': ['Bangalore', 'Mysore', 'Mangalore', 'Hubli', 'Belgaum', 'Gulbarga', 'Shimoga'],
            'Maharashtra': ['Mumbai', 'Pune', 'Nagpur', 'Thane', 'Nashik', 'Aurangabad'],
            'Delhi': ['Central Delhi', 'East Delhi', 'New Delhi', 'North Delhi', 'South Delhi', 'West Delhi']
        };

        // Function to update state dropdown based on selected country
        function updateStateOptions() {
            // Clear current options
            stateSelect.innerHTML = '<option value="">Select State</option>';
            districtSelect.innerHTML = '<option value="">Select District</option>';
            
            const selectedCountry = countrySelect.value;
            
            if (selectedCountry && statesByCountry[selectedCountry]) {
                statesByCountry[selectedCountry].forEach(state => {
                    const option = document.createElement('option');
                    option.value = state;
                    option.textContent = state;
                    
                    // Check if this state should be selected (based on PHP data)
                    if ('<?php echo $tenant["state"] ?? ""; ?>' === state) {
                        option.selected = true;
                    }
                    
                    stateSelect.appendChild(option);
                });
                
                // Trigger state change to populate districts for pre-selected state
                if (stateSelect.value) {
                    updateDistrictOptions();
                }
            }
        }

        // Function to update district dropdown based on selected state
        function updateDistrictOptions() {
            // Clear current options
            districtSelect.innerHTML = '<option value="">Select District</option>';
            
            const selectedState = stateSelect.value;
            
            if (selectedState && districtsByState[selectedState]) {
                districtsByState[selectedState].forEach(district => {
                    const option = document.createElement('option');
                    option.value = district;
                    option.textContent = district;
                    
                    // Check if this district should be selected (based on PHP data)
                    if ('<?php echo $tenant["district"] ?? ""; ?>' === district) {
                        option.selected = true;
                    }
                    
                    districtSelect.appendChild(option);
                });
            }
        }

        // Add event listeners
        countrySelect.addEventListener('change', updateStateOptions);
        stateSelect.addEventListener('change', updateDistrictOptions);

        // Initialize dropdowns on page load
        if (countrySelect.value) {
            updateStateOptions();
        }
    </script>
</body>
</html> 