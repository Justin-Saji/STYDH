<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and get username
$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$username = 'Guest';

// Initialize user type and ID
$user_id = null;
$user_type = null;
$profile_picture = null;

// Determine user type and set username only for tenants
if (isset($_SESSION['tenant_id'])) {
    $user_id = $_SESSION['tenant_id'];
    $user_type = 'tenant';
    $username = $_SESSION['user_name'] ?? 'User';
} elseif (isset($_SESSION['lessor_id'])) {
    $user_id = $_SESSION['lessor_id'];
    $user_type = 'lessor';
}

// Fetch profile picture from database if user is logged in
if ($user_id && $user_type) {
    $table = $user_type; // Using user_type as table name (tenant or lessor)
    $id_field = $user_type . '_id'; // tenant_id or lessor_id
    
    $stmt = $conn->prepare("SELECT full_name, profile_picture FROM $table WHERE $id_field = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Make sure to update the session variable with the latest name from database
        $_SESSION['full_name'] = $user['full_name'] ?? 'User';
        
        // Only update profile_picture if it exists in the database
        if (!empty($user['profile_picture'])) {
            $profile_picture = $user['profile_picture'];
            $_SESSION['profile_picture'] = $profile_picture;
        }
    }
    $stmt->close();
}

// Fetch properties from database with lessor information
try {
    $properties_query = "SELECT p.*, l.full_name as lessor_name, l.profile_picture as lessor_picture,
                            p.property_name, p.location, p.property_type, p.Number_of_Bedrooms,
                            p.price, p.Wifi_Connectivity, p.status, p.detailed_location,
                            p.images, p.amenities, p.created_at, p.latitude, p.longitude
                     FROM property p 
                     JOIN lessor l ON p.lessor_id = l.lessor_id";

    // If user is a lessor, only show their properties
    if ($user_type === 'lessor') {
        $properties_query .= " WHERE p.lessor_id = " . intval($user_id);
    }

    // Add order by
    $properties_query .= " ORDER BY p.created_at DESC";

    error_log("Executing property query: " . $properties_query);
    $properties_result = $conn->query($properties_query);
    
    if (!$properties_result) {
        error_log("Query error: " . $conn->error);
    } else {
        error_log("Found " . $properties_result->num_rows . " properties");
    }
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
}

$properties_data = [];

if ($properties_result && $properties_result->num_rows > 0) {
    while ($property = $properties_result->fetch_assoc()) {
        // Decode images JSON
        $images = [];
        if (!empty($property['images'])) {
            $decoded_images = json_decode($property['images'], true);
            if (is_array($decoded_images)) {
                $images = $decoded_images;
            }
        }
        
        // Process amenities
        $amenities = [];
        if (!empty($property['amenities'])) {
            $decoded_amenities = json_decode($property['amenities'], true);
            if (is_array($decoded_amenities)) {
                $amenities = $decoded_amenities;
            }
        }
        
        // Calculate if it's a new listing (added within the last 7 days)
        $created_date = new DateTime($property['created_at']);
        $current_date = new DateTime();
        $days_difference = $current_date->diff($created_date)->days;
        $is_new_listing = ($days_difference <= 7);
        
        // Add property to data array
        $properties_data[] = [
            'id' => $property['property_id'],
            'name' => $property['property_name'],
            'location' => $property['location'],
            'type' => $property['property_type'],
            'price' => $property['price'],
            'bedrooms' => $property['Number_of_Bedrooms'],
            'wifi' => $property['Wifi_Connectivity'],
            'status' => $property['status'],
            'detailed_location' => $property['detailed_location'],
            'images' => $images,
            'amenities' => $amenities,
            'created_at' => $property['created_at'],
            'is_new_listing' => $is_new_listing,
            'lessor_name' => $property['lessor_name'] ?? '',
            'lessor_picture' => $property['lessor_picture'] ?? '',
            'latitude' => $property['latitude'] ?? null,
            'longitude' => $property['longitude'] ?? null
        ];
        
        error_log("Added property: " . json_encode($properties_data[count($properties_data) - 1]));
    }
}

// End database connection if appropriate
if (isset($conn)) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Straight To Your Dream Home</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="back-button.css">
    <!-- Leaflet Map CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        /* General Styling */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            display: flex;
            flex-direction: column;
        }

        header {
            background-color:rgb(64, 152, 224);
            color: white;
            text-align: center;
            padding: 15px;
            margin: 0;
            position: relative; /* For positioning profile container */
        }
        
        .top-header {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .header-content {
            text-align: center;
            width: 100%;
        }

        
        header h1 {
            margin: 0;
            font-size: 28px;
        }

        header p {
            margin: 5px 0 0;
            font-size: 16px;
        }
        
        .back-button {
            position: absolute;
            top: 0;
            left: 15px;
            background-color:rgb(111, 168, 206);
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.3s;
            font-size: 14px;
            z-index: 10;
        }
        
        .back-button:hover {
            background-color: #2980b9;
        }

        /* Profile Container Styling */
        .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
            background-color:rgb(99, 155, 214);
            padding: 5px 10px;
        color: white;
        }

        .welcome-text {
            display: flex;
            align-items: center;
        }

        .user-welcome {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.2);
        }
        
        .profile-actions {
            display: flex;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            justify-content: right;
        }

        .user-info span {
            margin-right: 20px;
            font-size: 25px;
        }

        .profile-button {
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 5px 10px;
            cursor: pointer;
        }

        .profile-button:hover {
            background-color: #0056b3;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .profile-btn {
            background-color: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .profile-btn:hover {
            background-color: #2980b9;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color:rgb(110, 168, 207);
            min-width: 160px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 5px;
        }

        .dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background-color 0.3s;
        }

        .dropdown-content a:hover {
            background-color:rgb(85, 130, 172);
            border-radius: 5px;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .dropdown:hover .profile-btn {
            background-color: #2980b9;
        }

        /* Search Engine Styling */
        #search-container {
            display: flex;
            justify-content: center;
            padding: 15px;
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        #search-input {
            width: 50%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 5px 0 0 5px;
            outline: none;
        }

        #search-button {
            padding: 10px 20px;
            background-color: #53a9db;
            color: white;
            border: none;
            border-radius: 0 5px 5px 0;
            cursor: pointer;
        }

        #search-button:hover {
            background-color: #45bcda;
        }

        #suggestions {
            position: absolute;
            top: 110px;
            width: 50%;
            max-width: 600px;
            background-color: #fff;
            border: 1px solid #ccc;
            border-radius: 5px;
            max-height: 200px;
            overflow-y: auto;
            display: none;
        }

        .suggestion-item {
            padding: 10px;
            cursor: pointer;
        }

        .suggestion-item:hover {
            background-color: #f1f1f1;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex: 1;
        }

        /* Filter Container */
        #filter-container {
            width: 20%;
            min-width: 180px;
            background-color: #f3f5f7;
            padding: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        #filter-container h2 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #1f0404;
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-group h3 {
            margin: 0 0 8px;
            font-size: 16px;
        }

        .filter-group:hover {
            background-color: #52aeda;
        }

        .filter-group label {
            display: block;
            margin: 5px 0;
            cursor: pointer;
        }

        /* Property Grid */
        #property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .property-box {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            height: 100%;
            max-width: 350px;
            margin: 0 auto;
        }
        
        .property-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .property-image-container {
            position: relative;
            height: 200px;
            overflow: hidden;
        }
        
        .property-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .property-box:hover .property-image-container img {
            transform: scale(1.05);
        }
        
        .property-details {
            padding: 15px 15px 5px;
            flex-grow: 1;
        }
        
        .property-details h3 {
            margin: 0 0 10px;
            color: #333;
            font-size: 18px;
            font-weight: 600;
        }
        
        .property-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            font-size: 14px;
        }
        
        .info-item i {
            color: #3498db;
            width: 16px;
            text-align: center;
        }
        
        .property-buttons {
            display: flex;
            gap: 10px;
            padding: 10px 15px 15px;
        }
        
        .property-buttons button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .add-to-favourites {
            background-color: #2ecc71;
            color: white;
        }
        
        .add-to-favourites:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }
        
        .add-to-payment {
            background-color: #3498db;
            color: white;
        }
        
        .add-to-payment:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }

        /* Detailed Property Modal */
        .property-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.7);
            align-items: center;
            justify-content: center;
        }
        
        .property-modal-content {
            background-color: #fff;
            margin: auto;
            width: 90%;
            max-width: 1000px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        #property-modal-content {
            padding: 20px;
            display: flex;
            flex-direction: column;
        }
        
        .property-images {
            margin-bottom: 20px;
        }
        
        .main-image img {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .image-thumbnails {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            overflow-x: auto;
        }
        
        .thumbnail img {
            width: 100px;
            height: 70px;
            object-fit: cover;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .detailed-info {
            margin-bottom: 20px;
        }
        
        .property-map-container {
            height: 300px;
            margin-top: 20px;
        }
        
        .close-modal {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10;
            color: blue;
        }

        /* Map styling */
        #property-map {
            width: 100%;
            height: 300px;
            margin-top: 15px;
            border-radius: 10px;
            border: 1px solid #ddd;
        }
        
        .location-button {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin: 10px 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .location-button:hover {
            background-color: #45a049;
        }
        
        .property-location-section {
            margin-top: 20px;
        }
        
        .property-location-section h3 {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .property-location-section h3 i {
            color: #e74c3c;
        }
        
        .map-controls {
            margin-bottom: 10px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-content {
                flex-direction: column;
            }
            
            .top-header {
                padding-top: 25px; /* Make space for the back button */
            }
            
            .back-button {
                top: 5px;
                left: 5px;
                padding: 5px 10px;
                font-size: 12px;
            }

            #filter-container {
                width: 100%;
                height: auto;
                position: static;
            }

            #property-grid {
                width: 100%;
                grid-template-columns: 1fr;
            }

            #search-input, #suggestions {
                width: 80%;
            }

            .property-modal-content {
                width: 95%;
            }
            
            .profile-actions {
                gap: 8px;
            }

            .profile-container {
                position: static;
                margin-top: 10px;
                justify-content: center;
            }

            .welcome-message {
                font-size: 14px;
            }

            .profile-button {
                padding: 6px 10px;
                font-size: 12px;
            }
        }

        /* Add styles for image counter */
        .image-counter {
            position: absolute;
            bottom: 10px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 14px;
            z-index: 10;
        }
        
        .sold-banner {
            position: absolute;
            top: 20px;
            right: -35px;
            background: #e74c3c;
            color: white;
            padding: 5px 40px;
            transform: rotate(45deg);
            font-weight: bold;
            z-index: 10;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .popup-button:hover {
            background-color: #45a049;
        }

        /* Floating Success Message Box Styles */
        .popup-overlay {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            pointer-events: none;
            transition: opacity 0.3s ease;
            opacity: 0;
        }

        .popup-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .popup-content {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            text-align: center;
            max-width: 300px;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }

        .popup-overlay.active .popup-content {
            transform: translateX(0);
        }

        .popup-icon {
            font-size: 32px;
            margin-bottom: 10px;
            color: #4CAF50;
        }

        .popup-title {
            margin: 0 0 10px;
            color: #333;
            font-size: 18px;
        }

        .popup-message {
            margin: 0 0 15px;
            color: #666;
            font-size: 14px;
        }

        .popup-button {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }

        .property-card {
            position: relative;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <header>
        <!-- Back button positioned absolutely in the top left corner -->
        <a href="index.html" class="back-button"><i class="fas fa-arrow-left"></i> Back</a>
        
        <h1>Welcome To Home Page</h1>
        <p>Find your perfect property with ease</p>
        <div class="navbar">
    <div class="welcome-text">
                <?php if (isset($_SESSION['tenant_id']) || isset($_SESSION['lessor_id'])): ?>
                    <div class="user-welcome">
                        <?php 
                        // Get profile picture from session
                        $profile_img = $_SESSION['profile_picture'] ?? '';
                        $name = urlencode($_SESSION['full_name'] ?? 'User');
                        
                        // Check if image file exists, if not use default avatar
                        if (empty($profile_img) || !file_exists($profile_img)) {
                            // Use the blue avatar with white silhouette as the default profile image
                            $profile_img = "https://ui-avatars.com/api/?name={$name}&background=4098e0&color=fff&bold=true&size=150";
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($profile_img); ?>" alt="Profile" class="profile-pic" 
                             onerror="this.src='https://ui-avatars.com/api/?name=User&background=4098e0&color=fff&bold=true&size=150';">
                        <?php if (isset($_SESSION['tenant_id'])): ?>
                            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <?php endif; ?>
                    </div>
        <?php else: ?>
                    <div class="user-welcome">
                        <img src="https://ui-avatars.com/api/?name=Guest&background=4098e0&color=fff&bold=true&size=150" alt="Guest" class="profile-pic">
            <span>Welcome Guest</span>
                    </div>
        <?php endif; ?>
    </div>

            <div class="profile-actions">
    <div class="dropdown">
        <button class="profile-btn">Profile ▼</button>
        <div class="dropdown-content">
            <?php if (isset($_SESSION['tenant_id'])): ?>
                            <a href="tenant_profile.php">My Profile</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="signup.php">Sign Up</a>
                <a href="login.php">Login</a>
            <?php endif; ?>
                    </div>
        </div>
    </div>
</div>
    </header>

    <div id="search-container">
        <input type="text" id="search-input" placeholder="Search properties...">
        <button id="search-button">Search</button>
        <div id="suggestions"></div>
    </div>

    <div class="main-content">
        <div id="filter-container">
            <h2>Filter Properties</h2>
            <div class="filter-group">
                <h3>Location</h3>
                <label><input type="checkbox" name="location" value="Kaloor"> Kaloor</label>
                <label><input type="checkbox" name="location" value="Chottanikkara"> Chottanikkara</label>
                <label><input type="checkbox" name="location" value="Palarivattom"> Palarivattom</label>
                <label><input type="checkbox" name="location" value="Edappally"> Edappally</label>
                <label><input type="checkbox" name="location" value="Vyttila"> Vyttila</label>
                <label><input type="checkbox" name="location" value="Tripunithura"> Tripunithura</label>
            </div>
            <div class="filter-group">
                <h3>Type</h3>
                <label><input type="checkbox" name="type" value="Apartment"> Flat</label>
                <label><input type="checkbox" name="type" value="House"> House</label>
            </div>
            <div class="filter-group">
                <h3>Price Range</h3>
                <label><input type="checkbox" name="price" value="25-5000000"> ₹25L-50L</label>
                <label><input type="checkbox" name="price" value="5000000-1000000"> ₹50L-₹1CR</label>
                <label><input type="checkbox" name="price" value="1000000-1500000"> ₹1CR-₹1.5CR</label>
                <label><input type="checkbox" name="price" value="1500000+"> ₹1.5CR-₹2CR</label>
                <label><input type="checkbox" name="price" value="2000000+"> ₹2CR-₹2.5CR</label>
                <label><input type="checkbox" name="price" value="2500000+"> ₹2.5CR-₹3CR</label>
                <label><input type="checkbox" name="price" value="3000000+"> ₹3CR-₹3.5CR</label>
                <label><input type="checkbox" name="price" value="3500000+"> ₹3.5CR-₹4CR</label>
                <label><input type="checkbox" name="price" value="4000000+"> ₹4CR-₹4.5CR</label>
                <label><input type="checkbox" name="price" value="4500000+"> ₹4.5CR-₹5CR</label>
                <label><input type="checkbox" name="price" value="5500000+"> ₹5.5CR-₹6CR</label>
            </div>
            <div class="filter-group">
                <h3>Bedrooms</h3>
                <label><input type="checkbox" name="bedrooms" value="1"> 1 Bedroom</label>
                <label><input type="checkbox" name="bedrooms" value="2"> 2 Bedrooms</label>
                <label><input type="checkbox" name="bedrooms" value="3"> 3 Bedrooms</label>
                <label><input type="checkbox" name="bedrooms" value="4+"> 4+ Bedrooms</label>
            </div>
            <div class="filter-group">
                <h3>Status</h3>
                <label><input type="checkbox" name="status" value="For Sale"> For Sale</label>
                <label><input type="checkbox" name="status" value="For Rent"> For Rent</label>
            </div>
            <div class="filter-group">
                <h3>Wi-fi Connectivity</h3>
                <label><input type="checkbox" name="wifi" value="Yes"> Yes</label>
                <label><input type="checkbox" name="wifi" value="No"> No</label>
            </div>
            <div class="filter-group">
                <h3>Amenities</h3>
                <label><input type="checkbox" name="amenities" value="swimming pools"> Swimming pools</label>
                <label><input type="checkbox" name="amenities" value="gymnasiums"> Gymnasiums</label>
                <label><input type="checkbox" name="amenities" value="parks"> Parks</label>
                <label><input type="checkbox" name="amenities" value="children's park"> Children's park</label>
            </div>
        </div>
        
        <!-- Add the property grid container -->
        <div id="property-grid" class="property-grid">
            <!-- Properties will be dynamically loaded here -->
        </div>
    </div>

    <div id="property-modal" class="property-modal">
        <div class="property-modal-content">
            <span class="close-modal">X</span>
            <div id="property-modal-content">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <!-- Leaflet Map JavaScript -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

    <script>
        // Use properties data from PHP
        const properties = <?php echo json_encode($properties_data); ?>;
        // Pass PHP user_type to JavaScript
        const user_type = <?php echo json_encode($user_type); ?>;
        
        // Debug: Log properties to console
        console.log("Properties loaded:", properties);
        console.log("User type:", user_type);

        // Initialize properties on page load
        document.addEventListener('DOMContentLoaded', function() {
            const propertiesContainer = document.getElementById('property-grid');
            
            // Clear any existing properties
            propertiesContainer.innerHTML = '';
            
            if (properties.length === 0) {
                propertiesContainer.innerHTML = '<p class="no-properties">No properties found</p>';
                return;
            }
            
            // Create property boxes
            properties.forEach(property => {
                // Create the property box
                const propertyBox = document.createElement('div');
                propertyBox.className = 'property-box';
                propertyBox.setAttribute('data-id', property.id || '');
                
                // Create image container
                const imageContainer = document.createElement('div');
                imageContainer.className = 'property-image-container';
                
                // Add the main image
                if (property.images && property.images.length > 0) {
                    const mainImage = document.createElement('img');
                    mainImage.src = property.images[0];
                    mainImage.alt = property.name || 'Property Image';
                    imageContainer.appendChild(mainImage);
                    
                    // Add image count if there are multiple images
                    if (property.images.length > 1) {
                        const imageCount = document.createElement('div');
                        imageCount.className = 'property-image-count';
                        imageCount.innerHTML = `<i class="fas fa-camera"></i> ${property.images.length}`;
                        imageContainer.appendChild(imageCount);
                    }
                } else {
                    // Default image if no images are available
                    const defaultImage = document.createElement('img');
                    defaultImage.src = 'assets/images/default-property.jpg';
                    defaultImage.alt = 'No Image Available';
                    imageContainer.appendChild(defaultImage);
                }
                
                propertyBox.innerHTML = `
                    ${imageContainer.outerHTML}
                    <div class="property-details">
                        <h3>${property.name || 'Unnamed Property'}</h3>
                        <div class="property-info-grid">
                            <div class="info-item">${property.location || ''}</div>
                            <div class="info-item">${property.type || ''}</div>
                            <div class="info-item">${(property.price || 0).toLocaleString()}</div>
                            <div class="info-item">${property.bedrooms || ''} ${property.bedrooms ? 'Bedrooms' : ''}</div>
                            <div class="info-item">${property.wifi || ''}</div>
                        </div>
                        <p><strong>Amenities:</strong> ${Array.isArray(property.amenities) && property.amenities.length > 0 ? property.amenities.join(', ') : 'None'}</p>
                        ${property.status === 'sold' ? '<div class="sold-banner">SOLD</div>' : ''}
                    </div>
                    <div class="property-buttons">
                        <button class="add-to-favourites" data-id="${property.id || ''}"><i class="fas fa-heart"></i> Add to Favourites</button>
                        <button class="add-to-payment" data-id="${property.id || ''}"><i class="fas fa-credit-card"></i> Add to Payment</button>
                    </div>
                `;
                
                propertyBox.addEventListener('click', (e) => {
                    if (!e.target.classList.contains('add-to-favourites') && !e.target.classList.contains('add-to-payment')) {
                        showPropertyDetails(property);
                    }
                });
                
                propertiesContainer.appendChild(propertyBox);
            });

            document.querySelectorAll('.add-to-favourites').forEach(button => {
                button.addEventListener('click', () => {
                    const propertyId = button.getAttribute('data-id');
                    console.log(`Add to Favourites: Property ID ${propertyId}`);
                    
                    // Check if user is logged in
                    const isLoggedIn = <?php echo isset($_SESSION['tenant_id']) ? 'true' : 'false'; ?>;
                    if (isLoggedIn) {
                        // Add to favorites via AJAX
                        fetch('add_to_favourites.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `property_id=${propertyId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Show success popup
                                showPopup('Success!', 'Property Added Successfully', 'fa-check-circle');
                                
                                // Update button style
                                button.style.backgroundColor = '#4CAF50';
                                button.innerHTML = '<i class="fas fa-heart"></i> Added to Favourites';
                                button.disabled = true;
                            } else {
                                // Show error popup
                                showPopup('Error', data.message || 'Error adding to favorites', 'fa-exclamation-circle', '#e74c3c');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showPopup('Error', 'Error adding to favorites', 'fa-exclamation-circle', '#e74c3c');
                        });
                    } else {
                        showPopup('Login Required', 'Please login as a tenant to add properties to favorites', 'fa-user-lock', '#f39c12');
                    }
                });
            });

            document.querySelectorAll('.add-to-payment').forEach(button => {
                button.addEventListener('click', () => {
                    const propertyId = button.getAttribute('data-id');
                    console.log(`Add to Payment: Property ID ${propertyId}`);
                    
                    // Check if user is logged in
                    const isLoggedIn = <?php echo isset($_SESSION['tenant_id']) ? 'true' : 'false'; ?>;
                    if (isLoggedIn) {
                        // Add to payment via AJAX
                        fetch('add_to_payment.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `property_id=${propertyId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                if (data.redirect_url) {
                                    // Redirect to payment page
                                    window.location.href = data.redirect_url;
                                } else {
                                    showPopup('Success', data.message, 'fa-check-circle', '#4CAF50');
                                    button.style.backgroundColor = '#4CAF50';
                                    button.innerHTML = '<i class="fas fa-check"></i> Added to Payment';
                                    button.disabled = true;
                                }
                            } else {
                                showPopup('Error', data.message || 'Error adding to payment', 'fa-exclamation-circle', '#e74c3c');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showPopup('Error', 'Error adding to payment', 'fa-exclamation-circle', '#e74c3c');
                        });
                    } else {
                        showPopup('Login Required', 'Please login as a tenant to add properties to payment', 'fa-user-lock', '#f39c12');
                    }
                });
            });
        });

        // Slideshow variables
        let currentSlide = 0;
        let slideInterval;

        // Show property details in modal
        function showPropertyDetails(property) {
            const modal = document.getElementById('property-modal');
            const modalContent = document.getElementById('property-modal-content');
            
            // Get the first image or use a placeholder
            const firstImage = property.images && property.images.length > 0 ? 
                property.images[0] : 'assets/img/placeholder.jpg';
            
            // Create image gallery HTML
            let imagesHTML = '';
            if (property.images && property.images.length > 0) {
                imagesHTML = `
                    <div class="property-images">
                        <div class="main-image">
                            <img src="${property.images[0]}" alt="${property.name}">
                        </div>
                        <div class="image-thumbnails">
                            ${property.images.map(img => `
                                <div class="thumbnail">
                                    <img src="${img}" alt="${property.name}">
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            }
            
            // Create map HTML if coordinates are available
            let mapHTML = '';
            if (property.latitude && property.longitude) {
                mapHTML = `
                    <div class="property-map-container">
                        <div id="property-map" style="height: 300px;"></div>
                    </div>
                `;
            }
            
            modalContent.innerHTML = `
                ${imagesHTML}
                <div class="detailed-info">
                    <h3>${property.name || 'Unnamed Property'}</h3>
                    <p><strong>Location:</strong> ${property.location || ''}</p>
                    <p><strong>Type:</strong> ${property.type || ''}</p>
                    <p><strong>Price:</strong> ₹${(property.price || 0).toLocaleString()}</p>
                    <p><strong>Bedrooms:</strong> ${property.bedrooms || ''} ${property.bedrooms ? 'Bedrooms' : ''}</p>
                    <p><strong>Wi-fi:</strong> ${property.wifi || ''}</p>
                    <p><strong>Amenities:</strong> ${Array.isArray(property.amenities) && property.amenities.length > 0 ? property.amenities.join(', ') : 'None'}</p>
                </div>
                ${mapHTML}
            `;
            
            // Initialize map for property location
            if (property.latitude && property.longitude) {
                setTimeout(() => {
                    initPropertyMap(property);
                }, 300);
            }
            
            modal.style.display = 'flex';
            
            // Close modal
            document.querySelector('.close-modal').onclick = () => {
                modal.style.display = 'none';
            };
            
            // Record property view via AJAX
            recordPropertyView(property.id);
        }
        
        // Map variables
        let propertyMap;
        let propertyMarker;
        let userLocationMarker;
        
        // Initialize Leaflet map for property
        function initPropertyMap(property) {
            const mapContainer = document.getElementById('property-map');
            
            // Check if map is already initialized
            if (propertyMap) {
                propertyMap.remove();
            }
            
            // Default coordinates (center of India) if property doesn't have valid coordinates
            let lat = 20.5937;
            let lng = 78.9629;
            let zoom = 5;
            let hasValidCoordinates = false;
            
            // Check if property has valid coordinates
            if (property.latitude && property.longitude && property.latitude !== 0 && property.longitude !== 0) {
                lat = property.latitude;
                lng = property.longitude;
                zoom = 15;
                hasValidCoordinates = true;
            }
            
            // Initialize map
            propertyMap = L.map('property-map').setView([lat, lng], zoom);
            
            // Add tile layer (map background)
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(propertyMap);
            
            // Add property marker if coordinates are valid
            if (hasValidCoordinates) {
                propertyMarker = L.marker([lat, lng])
                    .addTo(propertyMap)
                    .bindPopup(`
                        <div style="text-align: center;">
                            <strong>${property.name || 'Property'}</strong><br>
                            ${property.location || ''}
                        </div>
                    `)
                    .openPopup();
            } else {
                // Show message if property doesn't have coordinates
                mapContainer.innerHTML = `
                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; background-color: #f8f9fa; text-align: center; padding: 20px;">
                        <div>
                            <i class="fas fa-map-marker-alt" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p><strong>Location coordinates not available for this property</strong></p>
                        </div>
                    </div>
                `;
                return;
            }
            
            // Add event listener to "Show My Location" button
            document.getElementById('getUserLocationBtn').onclick = function() {
                getUserLocation(property);
            };
        }
        
        // Get user's geolocation and show on map
        function getUserLocation(property) {
            if (!propertyMap) return;
            
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    // Success callback
                    (position) => {
                        const userLat = position.coords.latitude;
                        const userLng = position.coords.longitude;
                        
                        // Remove existing user marker if any
                        if (userLocationMarker) {
                            propertyMap.removeLayer(userLocationMarker);
                        }
                        
                        // Add user marker
                        userLocationMarker = L.marker([userLat, userLng], {
                            icon: L.divIcon({
                                className: 'user-location-marker',
                                html: '<i class="fas fa-user-circle" style="font-size: 24px; color: #3498db;"></i>',
                                iconSize: [24, 24],
                                iconAnchor: [12, 12]
                            })
                        }).addTo(propertyMap)
                        .bindPopup('Your location')
                        .openPopup();
                        
                        // Calculate distance to property if property has valid coordinates
                        if (property.latitude && property.longitude && property.latitude !== 0 && property.longitude !== 0) {
                            const distance = calculateDistance(
                                userLat, userLng,
                                property.latitude, property.longitude
                            );
                            
                            // Add a line between user and property
                            L.polyline([
                                [userLat, userLng],
                                [property.latitude, property.longitude]
                            ], {
                                color: '#3498db',
                                weight: 3,
                                opacity: 0.7,
                                dashArray: '10, 10'
                            }).addTo(propertyMap);
                            
                            // Update popup to show distance
                            userLocationMarker.bindPopup(`
                                <div>
                                    <strong>Your location</strong><br>
                                    Distance to property: ${distance.toFixed(2)} km
                                </div>
                            `).openPopup();
                            
                            // Adjust map view to show both markers
                            const bounds = L.latLngBounds(
                                L.latLng(userLat, userLng),
                                L.latLng(property.latitude, property.longitude)
                            );
                            propertyMap.fitBounds(bounds, { padding: [50, 50] });
                        }
                    },
                    // Error callback
                    (error) => {
                        let errorMsg = "Unable to get your location. ";
                        
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMsg += "Location access was denied.";
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMsg += "Location information is unavailable.";
                                break;
                            case error.TIMEOUT:
                                errorMsg += "The request to get location timed out.";
                                break;
                        }
                        
                        alert(errorMsg);
                    }
                );
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        }
        
        // Calculate distance between two points using Haversine formula
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // Radius of the Earth in km
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
                Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            const distance = R * c; // Distance in km
            return distance;
        }

        // Slideshow navigation
        function nextSlide() {
            const slides = document.querySelectorAll('#property-slideshow img');
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].classList.add('active');
        }

        function prevSlide() {
            const slides = document.querySelectorAll('#property-slideshow img');
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide - 1 + slides.length) % slides.length;
            slides[currentSlide].classList.add('active');
        }

        function startAutoSlide() {
            slideInterval = setInterval(nextSlide, 3000);
        }

        // Filter properties
        function filterProperties() {
            const locationFilters = Array.from(document.querySelectorAll('input[name="location"]:checked')).map(input => input.value);
            const typeFilters = Array.from(document.querySelectorAll('input[name="type"]:checked')).map(input => input.value);
            const priceFilters = Array.from(document.querySelectorAll('input[name="price"]:checked')).map(input => input.value);
            const bedroomFilters = Array.from(document.querySelectorAll('input[name="bedrooms"]:checked')).map(input => input.value);
            const statusFilters = Array.from(document.querySelectorAll('input[name="status"]:checked')).map(input => input.value);
            const wifiFilters = Array.from(document.querySelectorAll('input[name="wifi"]:checked')).map(input => input.value);

            let filteredProperties = [...properties];

            if (locationFilters.length > 0) {
                filteredProperties = filteredProperties.filter(p => p.location && locationFilters.includes(p.location));
            }
            if (typeFilters.length > 0) {
                filteredProperties = filteredProperties.filter(p => p.type && typeFilters.includes(p.type));
            }
            if (priceFilters.length > 0) {
                filteredProperties = filteredProperties.filter(p => {
                    if (p.price === null || p.price === undefined) return false;
                    return priceFilters.some(range => {
                        const [min, max] = range.split('-').map(Number);
                        return max ? p.price >= min && p.price <= max : p.price >= min;
                    });
                });
            }
            if (bedroomFilters.length > 0) {
                filteredProperties = filteredProperties.filter(p => {
                    if (p.bedrooms === null || p.bedrooms === undefined) return false;
                    return bedroomFilters.includes(String(p.bedrooms)) || 
                        (bedroomFilters.includes('4+') && p.bedrooms >= 4);
                });
            }
            if (statusFilters.length > 0) {
                filteredProperties = filteredProperties.filter(p => p.status && statusFilters.includes(p.status));
            }
            if (wifiFilters.length > 0) {
                filteredProperties = filteredProperties.filter(p => p.wifi && wifiFilters.includes(p.wifi));
            }

            const propertiesContainer = document.getElementById('property-grid');
            
            // Clear any existing properties
            propertiesContainer.innerHTML = '';
            
            if (filteredProperties.length === 0) {
                propertiesContainer.innerHTML = '<p class="no-properties">No properties found</p>';
                return;
            }
            
            // Create property boxes
            filteredProperties.forEach(property => {
                // Create the property box
                const propertyBox = document.createElement('div');
                propertyBox.className = 'property-box';
                propertyBox.setAttribute('data-id', property.id || '');
                
                // Create image container
                const imageContainer = document.createElement('div');
                imageContainer.className = 'property-image-container';
                
                // Add the main image
                if (property.images && property.images.length > 0) {
                    const mainImage = document.createElement('img');
                    mainImage.src = property.images[0];
                    mainImage.alt = property.name || 'Property Image';
                    imageContainer.appendChild(mainImage);
                    
                    // Add image count if there are multiple images
                    if (property.images.length > 1) {
                        const imageCount = document.createElement('div');
                        imageCount.className = 'property-image-count';
                        imageCount.innerHTML = `<i class="fas fa-camera"></i> ${property.images.length}`;
                        imageContainer.appendChild(imageCount);
                    }
                } else {
                    // Default image if no images are available
                    const defaultImage = document.createElement('img');
                    defaultImage.src = 'assets/images/default-property.jpg';
                    defaultImage.alt = 'No Image Available';
                    imageContainer.appendChild(defaultImage);
                }
                
                propertyBox.innerHTML = `
                    ${imageContainer.outerHTML}
                    <div class="property-details">
                        <h3>${property.name || 'Unnamed Property'}</h3>
                        <div class="property-info-grid">
                            <div class="info-item">${property.location || ''}</div>
                            <div class="info-item">${property.type || ''}</div>
                            <div class="info-item">${(property.price || 0).toLocaleString()}</div>
                            <div class="info-item">${property.bedrooms || ''} ${property.bedrooms ? 'Bedrooms' : ''}</div>
                            <div class="info-item">${property.wifi || ''}</div>
                        </div>
                        <p><strong>Amenities:</strong> ${Array.isArray(property.amenities) && property.amenities.length > 0 ? property.amenities.join(', ') : 'None'}</p>
                        ${property.status === 'sold' ? '<div class="sold-banner">SOLD</div>' : ''}
                    </div>
                    <div class="property-buttons">
                        <button class="add-to-favourites" data-id="${property.id || ''}"><i class="fas fa-heart"></i> Add to Favourites</button>
                        <button class="add-to-payment" data-id="${property.id || ''}"><i class="fas fa-credit-card"></i> Add to Payment</button>
                    </div>
                `;
                
                propertyBox.addEventListener('click', (e) => {
                    if (!e.target.classList.contains('add-to-favourites') && !e.target.classList.contains('add-to-payment')) {
                        showPropertyDetails(property);
                    }
                });
                
                propertiesContainer.appendChild(propertyBox);
            });

            document.querySelectorAll('.add-to-favourites').forEach(button => {
                button.addEventListener('click', () => {
                    const propertyId = button.getAttribute('data-id');
                    console.log(`Add to Favourites: Property ID ${propertyId}`);
                    
                    // Check if user is logged in
                    const isLoggedIn = <?php echo isset($_SESSION['tenant_id']) ? 'true' : 'false'; ?>;
                    if (isLoggedIn) {
                        // Add to favorites via AJAX
                        fetch('add_to_favourites.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `property_id=${propertyId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Show success popup
                                showPopup('Success!', 'Property Added Successfully', 'fa-check-circle');
                                
                                // Update button style
                                button.style.backgroundColor = '#4CAF50';
                                button.innerHTML = '<i class="fas fa-heart"></i> Added to Favourites';
                                button.disabled = true;
                            } else {
                                // Show error popup
                                showPopup('Error', data.message || 'Error adding to favorites', 'fa-exclamation-circle', '#e74c3c');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showPopup('Error', 'Error adding to favorites', 'fa-exclamation-circle', '#e74c3c');
                        });
                    } else {
                        showPopup('Login Required', 'Please login as a tenant to add properties to favorites', 'fa-user-lock', '#f39c12');
                    }
                });
            });

            document.querySelectorAll('.add-to-payment').forEach(button => {
                button.addEventListener('click', () => {
                    const propertyId = button.getAttribute('data-id');
                    console.log(`Add to Payment: Property ID ${propertyId}`);
                    
                    // Check if user is logged in
                    const isLoggedIn = <?php echo isset($_SESSION['tenant_id']) ? 'true' : 'false'; ?>;
                    if (isLoggedIn) {
                        // Add to payment via AJAX
                        fetch('add_to_payment.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `property_id=${propertyId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                if (data.redirect_url) {
                                    // Redirect to payment page
                                    window.location.href = data.redirect_url;
                                } else {
                                    showPopup('Success', data.message, 'fa-check-circle', '#4CAF50');
                                    button.style.backgroundColor = '#4CAF50';
                                    button.innerHTML = '<i class="fas fa-check"></i> Added to Payment';
                                    button.disabled = true;
                                }
                            } else {
                                showPopup('Error', data.message || 'Error adding to payment', 'fa-exclamation-circle', '#e74c3c');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showPopup('Error', 'Error adding to payment', 'fa-exclamation-circle', '#e74c3c');
                        });
                    } else {
                        showPopup('Login Required', 'Please login as a tenant to add properties to payment', 'fa-user-lock', '#f39c12');
                    }
                });
            });
        }

        // Search functionality
        const searchInput = document.getElementById('search-input');
        const suggestionsDiv = document.getElementById('suggestions');
        const searchButton = document.getElementById('search-button');

        searchInput.addEventListener('input', () => {
            const query = searchInput.value.toLowerCase();
            suggestionsDiv.innerHTML = '';
            if (query) {
                const matches = properties.filter(p => 
                    (p.name && p.name.toLowerCase().includes(query)) || 
                    (p.location && p.location.toLowerCase().includes(query)) || 
                    (p.type && p.type.toLowerCase().includes(query))
                );
                matches.forEach(p => {
                    const suggestion = document.createElement('div');
                    suggestion.classList.add('suggestion-item');
                    suggestion.textContent = `${p.name || 'Unnamed Property'} (${p.location || ''})`;
                    suggestion.onclick = () => {
                        searchInput.value = p.name || 'Unnamed Property';
                        suggestionsDiv.style.display = 'none';
                        filterProperties();
                    };
                    suggestionsDiv.appendChild(suggestion);
                });
                suggestionsDiv.style.display = matches.length > 0 ? 'block' : 'none';
            } else {
                suggestionsDiv.style.display = 'none';
                const propertiesContainer = document.getElementById('property-grid');
                propertiesContainer.innerHTML = '';
                properties.forEach(property => {
                    let newListingBanner = '';
                    if (property.is_new_listing) {
                        newListingBanner = '<div class="new-listing-banner">NEW</div>';
                    }

                    // Create the property box
                    const propertyBox = document.createElement('div');
                    propertyBox.className = 'property-box';
                    propertyBox.setAttribute('data-id', property.id || '');
                    
                    // Create image container
                    const imageContainer = document.createElement('div');
                    imageContainer.className = 'property-image-container';
                    
                    // Add the main image
                    if (property.images && property.images.length > 0) {
                        const mainImage = document.createElement('img');
                        mainImage.src = property.images[0];
                        mainImage.alt = property.name || 'Property Image';
                        imageContainer.appendChild(mainImage);
                        
                        // Add image count if there are multiple images
                        if (property.images.length > 1) {
                            const imageCount = document.createElement('div');
                            imageCount.className = 'property-image-count';
                            imageCount.innerHTML = `<i class="fas fa-camera"></i> ${property.images.length}`;
                            imageContainer.appendChild(imageCount);
                        }
                    } else {
                        // Default image if no images are available
                        const defaultImage = document.createElement('img');
                        defaultImage.src = 'assets/images/default-property.jpg';
                        defaultImage.alt = 'No Image Available';
                        imageContainer.appendChild(defaultImage);
                    }
                    
                    propertyBox.innerHTML = `
                        ${imageContainer.outerHTML}
                        ${newListingBanner}
                        <div class="property-details">
                            <h3>${property.name || 'Unnamed Property'}</h3>
                            <div class="property-info-grid">
                                <div class="info-item">${property.location || ''}</div>
                                <div class="info-item">${property.type || ''}</div>
                                <div class="info-item">${(property.price || 0).toLocaleString()}</div>
                                <div class="info-item">${property.bedrooms || ''} ${property.bedrooms ? 'Bedrooms' : ''}</div>
                                <div class="info-item">${property.wifi || ''}</div>
                            </div>
                            <p><strong>Amenities:</strong> ${Array.isArray(property.amenities) && property.amenities.length > 0 ? property.amenities.join(', ') : 'None'}</p>
                            ${property.status === 'sold' ? '<div class="sold-banner">SOLD</div>' : ''}
                        </div>
                        <div class="property-buttons">
                            <button class="add-to-favourites" data-id="${property.id || ''}"><i class="fas fa-heart"></i> Add to Favourites</button>
                            <button class="add-to-payment" data-id="${property.id || ''}"><i class="fas fa-credit-card"></i> Add to Payment</button>
                        </div>
                    `;
                    
                    propertyBox.addEventListener('click', (e) => {
                        if (!e.target.classList.contains('add-to-favourites') && !e.target.classList.contains('add-to-payment')) {
                            showPropertyDetails(property);
                        }
                    });
                    
                    propertiesContainer.appendChild(propertyBox);
                });
            }
        });

        searchButton.addEventListener('click', () => {
            const query = searchInput.value.toLowerCase();
            const filtered = properties.filter(p => 
                (p.name && p.name.toLowerCase().includes(query)) || 
                (p.location && p.location.toLowerCase().includes(query)) || 
                (p.type && p.type.toLowerCase().includes(query))
            );
            const propertiesContainer = document.getElementById('property-grid');
            propertiesContainer.innerHTML = '';
            filtered.forEach(property => {
                let newListingBanner = '';
                if (property.is_new_listing) {
                    newListingBanner = '<div class="new-listing-banner">NEW</div>';
                }

                // Create the property box
                const propertyBox = document.createElement('div');
                propertyBox.className = 'property-box';
                propertyBox.setAttribute('data-id', property.id || '');
                
                // Create image container
                const imageContainer = document.createElement('div');
                imageContainer.className = 'property-image-container';
                
                // Add the main image
                if (property.images && property.images.length > 0) {
                    const mainImage = document.createElement('img');
                    mainImage.src = property.images[0];
                    mainImage.alt = property.name || 'Property Image';
                    imageContainer.appendChild(mainImage);
                    
                    // Add image count if there are multiple images
                    if (property.images.length > 1) {
                        const imageCount = document.createElement('div');
                        imageCount.className = 'property-image-count';
                        imageCount.innerHTML = `<i class="fas fa-camera"></i> ${property.images.length}`;
                        imageContainer.appendChild(imageCount);
                    }
                } else {
                    // Default image if no images are available
                    const defaultImage = document.createElement('img');
                    defaultImage.src = 'assets/images/default-property.jpg';
                    defaultImage.alt = 'No Image Available';
                    imageContainer.appendChild(defaultImage);
                }
                
                propertyBox.innerHTML = `
                    ${imageContainer.outerHTML}
                    ${newListingBanner}
                    <div class="property-details">
                        <h3>${property.name || 'Unnamed Property'}</h3>
                        <div class="property-info-grid">
                            <div class="info-item">${property.location || ''}</div>
                            <div class="info-item">${property.type || ''}</div>
                            <div class="info-item">${(property.price || 0).toLocaleString()}</div>
                            <div class="info-item">${property.bedrooms || ''} ${property.bedrooms ? 'Bedrooms' : ''}</div>
                            <div class="info-item">${property.wifi || ''}</div>
                        </div>
                        <p><strong>Amenities:</strong> ${Array.isArray(property.amenities) && property.amenities.length > 0 ? property.amenities.join(', ') : 'None'}</p>
                        ${property.status === 'sold' ? '<div class="sold-banner">SOLD</div>' : ''}
                    </div>
                    <div class="property-buttons">
                        <button class="add-to-favourites" data-id="${property.id || ''}"><i class="fas fa-heart"></i> Add to Favourites</button>
                        <button class="add-to-payment" data-id="${property.id || ''}"><i class="fas fa-credit-card"></i> Add to Payment</button>
                    </div>
                `;
                
                propertyBox.addEventListener('click', (e) => {
                    if (!e.target.classList.contains('add-to-favourites') && !e.target.classList.contains('add-to-payment')) {
                        showPropertyDetails(property);
                    }
                });
                
                propertiesContainer.appendChild(propertyBox);
            });
        });

        // Profile dropdown toggle
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('.profile-btn')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.style.display === "block") {
                        openDropdown.style.display = "none";
                    }
                }
            }
        }

        // Initial render and filter setup
        const propertiesContainer = document.getElementById('property-grid');
        propertiesContainer.innerHTML = '';
        properties.forEach(property => {
            let newListingBanner = '';
            if (property.is_new_listing) {
                newListingBanner = '<div class="new-listing-banner">NEW</div>';
            }

            // Create the property box
            const propertyBox = document.createElement('div');
            propertyBox.className = 'property-box';
            propertyBox.setAttribute('data-id', property.id || '');
            
            // Create image container
            const imageContainer = document.createElement('div');
            imageContainer.className = 'property-image-container';
            
            // Add the main image
            if (property.images && property.images.length > 0) {
                const mainImage = document.createElement('img');
                mainImage.src = property.images[0];
                mainImage.alt = property.name || 'Property Image';
                imageContainer.appendChild(mainImage);
                
                // Add image count if there are multiple images
                if (property.images.length > 1) {
                    const imageCount = document.createElement('div');
                    imageCount.className = 'property-image-count';
                    imageCount.innerHTML = `<i class="fas fa-camera"></i> ${property.images.length}`;
                    imageContainer.appendChild(imageCount);
                }
            } else {
                // Default image if no images are available
                const defaultImage = document.createElement('img');
                defaultImage.src = 'assets/images/default-property.jpg';
                defaultImage.alt = 'No Image Available';
                imageContainer.appendChild(defaultImage);
            }
            
            propertyBox.innerHTML = `
                ${imageContainer.outerHTML}
                <div class="property-details">
                    <h3>${property.name || 'Unnamed Property'}</h3>
                    <div class="property-info-grid">
                        <div class="info-item">${property.location || ''}</div>
                        <div class="info-item">${property.type || ''}</div>
                        <div class="info-item">${(property.price || 0).toLocaleString()}</div>
                        <div class="info-item">${property.bedrooms || ''} ${property.bedrooms ? 'Bedrooms' : ''}</div>
                        <div class="info-item">${property.wifi || ''}</div>
                    </div>
                    <p><strong>Amenities:</strong> ${Array.isArray(property.amenities) && property.amenities.length > 0 ? property.amenities.join(', ') : 'None'}</p>
                    ${property.status === 'sold' ? '<div class="sold-banner">SOLD</div>' : ''}
                </div>
                <div class="property-buttons">
                    <button class="add-to-favourites" data-id="${property.id || ''}"><i class="fas fa-heart"></i> Add to Favourites</button>
                    <button class="add-to-payment" data-id="${property.id || ''}"><i class="fas fa-credit-card"></i> Add to Payment</button>
                </div>
            `;
            
            propertyBox.addEventListener('click', (e) => {
                if (!e.target.classList.contains('add-to-favourites') && !e.target.classList.contains('add-to-payment')) {
                    showPropertyDetails(property);
                }
            });
            
            propertiesContainer.appendChild(propertyBox);
        });

        document.querySelectorAll('#filter-container input').forEach(input => {
            input.addEventListener('change', filterProperties);
        });
        
        // Record property view via AJAX
        function recordPropertyView(propertyId) {
            const isLoggedIn = <?php echo isset($_SESSION['tenant_id']) ? 'true' : 'false'; ?>;
            if (isLoggedIn) {
                fetch('record_property_view.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `property_id=${propertyId}`
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Property view recorded:', data);
                })
                .catch(error => {
                    console.error('Error recording property view:', error);
                });
            }
        }
        
        // Show popup message
        function showPopup(title, message, icon, color = '#4CAF50') {
            const popupOverlay = document.querySelector('.popup-overlay');
            const popupContent = document.querySelector('.popup-content');
            const popupIcon = document.querySelector('.popup-icon');
            const popupTitle = document.querySelector('.popup-title');
            const popupMessage = document.querySelector('.popup-message');
            const popupButton = document.querySelector('.popup-button');
            
            popupIcon.className = `fas ${icon} popup-icon`;
            popupIcon.style.color = color;
            popupTitle.textContent = title;
            popupMessage.textContent = message;
            popupButton.style.backgroundColor = color;
            
            popupOverlay.classList.add('active');
            popupContent.style.transform = 'translateY(0)';
            
            popupButton.onclick = () => {
                popupOverlay.classList.remove('active');
                popupContent.style.transform = 'translateY(-20px)';
            };
        }
    </script>
</body>

<div class="popup-overlay">
    <div class="popup-content">
        <i class="fas fa-check-circle popup-icon"></i>
        <h2 class="popup-title">Success!</h2>
        <p class="popup-message">Your request has been successfully processed.</p>
        <button class="popup-button">OK</button>
    </div>
</div>

</html>