<?php
// Create connection to MySQL without selecting a database
$conn = new mysqli("localhost", "root", "");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read and execute the SQL script
$sql = file_get_contents('create_database.sql');

// Execute multi query
if ($conn->multi_query($sql)) {
    do {
        // Store first result set
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    
    echo "Database and tables created successfully!";
} else {
    echo "Error creating database and tables: " . $conn->error;
}

$conn->close();
?> 