<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if lessor is logged in
if (!isset($_SESSION['lessor_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Store the intended destination
    $_SESSION['redirect_after_login'] = 'addmyproperty.php';
    header('Location: login1.php');
    exit();
}

require_once 'db_connect.php';

$lessor_id = $_SESSION['lessor_id'];

// Handle property update
if (isset($_POST['edit_property'])) {
    try {
        $property_id = $_POST['property_id'];
        $property_name = trim($_POST['property_name']);
        $location = trim($_POST['location']);
        $property_type = trim($_POST['type']);
        $Number_of_Bedrooms = trim($_POST['bedrooms']);
        $price = floatval($_POST['price']);
        $Wifi_Connectivity = trim($_POST['wifi']);
        $status = trim($_POST['status']);
        $detailed_location = trim($_POST['detailed_location']);

        error_log("Updating property ID: " . $property_id);
        error_log("New property name: " . $property_name);

        // Validate inputs
        if (empty($property_name) || empty($location) || empty($property_type)) {
            throw new Exception("Required fields cannot be empty");
        }

        // Validate numeric fields
        if (!is_numeric($Number_of_Bedrooms) || $Number_of_Bedrooms < 0) {
            throw new Exception("Invalid number of bedrooms");
        }
        if ($price <= 0) {
            throw new Exception("Price must be greater than 0");
        }

        $stmt = $conn->prepare("UPDATE property SET property_name=?, location=?, property_type=?, Number_of_Bedrooms=?, price=?, Wifi_Connectivity=?, status=?, detailed_location=? WHERE property_id=? AND lessor_id=?");
        
        if ($stmt === false) {
            throw new Exception("Error preparing update statement: " . $conn->error);
        }

        // Convert Number_of_Bedrooms to integer
        $Number_of_Bedrooms = (int)$Number_of_Bedrooms;

        $stmt->bind_param("sssidsssii", 
            $property_name,
            $location,
            $property_type,
            $Number_of_Bedrooms,
            $price,
            $Wifi_Connectivity,
            $status,
            $detailed_location,
            $property_id,
            $lessor_id
        );

        error_log("Executing update with parameters:");
        error_log("Property ID: " . $property_id);
        error_log("Property Name: " . $property_name);
        error_log("Location: " . $location);
        error_log("Type: " . $property_type);
        error_log("Bedrooms: " . $Number_of_Bedrooms);
        error_log("Price: " . $price);
        error_log("WiFi: " . $Wifi_Connectivity);
        error_log("Status: " . $status);
        error_log("Detailed Location: " . $detailed_location);

        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Property updated successfully!";
        } else {
            throw new Exception("Error updating property: " . $stmt->error);
        }

        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle property addition
if (isset($_POST['add_property'])) {
    try {
        $lessor_id = $_SESSION['lessor_id'];
        // Sanitize and validate input
        $property_name = trim($_POST['property_name']);
        $location = trim($_POST['location'] ?? '');
        $property_type = trim($_POST['type'] ?? '');
        $Number_of_Bedrooms = trim($_POST['bedrooms'] ?? '0');
        $price = floatval($_POST['price']);
        $Wifi_Connectivity = trim($_POST['wifi'] ?? 'Not specified');
        $status = trim($_POST['status']);
        $detailed_location = trim($_POST['detailed_location'] ?? $location);
        $longitude = trim($_POST['longitude'] ?? '0');
        $latitude = trim($_POST['latitude'] ?? '0');
        $amenities = isset($_POST['amenities']) ? json_encode($_POST['amenities']) : '[]';

        // Validate required fields
        if (empty($property_name) || empty($location) || empty($property_type)) {
            throw new Exception("Please fill in all required fields");
        }

        // Validate numeric fields
        if (!is_numeric($Number_of_Bedrooms) || $Number_of_Bedrooms < 0) {
            throw new Exception("Invalid number of bedrooms");
        }
        if ($price <= 0) {
            throw new Exception("Price must be greater than 0");
        }

        // Handle image upload
        $images = [];
        if (isset($_FILES['property_images'])) {
            $upload_dir = 'uploads/properties/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['property_images']['tmp_name'] as $key => $tmp_name) {
                $file_name = time() . '_' . $_FILES['property_images']['name'][$key];
                $file_path = $upload_dir . $file_name;
                if (move_uploaded_file($tmp_name, $file_path)) {
                    $images[] = $file_path;
                }
            }
        }

        $images_json = json_encode($images);

        // Insert property into database
        $stmt = $conn->prepare("INSERT INTO property (lessor_id, property_name, location, property_type, Number_of_Bedrooms, price, Wifi_Connectivity, status, detailed_location, longitude, latitude, amenities, images, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        if (!$stmt) {
            throw new Exception("Error preparing statement: " . $conn->error);
        }

        $stmt->bind_param("isssidsssssss", 
            $lessor_id,
            $property_name,
            $location,
            $property_type,
            $Number_of_Bedrooms,
            $price,
            $Wifi_Connectivity,
            $status,
            $detailed_location,
            $longitude,
            $latitude,
            $amenities,
            $images_json
        );
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Property added successfully!";
            $stmt->close();
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            throw new Exception("Error adding property: " . $stmt->error);
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        if (isset($stmt)) {
            $stmt->close();
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
} // End of add_property block

// Handle property deletion
if (isset($_POST['delete_property'])) {
    $property_id = $_POST['property_id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM property WHERE property_id = ? AND lessor_id = ?");
        
        if ($stmt === false) {
            throw new Exception("Error preparing delete statement: " . $conn->error);
        }
        
        $stmt->bind_param("ii", $property_id, $_SESSION['lessor_id']);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Property deleted successfully!";
        } else {
            $_SESSION['error_message'] = "Error deleting property: " . $stmt->error;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    // Redirect after processing
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Fetch lessor's properties
try {
    $stmt = $conn->prepare("SELECT * FROM property WHERE lessor_id = ? ORDER BY created_at DESC");
    
    if ($stmt === false) {
        throw new Exception("Error preparing select statement: " . $conn->error);
    }
    
    $stmt->bind_param("i", $_SESSION['lessor_id']);
    
    if (!$stmt->execute()) {
        throw new Exception("Error executing query: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $properties = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error retrieving properties: " . $e->getMessage();
    $properties = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lessor Dashboard | STYDH</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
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

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Header Styles */
        .dashboard-header {
            background: rgb(87, 165, 196);
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .dashboard-header h1 {
            color: var(--white);
            font-size: 1.8rem;
            font-weight: 600;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
        }

        .back-btn:hover {
            color: var(--white);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-left: auto;
        }

        .property-actions {
            display: flex;
            gap: 10px;
            margin: 10px 0;
        }

        .edit-btn {
            background: var(--secondary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.3s;
            font-size: 14px;
        }

        .edit-btn:hover {
            background: #2980b9;
        }

        .delete-btn {
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.3s;
            font-size: 14px;
        }

        .delete-btn:hover {
            background: #c0392b;
        }

        .profile-photo-container {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f0f0f0;
            border: 2px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .profile-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-initials {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--secondary-color);
            color: white;
            font-weight: bold;
            font-size: 16px;
        }

        .user-welcome {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 6px;
            color: white;
            font-weight: 500;
            transition: var(--transition);
        }

        .user-welcome:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        /* User Dropdown Styles */
        .user-dropdown {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            min-width: 180px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
            z-index: 100;
            display: none;
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            color: var(--text-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .dropdown-menu a:hover {
            background: #f5f5f5;
        }

        .dropdown-menu i {
            width: 20px;
            text-align: center;
            color: var(--secondary-color);
        }

        /* Alert Messages */
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Add Property Form */
        .add-property-form {
            background: var(--white);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .form-header h2 {
            color: var(--primary-color);
            font-size: 1.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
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

        /* Map Styles */
        .map-container {
            height: 400px;
            width: 100%;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #ddd;
            overflow: hidden;
        }
        
        .location-button {
            background-color: var(--success-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }
        
        .location-button:hover {
            background-color: #27ae60;
        }

        .location-info {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .location-info p {
            margin: 5px 0;
            font-size: 14px;
        }

        /* Checkbox Styling */
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 8px;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: normal;
            cursor: pointer;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--secondary-color);
        }

        /* Property Grid */
        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }

        .property-card {
            background: var(--white);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .property-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .property-content {
            padding: 1.5rem;
        }

        .property-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .property-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .property-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
        }

        .property-detail i {
            color: var(--secondary-color);
        }

        .property-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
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

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }

            .dashboard-header {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            .dashboard-header h1 {
                position: static;
                transform: none;
                margin: 0.5rem 0;
            }

            .back-btn {
                align-self: flex-start;
            }

            .user-info {
                margin-left: 0;
            }
            
            .dropdown-menu {
                width: 100%;
                position: relative;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .property-grid {
                grid-template-columns: 1fr;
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
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Dashboard Header -->
        <header class="dashboard-header">
            <a href="home.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1>Seller Dashboard</h1>
            <div class="user-info">
                <div class="profile-photo-container">
                    <?php
                    // Check if lessor has a profile picture
                    $profile_img = '';
                    
                    // Connect to database to get the latest profile picture
                    $lessor_id = $_SESSION['lessor_id'];
                    $profile_stmt = $conn->prepare("SELECT profile_picture FROM lessor WHERE lessor_id = ?");
                    $profile_stmt->bind_param("i", $lessor_id);
                    $profile_stmt->execute();
                    $profile_result = $profile_stmt->get_result();
                    
                    if ($profile_result && $profile_result->num_rows > 0) {
                        $profile_data = $profile_result->fetch_assoc();
                        
                        // Only use the profile picture if it exists and file exists
                        if (!empty($profile_data['profile_picture']) && file_exists($profile_data['profile_picture'])) {
                            $profile_img = $profile_data['profile_picture'];
                        }
                    }
                    $profile_stmt->close();
                    
                    if (!empty($profile_img)) {
                        echo '<img src="' . htmlspecialchars($profile_img) . '" alt="Profile Picture" class="profile-photo">';
                    } else {
                        // Display only initials if no profile picture exists
                        $name = $_SESSION['lessor_full_name'] ?? 'Lessor';
                        $initials = '';
                        $name_parts = explode(' ', $name);
                        foreach ($name_parts as $part) {
                            if (!empty($part)) {
                                $initials .= strtoupper(substr($part, 0, 1));
                            }
                        }
                        echo '<div class="profile-initials">' . $initials . '</div>';
                    }
                    ?>
                </div>
                <div class="user-dropdown">
                    <div class="user-welcome" id="welcomeDropdown">
                        <span>Welcome, <?php echo htmlspecialchars($_SESSION['lessor_full_name'] ?? 'Lessor'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="dropdown-menu">
                        <a href="lessor_profile.php"><i class="fas fa-user"></i> My Profile</a>
                        <a href="addmyproperty.php"><i class="fas fa-home"></i> Dashboard</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <!-- Add Property Form -->
        <div class="add-property-form">
            <div class="form-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Property</h2>
            </div>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="property_name">Property Name</label>
                        <input type="text" id="property_name" name="property_name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="location">Location</label>
                        <select name="location" id="location" class="form-control" required>
                            <option value="">Select Location</option>
                            <option value="Kaloor">Kaloor</option>
                            <option value="Chottanikkara">Chottanikkara</option>
                            <option value="Palarivattom">Palarivattom</option>
                            <option value="Edappally">Edappally</option>
                            <option value="Vyttila">Vyttila</option>
                            <option value="Tripunithura">Tripunithura</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="type">Property Type</label>
                        <select name="type" id="type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="Apartment">Apartment</option>
                            <option value="House">House</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="bedrooms">Number of Bedrooms</label>
                        <select name="bedrooms" id="bedrooms" class="form-control" required>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4+</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="price">Price (₹)</label>
                        <input type="number" id="price" name="price" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="wifi">Wi-Fi Connectivity</label>
                        <select name="wifi" id="wifi" class="form-control" required>
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="For Sale">For Sale</option>
                            <option value="For Rent">For Rent</option>
                        </select>
                    </div>
                </div>

                <!-- Map location selector -->
                <div class="form-group">
                    <label>Property Location on Map</label>
                    <p class="form-text">Click on the map to select your property's exact location</p>
                    
                    <!-- Add search box for location -->
                    <div class="search-container" style="margin-bottom: 10px; display: flex; gap: 10px;">
                        <input type="text" id="location-search" class="form-control" placeholder="Search for a location (e.g., Kaloor, Kochi)" style="flex: 1;">
                        <button type="button" id="search-button" class="btn btn-primary" style="flex-shrink: 0;">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                    
                    <div id="map" class="map-container"></div>
                    
                    <div class="location-info">
                        <p>Detailed Location: <span id="location-address">Not selected</span></p>
                        <p>Latitude: <span id="location-lat">Not selected</span></p>
                        <p>Longitude: <span id="location-lng">Not selected</span></p>
                    </div>
                    
                    <!-- Hidden fields to store location data -->
                    <input type="hidden" id="detailed_location" name="detailed_location">
                    <input type="hidden" id="latitude" name="latitude">
                    <input type="hidden" id="longitude" name="longitude">
                </div>

                <div class="form-group">
                    <label>Amenities</label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="amenities[]" value="swimming_pools"> Swimming Pool</label>
                        <label><input type="checkbox" name="amenities[]" value="gymnasiums"> Gymnasium</label>
                        <label><input type="checkbox" name="amenities[]" value="parks"> Park</label>
                        <label><input type="checkbox" name="amenities[]" value="childrens_park"> Children's Park</label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="property_images">Property Images</label>
                    <input type="file" id="property_images" name="property_images[]" class="form-control" multiple accept="image/*" required>
                </div>

                <button type="submit" name="add_property" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Property
                </button>
            </form>
        </div>
        <!-- Property Listings -->
        <h2><i class="fas fa-home"></i> My Properties</h2>
        <div class="property-grid">
            <?php if (empty($properties)): ?>
                <div class="alert alert-info" style="grid-column: 1 / -1;">
                    <i class="fas fa-info-circle"></i>
                    You haven't added any properties yet. Use the form above to add your first property.
                </div>
            <?php else: ?>
                <?php foreach ($properties as $property): ?>
                    <div class="property-card">
                        <div class="property-image-container">
                            <img src="<?php 
                                $images = json_decode($property['images'], true);
                                if (is_array($images) && !empty($images)) {
                                    echo htmlspecialchars($images[0]);
                                } else {
                                    echo 'assets/default-property.jpg';
                                } 
                            ?>" 
                                alt="<?php echo htmlspecialchars($property['property_name']); ?>" 
                                class="property-image">
                        </div>
                        
                        <div class="property-content">
                            <h3 class="property-title"><?php echo htmlspecialchars($property['property_name']); ?></h3>
                            
                            <div class="property-details">
                                <div class="property-detail">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($property['detailed_location'] ?? $property['location'] ?? 'Location not specified'); ?></span>
                                </div>
                                <div class="property-detail">
                                    <i class="fas fa-home"></i>
                                    <span><?php echo htmlspecialchars($property['property_type'] ?? 'Type not specified'); ?></span>
                                </div>
                                <div class="property-detail">
                                    <i class="fas fa-bed"></i>
                                    <span><?php echo htmlspecialchars($property['Number_of_Bedrooms'] ?? '0'); ?> Bedrooms</span>
                                </div>
                                <div class="property-detail">
                                    <i class="fas fa-rupee-sign"></i>
                                    <span><?php echo number_format($property['price']); ?></span>
                                </div>
                                <div class="property-detail">
                                    <i class="fas fa-tag"></i>
                                    <span><?php echo htmlspecialchars($property['status']); ?></span>
                                </div>
                                <div class="property-detail">
                                    <i class="fas fa-wifi"></i>
                                    <span><?php echo htmlspecialchars($property['Wifi_Connectivity'] ?? 'Not specified'); ?></span>
                                </div>
                            </div>
                            
                            <div class="property-actions">
                                <button class="edit-btn" onclick='openEditModal(<?php echo json_encode($property); ?>)'>
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" style="display: inline;">
                                    <input type="hidden" name="property_id" value="<?php echo $property['property_id']; ?>">
                                    <button type="submit" name="delete_property" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this property?');">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- End of property card -->
                <?php endforeach; ?>
            <?php endif; ?>
        </div> <!-- End of property-grid -->
    </div> <!-- End of dashboard-container -->

    <!-- Edit Property Modal -->
    <div id="editPropertyModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 700px; border-radius: 8px;">
            <span class="close" onclick="closeEditModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            <h2>Edit Property</h2>
            <form id="editPropertyForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
                <input type="hidden" name="edit_property" value="1">
                <input type="hidden" name="property_id" id="edit_property_id">
                <div class="form-group">
                    <label for="edit_property_name">Property Name</label>
                    <input type="text" id="edit_property_name" name="property_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_location">Location</label>
                    <input type="text" id="edit_location" name="location" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_type">Property Type</label>
                    <select id="edit_type" name="type" class="form-control" required>
                        <option value="House">House</option>
                        <option value="Apartment">Apartment</option>
                        <option value="Villa">Villa</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_bedrooms">Number of Bedrooms</label>
                    <input type="number" id="edit_bedrooms" name="bedrooms" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_price">Price</label>
                    <input type="number" id="edit_price" name="price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_wifi">WiFi Connectivity</label>
                    <select id="edit_wifi" name="wifi" class="form-control">
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status" class="form-control" required>
                        <option value="For Rent">For Rent</option>
                        <option value="For Sale">For Sale</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_detailed_location">Detailed Location</label>
                    <textarea id="edit_detailed_location" name="detailed_location" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Update Property</button>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        let map;
        let marker;

        function openEditModal(property) {
            console.log('Opening modal with property:', property);
            document.getElementById('edit_property_id').value = property.property_id;
            document.getElementById('edit_property_name').value = property.property_name;
            document.getElementById('edit_location').value = property.location || '';
            document.getElementById('edit_type').value = property.property_type;
            document.getElementById('edit_bedrooms').value = property.Number_of_Bedrooms;
            document.getElementById('edit_price').value = property.price;
            document.getElementById('edit_wifi').value = property.Wifi_Connectivity || 'Not specified';
            document.getElementById('edit_status').value = property.status;
            document.getElementById('edit_detailed_location').value = property.detailed_location || '';
            
            document.getElementById('editPropertyModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editPropertyModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            let modal = document.getElementById('editPropertyModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
        
        // Initialize map
        function initMap() {
            // Center on India initially
            map = L.map('map').setView([10.8505, 76.2711], 7);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
            
            // Add click event to the map
            map.on('click', function(e) {
                setLocation(e.latlng.lat, e.latlng.lng);
                reverseGeocode(e.latlng.lat, e.latlng.lng);
            });
        }
        
        // Set location and update marker
        function setLocation(lat, lng) {
            // Update hidden fields
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            
            // Update display
            document.getElementById('location-lat').textContent = lat.toFixed(6);
            document.getElementById('location-lng').textContent = lng.toFixed(6);
            
            // Update or create marker
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng]).addTo(map);
            }
            
            // Center map on the location
            map.setView([lat, lng], 15);
        }
        
        // Reverse geocode to get address
        function reverseGeocode(lat, lng) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
                .then(response => response.json())
                .then(data => {
                    const address = data.display_name || 'Address not found';
                    document.getElementById('location-address').textContent = address;
                    document.getElementById('detailed_location').value = address;
                })
                .catch(error => {
                    console.error('Error getting address:', error);
                    document.getElementById('location-address').textContent = 'Could not retrieve address';
                });
        }

        // User dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize map
            initMap();
            
            const welcomeDropdown = document.getElementById('welcomeDropdown');
            const dropdownMenu = document.querySelector('.dropdown-menu');
            
            // Toggle dropdown when welcome message is clicked
            welcomeDropdown.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdownMenu.style.display = dropdownMenu.style.display === 'block' ? 'none' : 'block';
            });
            
            // Close dropdown when clicking elsewhere
            document.addEventListener('click', function() {
                dropdownMenu.style.display = 'none';
            });
            
            // Prevent dropdown from closing when clicking inside it
            dropdownMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });
            
            // Add search button event
            document.getElementById('search-button').addEventListener('click', searchLocation);
            
            // Add Enter key press for search
            document.getElementById('location-search').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchLocation();
                }
            });
            
            // Add form validation for location
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                if (!document.getElementById('latitude').value || !document.getElementById('longitude').value) {
                    e.preventDefault();
                    alert('Please select a location on the map');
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

        // Search location by name
        function searchLocation() {
            const searchTerm = document.getElementById('location-search').value.trim();
            
            if (!searchTerm) {
                alert('Please enter a location to search');
                return;
            }
            
            // Show searching indicator
            document.getElementById('location-address').textContent = 'Searching...';
            
            // Use Nominatim geocoding API to search for the location
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchTerm)}&limit=1&addressdetails=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        const result = data[0];
                        const lat = parseFloat(result.lat);
                        const lng = parseFloat(result.lon);
                        
                        // Update map with found location
                        setLocation(lat, lng);
                        reverseGeocode(lat, lng);
                    } else {
                        document.getElementById('location-address').textContent = 'Location not found. Try a different search term.';
                    }
                })
                .catch(error => {
                    console.error('Error searching location:', error);
                    document.getElementById('location-address').textContent = 'Error searching location. Please try again.';
                });
        }
    </script>
    
</body>
</html>
