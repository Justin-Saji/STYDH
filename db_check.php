<?php
// Database connection check
require_once 'db_connect.php';

echo "<h1>Database Connection Check</h1>";

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "<p style='color:green;'>Database connection successful!</p>";

// Check if property table exists and its structure
echo "<h2>Property Table Check</h2>";

$table_check = $conn->query("SHOW TABLES LIKE 'property'");
if ($table_check->num_rows == 0) {
    echo "<p style='color:red;'>The 'property' table does not exist!</p>";
} else {
    echo "<p style='color:green;'>The 'property' table exists.</p>";
    
    // Check table structure
    $structure = $conn->query("DESCRIBE property");
    echo "<h3>Property Table Structure:</h3>";
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = $structure->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if there are any records
    $count = $conn->query("SELECT COUNT(*) as total FROM property");
    $count_result = $count->fetch_assoc();
    echo "<p>Total properties in database: " . $count_result['total'] . "</p>";
    
    // Show a sample property if available
    if ($count_result['total'] > 0) {
        $sample = $conn->query("SELECT * FROM property LIMIT 1");
        $sample_property = $sample->fetch_assoc();
        
        echo "<h3>Sample Property:</h3>";
        echo "<pre>";
        print_r($sample_property);
        echo "</pre>";
    }
}

// Check lessor table
echo "<h2>Lessor Table Check</h2>";

$table_check = $conn->query("SHOW TABLES LIKE 'lessor'");
if ($table_check->num_rows == 0) {
    echo "<p style='color:red;'>The 'lessor' table does not exist!</p>";
} else {
    echo "<p style='color:green;'>The 'lessor' table exists.</p>";
    
    // Check if there are any records
    $count = $conn->query("SELECT COUNT(*) as total FROM lessor");
    $count_result = $count->fetch_assoc();
    echo "<p>Total lessors in database: " . $count_result['total'] . "</p>";
}

// Test the actual query used in home.php
echo "<h2>Testing Property Query</h2>";

$test_query = "SELECT p.*, l.full_name as lessor_name, l.profile_picture as lessor_picture,
                p.property_name, p.location, p.property_type, p.Number_of_Bedrooms,
                p.price, p.Wifi_Connectivity, p.status, p.detailed_location,
                p.images, p.amenities, p.created_at
         FROM property p 
         JOIN lessor l ON p.lessor_id = l.lessor_id
         ORDER BY p.created_at DESC";

try {
    $result = $conn->query($test_query);
    
    if (!$result) {
        echo "<p style='color:red;'>Query error: " . $conn->error . "</p>";
    } else {
        echo "<p style='color:green;'>Query executed successfully.</p>";
        echo "<p>Found " . $result->num_rows . " properties.</p>";
        
        if ($result->num_rows > 0) {
            $first_property = $result->fetch_assoc();
            echo "<h3>First Property from Query:</h3>";
            echo "<pre>";
            print_r($first_property);
            echo "</pre>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>Exception: " . $e->getMessage() . "</p>";
}

// Close connection
$conn->close();
?>
