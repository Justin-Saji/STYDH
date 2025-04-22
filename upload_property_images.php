<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in as a lessor
if (!isset($_SESSION['lessor_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in as a lessor to upload images']);
    exit;
}

$lessor_id = $_SESSION['lessor_id'];
$response = ['success' => false, 'message' => 'Unknown error occurred'];

// Check if property_id is set
if (!isset($_POST['property_id'])) {
    echo json_encode(['success' => false, 'message' => 'Property ID is required']);
    exit;
}

$property_id = $_POST['property_id'];

// Connect to database
$conn = new mysqli("localhost", "root", "", "stydh");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Verify that the property belongs to the logged-in lessor
$stmt = $conn->prepare("SELECT id FROM properties WHERE id = ? AND lessor_id = ?");
$stmt->bind_param("ii", $property_id, $lessor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'You do not have permission to modify this property']);
    exit;
}

// Ensure property_images table exists
$conn->query("CREATE TABLE IF NOT EXISTS property_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_cover TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
)");

// Process uploaded images
$upload_dir = 'uploads/properties/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$uploaded_images = [];
$max_images = 7;
$image_count = 0;

// Handle the uploaded files
foreach ($_FILES as $key => $file) {
    if (strpos($key, 'property_image_') === 0 && $image_count < $max_images) {
        // Check if file was uploaded without errors
        if ($file['error'] === 0) {
            $file_name = $file['name'];
            $file_tmp = $file['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Check file extension
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($file_ext, $allowed_extensions)) {
                // Generate unique filename
                $new_file_name = uniqid('property_') . '.' . $file_ext;
                $destination = $upload_dir . $new_file_name;
                
                // Move the file
                if (move_uploaded_file($file_tmp, $destination)) {
                    $image_path = $destination;
                    
                    // Set the first image as cover if no cover exists
                    $is_cover = ($image_count === 0) ? 1 : 0;
                    
                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO property_images (property_id, image_path, is_cover) VALUES (?, ?, ?)");
                    $stmt->bind_param("isi", $property_id, $image_path, $is_cover);
                    
                    if ($stmt->execute()) {
                        $uploaded_images[] = $image_path;
                        $image_count++;
                    }
                }
            }
        }
    }
}

// Get all images for this property to return to the client
$all_images = [];
$stmt = $conn->prepare("SELECT image_path FROM property_images WHERE property_id = ? ORDER BY is_cover DESC, created_at ASC");
$stmt->bind_param("i", $property_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $all_images[] = $row['image_path'];
}

// Close the database connection
$stmt->close();
$conn->close();

// Return success response with image paths
if (count($uploaded_images) > 0) {
    echo json_encode([
        'success' => true, 
        'message' => 'Images uploaded successfully', 
        'uploaded' => $uploaded_images,
        'images' => $all_images
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'No images were uploaded']);
}
?> 