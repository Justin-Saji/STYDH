<?php
// Simple test file to display properties directly
require_once 'db_connect.php';

echo "<h1>Property Test Page</h1>";

// Check database connection
if (!$conn) {
    die("<p style='color:red;'>Database connection failed: " . mysqli_connect_error() . "</p>");
}

echo "<p style='color:green;'>Database connected successfully</p>";

// Try to fetch properties with a simpler query first
$simple_query = "SELECT * FROM property LIMIT 10";
$result = $conn->query($simple_query);

if (!$result) {
    echo "<p style='color:red;'>Error querying property table: " . $conn->error . "</p>";
} else {
    echo "<p>Found " . $result->num_rows . " properties with simple query</p>";
    
    if ($result->num_rows > 0) {
        echo "<h2>Properties (Simple Query):</h2>";
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Name</th><th>Location</th><th>Price</th><th>Status</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . ($row['property_id'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['property_name'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['location'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['price'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['status'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
}

// Now try the full query used in home.php
$full_query = "SELECT p.*, l.full_name as lessor_name, l.profile_picture as lessor_picture,
                p.property_name, p.location, p.property_type, p.Number_of_Bedrooms,
                p.price, p.Wifi_Connectivity, p.status, p.detailed_location,
                p.images, p.amenities, p.created_at
              FROM property p 
              JOIN lessor l ON p.lessor_id = l.lessor_id
              ORDER BY p.created_at DESC
              LIMIT 10";

$full_result = $conn->query($full_query);

if (!$full_result) {
    echo "<p style='color:red;'>Error with full query: " . $conn->error . "</p>";
    
    // Check if the lessor_id column exists in the property table
    $check_column = $conn->query("SHOW COLUMNS FROM property LIKE 'lessor_id'");
    if ($check_column->num_rows == 0) {
        echo "<p style='color:red;'>The 'lessor_id' column does not exist in the property table!</p>";
    } else {
        echo "<p style='color:green;'>The 'lessor_id' column exists in the property table.</p>";
    }
} else {
    echo "<p style='color:green;'>Full query executed successfully</p>";
    echo "<p>Found " . $full_result->num_rows . " properties with full query</p>";
    
    if ($full_result->num_rows > 0) {
        echo "<h2>Properties (Full Query):</h2>";
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Name</th><th>Location</th><th>Price</th><th>Status</th><th>Lessor</th></tr>";
        
        while ($row = $full_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . ($row['property_id'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['property_name'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['location'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['price'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['status'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['lessor_name'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
}

// Close connection
$conn->close();
?>
