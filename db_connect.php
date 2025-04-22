<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "straight_to_your_dream_home";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    //echo "Connected to the database server and selected database successfully!<br>";
}

// Create property table if it doesn't exist
$create_table_query = "CREATE TABLE IF NOT EXISTS property (
    property_id INT PRIMARY KEY AUTO_INCREMENT,
    lessor_id INT NOT NULL,
    property_name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    property_type VARCHAR(50) NOT NULL,
    Number_of_Bedrooms INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    Wifi_Connectivity VARCHAR(50),
    status VARCHAR(50) NOT NULL,
    detailed_location TEXT,
    longitude VARCHAR(50),
    latitude VARCHAR(50),
    amenities TEXT,
    images TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lessor_id) REFERENCES lessor(lessor_id)
)";

if ($conn->query($create_table_query) === FALSE) {
    error_log("Error creating table: " . $conn->error);
}
?>
