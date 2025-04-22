<?php
session_start();
require_once 'db_connect.php';

// Function to check if user is logged in as admin
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Function to redirect to login page
function redirectToLogin() {
    header("Location: admin_login.php");
    exit();
}

// Check if it's a login attempt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Check if credentials match any admin user in the database
    $stmt = $conn->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        // Verify password
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            
            // Log admin login
            $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'login', 'Admin logged in')");
            $log_stmt->bind_param("i", $admin['admin_id']);
            $log_stmt->execute();
            
            // Redirect to admin dashboard
            header("Location: admin.php");
            exit();
        } else {
            $login_error = 'Invalid username or password';
        }
    } else {
        $login_error = 'Invalid username or password';
    }
    
    $stmt->close();
}

// If not logged in and not a login attempt, redirect to login page
if (!isAdminLoggedIn()) {
    redirectToLogin();
}

// Create admin_logs table if it doesn't exist
$create_admin_logs_table = "CREATE TABLE IF NOT EXISTS admin_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admin(admin_id)
)";

if ($conn->query($create_admin_logs_table) === FALSE) {
    error_log("Error creating admin_logs table: " . $conn->error);
}

// Replace the simulated data section with database queries
// Fetch real property data from database
$properties = [];
$property_query = "SELECT p.*, l.full_name as lessor_name, l.lessor_id 
                   FROM property p 
                   JOIN lessor l ON p.lessor_id = l.lessor_id 
                   ORDER BY p.created_at DESC";
$property_result = $conn->query($property_query);

if ($property_result && $property_result->num_rows > 0) {
    while ($row = $property_result->fetch_assoc()) {
        // Process images
        $images = isset($row['images']) ? json_decode($row['images'], true) : [];
        if ($images === null) $images = [];
        
        $properties[] = [
            'property_id' => $row['property_id'],
            'property_name' => $row['property_name'],
            'type' => $row['property_type'],
            'location' => $row['location'],
            'price' => $row['price'],
            'status' => $row['status'],
            'lessor_id' => $row['lessor_id'],
            'lessor_name' => $row['lessor_name'],
            'created_at' => $row['created_at'],
            'images' => $images
        ];
    }
}

// Fetch real user data
$users = [];
// Query tenants
$tenant_query = "SELECT tenant_id as id, 'tenant' as type, full_name, email, created_at FROM tenant ORDER BY created_at DESC";
$tenant_result = $conn->query($tenant_query);

if ($tenant_result && $tenant_result->num_rows > 0) {
    while ($row = $tenant_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Query lessors
$lessor_query = "SELECT lessor_id as id, 'lessor' as type, full_name, email, created_at FROM lessor ORDER BY created_at DESC";
$lessor_result = $conn->query($lessor_query);

if ($lessor_result && $lessor_result->num_rows > 0) {
    while ($row = $lessor_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Combined query to get activity logs from different actions
$activity_logs = [];

// Query tenant property views/bookings
$tenant_property_query = "SELECT 
                          t.tenant_id as user_id,
                          'tenant' as user_type,
                          t.full_name as user_name,
                          'added to favourites' as action,
                          p.property_id,
                          p.property_name,
                          NOW() as timestamp,
                          'Added property to favourites' as additional_info
                      FROM 
                          favourites f
                      JOIN 
                          tenant t ON f.tenant_id = t.tenant_id
                      JOIN 
                          property p ON f.lessor_property_id = p.property_id
                      ORDER BY 
                          p.property_id DESC
                      LIMIT 10";

$result = $conn->query($tenant_property_query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activity_logs[] = $row;
    }
}

// Query lessor property additions/updates
$lessor_property_query = "SELECT 
                          l.lessor_id as user_id,
                          'lessor' as user_type,
                          l.full_name as user_name,
                          CASE 
                              WHEN p.updated_at > p.created_at THEN 'updated'
                              ELSE 'added'
                          END as action,
                          p.property_id,
                          p.property_name,
                          CASE 
                              WHEN p.updated_at > p.created_at THEN p.updated_at
                              ELSE p.created_at
                          END as timestamp,
                          CASE 
                              WHEN p.updated_at > p.created_at THEN 'Updated property details'
                              ELSE 'Added new property'
                          END as additional_info
                      FROM 
                          property p
                      JOIN 
                          lessor l ON p.lessor_id = l.lessor_id
                      ORDER BY 
                          timestamp DESC
                      LIMIT 10";

$result = $conn->query($lessor_property_query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activity_logs[] = $row;
    }
}

// Query feedback submissions as activities
$feedback_activity_query = "SELECT 
                           CASE 
                               WHEN f.user_type = 'tenant' THEN t.tenant_id
                               WHEN f.user_type = 'lessor' THEN l.lessor_id
                           END as user_id,
                           f.user_type,
                           CASE 
                               WHEN f.user_type = 'tenant' THEN t.full_name
                               WHEN f.user_type = 'lessor' THEN l.full_name
                           END as user_name,
                           'submitted feedback' as action,
                           NULL as property_id,
                           NULL as property_name,
                           f.created_at as timestamp,
                           SUBSTRING(f.comment, 1, 50) as additional_info
                       FROM 
                           feedback f
                       LEFT JOIN 
                           tenant t ON f.user_type = 'tenant' AND f.user_id = t.tenant_id
                       LEFT JOIN 
                           lessor l ON f.user_type = 'lessor' AND f.user_id = l.lessor_id
                       ORDER BY 
                           f.created_at DESC
                       LIMIT 10";

$result = $conn->query($feedback_activity_query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activity_logs[] = $row;
    }
}

// Payment activities from payment_queue
$payment_activity_query = "SELECT 
                          t.tenant_id as user_id,
                          'tenant' as user_type,
                          t.full_name as user_name,
                          'added to payment queue' as action,
                          p.property_id,
                          p.property_name,
                          pq.created_at as timestamp,
                          CONCAT('Status: ', pq.status) as additional_info
                      FROM 
                          payment_queue pq
                      JOIN 
                          tenant t ON pq.tenant_id = t.tenant_id
                      JOIN 
                          property p ON pq.property_id = p.property_id
                      ORDER BY 
                          pq.created_at DESC
                      LIMIT 10";

$result = $conn->query($payment_activity_query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activity_logs[] = $row;
    }
}

// Sort all activities by timestamp (most recent first)
usort($activity_logs, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});

// Limit to 20 most recent activities
$activity_logs = array_slice($activity_logs, 0, 20);

// Calculate statistics for dashboard
$stats = [
    'total_properties' => count($properties),
    'total_tenants' => count(array_filter($users, function($user) { return $user['type'] === 'tenant'; })),
    'total_lessors' => count(array_filter($users, function($user) { return $user['type'] === 'lessor'; })),
    'pending_approvals' => count(array_filter($properties, function($property) { return $property['status'] === 'Pending'; })),
];

// Calculate total payments amount from payment_queue
$total_payments_query = "SELECT COUNT(*) as total FROM payment_queue WHERE status = 'Completed'";
$total_payments_result = $conn->query($total_payments_query);
$total_payments = 0;
if ($total_payments_result && $row = $total_payments_result->fetch_assoc()) {
    $total_payments = $row['total'];
}
$stats['total_payments'] = $total_payments;

// Count total feedback
$feedback_count_query = "SELECT COUNT(*) as total FROM feedback";
$feedback_count_result = $conn->query($feedback_count_query);
$feedback_count = 0;
if ($feedback_count_result && $row = $feedback_count_result->fetch_assoc()) {
    $feedback_count = $row['total'];
}
$stats['total_feedback'] = $feedback_count;
// Remove average rating since there is no rating system
$stats['avg_rating'] = 'N/A';

// Close the database connection
// $conn->close(); // Comment out this line to keep the connection open

// Get all table names from the database
$tables_query = "SHOW TABLES";
// Don't create a new connection, use the existing one
// $conn = new mysqli($db_host, $db_username, $db_password, $db_name);
$tables_result = $conn->query($tables_query);
$all_tables = [];

if ($tables_result) {
    while ($table_row = $tables_result->fetch_row()) {
        $table_name = $table_row[0];
        $all_tables[] = $table_name;
    }
}

// Function to get table structure
function getTableStructure($conn, $table_name) {
    $structure_query = "DESCRIBE $table_name";
    $structure_result = $conn->query($structure_query);
    $columns = [];
    
    if ($structure_result) {
        while ($column = $structure_result->fetch_assoc()) {
            $columns[] = $column;
        }
    }
    
    return $columns;
}

// Function to get table data
function getTableData($conn, $table_name, $limit = 10) {
    $data_query = "SELECT * FROM $table_name LIMIT $limit";
    $data_result = $conn->query($data_query);
    $rows = [];
    
    if ($data_result) {
        while ($row = $data_result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    
    return $rows;
}

// Process table update if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_table'])) {
    $table_name = $_POST['table_name'] ?? '';
    $record_id = $_POST['record_id'] ?? '';
    $primary_key = $_POST['primary_key'] ?? 'id';
    
    if (!empty($table_name) && !empty($record_id)) {
        $update_fields = [];
        $update_values = [];
        
        // Get all fields for this table
        $columns = getTableStructure($conn, $table_name);
        
        foreach ($columns as $column) {
            $column_name = $column['Field'];
            
            // Skip the primary key in the update
            if ($column_name === $primary_key) {
                continue;
            }
            
            // Check if this field was submitted in the form
            if (isset($_POST[$column_name])) {
                $update_fields[] = "$column_name = ?";
                $update_values[] = $_POST[$column_name];
            }
        }
        
        if (!empty($update_fields)) {
            // Add the record ID as the last parameter
            $update_values[] = $record_id;
            
            // Create and execute the update query
            $update_query = "UPDATE $table_name SET " . implode(", ", $update_fields) . " WHERE $primary_key = ?";
            $update_stmt = $conn->prepare($update_query);
            
            if ($update_stmt) {
                // Create the type string for bind_param
                $types = str_repeat('s', count($update_values));
                
                // Bind parameters dynamically
                $update_stmt->bind_param($types, ...$update_values);
                
                if ($update_stmt->execute()) {
                    $_SESSION['admin_message'] = "Record updated successfully in $table_name";
                } else {
                    $_SESSION['admin_error'] = "Error updating record: " . $update_stmt->error;
                }
                
                $update_stmt->close();
            } else {
                $_SESSION['admin_error'] = "Error preparing update statement: " . $conn->error;
            }
        }
    }
    
    // Redirect to avoid form resubmission
    header("Location: admin.php?section=database&table=$table_name");
    exit;
}

// Get the current table to display
$current_table = $_GET['table'] ?? '';
$table_structure = [];
$table_data = [];
$primary_key = 'id';

if (!empty($current_table) && in_array($current_table, $all_tables)) {
    $table_structure = getTableStructure($conn, $current_table);
    $table_data = getTableData($conn, $current_table);
    
    // Determine the primary key
    foreach ($table_structure as $column) {
        if ($column['Key'] === 'PRI') {
            $primary_key = $column['Field'];
            break;
        }
    }
}

// Dashboard data section - Fetch all important data from database tables
$dashboard_data = [];

// Get all table names from the database
$tables_query = "SHOW TABLES";
$tables_result = $conn->query($tables_query);
$all_tables = [];

if ($tables_result) {
    while ($table_row = $tables_result->fetch_row()) {
        $table_name = $table_row[0];
        $all_tables[] = $table_name;
        
        // Get count of records in each table
        $count_query = "SELECT COUNT(*) as count FROM $table_name";
        $count_result = $conn->query($count_query);
        $record_count = 0;
        
        if ($count_result && $row = $count_result->fetch_assoc()) {
            $record_count = $row['count'];
        }
        
        // Get sample data from each table (first 5 records)
        $data_query = "SELECT * FROM $table_name LIMIT 5";
        $data_result = $conn->query($data_query);
        $sample_data = [];
        
        if ($data_result) {
            while ($data_row = $data_result->fetch_assoc()) {
                $sample_data[] = $data_row;
            }
        }
        
        // Get table structure
        $structure_query = "DESCRIBE $table_name";
        $structure_result = $conn->query($structure_query);
        $table_structure = [];
        
        if ($structure_result) {
            while ($structure_row = $structure_result->fetch_assoc()) {
                $table_structure[] = $structure_row;
            }
        }
        
        // Add to dashboard data
        $dashboard_data[$table_name] = [
            'count' => $record_count,
            'structure' => $table_structure,
            'sample_data' => $sample_data
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Straight To Your Dream Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --info-color: #3498db;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
            
            --sidebar-width: 280px;
            --header-height: 70px;
            --card-border-radius: 10px;
            --main-transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(to bottom, #3498db, #2c3e50);
            color: white;
            z-index: 1000;
            transition: var(--main-transition);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .sidebar-header {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h2 {
            margin-left: 10px;
            font-size: 22px;
            font-weight: 600;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-category {
            padding: 10px 20px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.6);
            margin-top: 15px;
        }
        
        .menu-item {
            position: relative;
        }
        
        .menu-item a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: var(--main-transition);
        }
        
        .menu-item a:hover, .menu-item a.active {
            background-color: rgba(255,255,255,0.2);
            border-left: 4px solid white;
        }
        
        .menu-item i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: calc(var(--header-height) + 20px) 20px 20px;
            transition: var(--main-transition);
        }
        
        /* Header Styles */
        .header {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--header-height);
            background-color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            z-index: 999;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: var(--main-transition);
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--dark-color);
            font-size: 20px;
            cursor: pointer;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
        }
        
        .user-info {
            margin-right: 15px;
            text-align: right;
        }
        
        .user-info h3 {
            font-size: 16px;
            color: var(--dark-color);
        }
        
        .user-info p {
            font-size: 12px;
            color: #777;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        /* Dashboard Stats */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 24px;
        }
        
        .icon-primary {
            background-color: rgba(0, 123, 255, 0.1);
            color: #007bff;
        }
        
        .icon-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .icon-warning {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }
        
        .icon-info {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 600;
            margin: 10px 0;
        }
        
        .stat-title {
            color: #6c757d;
            font-size: 14px;
        }
        
        .stat-change {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 20px;
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }
        
        /* Panels */
        .panel {
            background: white;
            border-radius: var(--card-border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            overflow: hidden;
            transition: var(--main-transition);
        }
        
        .panel:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .panel-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #f8f9fa;
        }
        
        .panel-header h2 {
            font-size: 18px;
            font-weight: 500;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }
        
        .panel-header h2 i {
            margin-right: 10px;
            color: var(--primary-color);
        }
        
        .panel-header a {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            transition: var(--main-transition);
            border: 1px solid var(--primary-color);
            padding: 5px 10px;
            border-radius: 4px;
        }
        
        .panel-header a:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .panel-body {
            padding: 20px;
        }
        
        /* Property Table */
        .property-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .property-table th,
        .property-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .property-table th {
            font-weight: 500;
            color: #555;
            background-color: #f9fafb;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .property-table tr:last-child td {
            border-bottom: none;
        }
        
        .property-table tr:hover {
            background-color: #f9fafb;
        }
        
        .property-info {
            display: flex;
            align-items: center;
        }
        
        .property-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .property-details h3 {
            font-size: 16px;
            margin-bottom: 3px;
            color: var(--dark-color);
        }
        
        .property-details p {
            font-size: 13px;
            color: #777;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-completed {
            background-color: #28a745;
            color: white;
        }
        
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .status-partial {
            background-color: #17a2b8;
            color: white;
        }
        
        .action-btn {
            display: inline-block;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background-color: #f1f3f5;
            color: #555;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            margin-right: 5px;
            cursor: pointer;
            transition: var(--main-transition);
        }
        
        .action-btn:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .action-btn.edit:hover {
            background-color: var(--info-color);
        }

        .action-btn.delete:hover {
            background-color: var(--danger-color);
        }
        
        /* User Activity */
        .user-activity {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .activity-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .activity-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 600;
            margin-right: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .tenant-avatar {
            background: linear-gradient(to right, var(--success-color), #27ae60);
        }
        
        .lessor-avatar {
            background: linear-gradient(to right, var(--warning-color), #e67e22);
        }
        
        .activity-content h4 {
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .activity-content h4 .user-type {
            margin-left: 10px;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 10px;
        }
        
        .tenant-type {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }
        
        .lessor-type {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
        }
        
        .activity-content p {
            font-size: 13px;
            color: #777;
            margin-bottom: 5px;
        }
        
        .activity-content .time {
            font-size: 12px;
            color: #aaa;
        }
        
        /* Feedback styles */
        .feedback-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            border-left: 3px solid transparent;
            transition: var(--main-transition);
        }

        .feedback-item:hover {
            background-color: #f9fafb;
            border-left-color: var(--primary-color);
        }

        .feedback-item:last-child {
            border-bottom: none;
        }

        .feedback-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .feedback-user {
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        .feedback-user-type {
            margin-left: 8px;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 10px;
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--primary-color);
        }

        .feedback-user-type.tenant {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }

        .feedback-user-type.lessor {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
        }

        .feedback-rating {
            display: flex;
            align-items: center;
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 500;
        }

        .star {
            color: #f39c12;
            margin-left: 3px;
        }

        .feedback-property {
            font-size: 13px;
            color: #555;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }

        .feedback-property i {
            margin-right: 5px;
            color: var(--primary-color);
        }

        .feedback-text {
            font-size: 14px;
            line-height: 1.5;
            color: #333;
            margin-bottom: 8px;
            padding: 10px;
            background-color: #f9fafb;
            border-radius: 8px;
            position: relative;
        }

        .feedback-text:before {
            content: '"';
            position: absolute;
            top: 0;
            left: 5px;
            font-size: 24px;
            color: #ddd;
        }

        .feedback-text:after {
            content: '"';
            position: absolute;
            bottom: 0;
            right: 5px;
            font-size: 24px;
            color: #ddd;
        }

        .feedback-date {
            font-size: 12px;
            color: #aaa;
            text-align: right;
        }

        /* Payment styles */
        .payment-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--main-transition);
            border-left: 3px solid transparent;
        }

        .payment-item:hover {
            background-color: #f9fafb;
            border-left-color: var(--primary-color);
        }

        .payment-item:last-child {
            border-bottom: none;
        }

        .payment-info {
            flex: 1;
        }

        .payment-property {
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }

        .payment-property i {
            margin-right: 5px;
            color: var(--primary-color);
        }

        .payment-tenant {
            font-size: 13px;
            color: #555;
            margin-bottom: 3px;
            display: flex;
            align-items: center;
        }

        .payment-tenant i {
            margin-right: 5px;
            color: var(--success-color);
        }

        .payment-type {
            font-size: 12px;
            color: #777;
            display: flex;
            align-items: center;
        }

        .payment-type i {
            margin-right: 5px;
            color: var(--info-color);
        }

        .payment-amount {
            font-weight: 600;
            color: #28a745;
        }
        
        /* Tab styles */
        .tabs {
            display: flex;
            background-color: #f9fafb;
            border-radius: 5px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .tab {
            padding: 12px 20px;
            cursor: pointer;
            transition: var(--main-transition);
            font-weight: 500;
            flex: 1;
            text-align: center;
        }

        .tab.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar.expanded {
                width: var(--sidebar-width);
            }
            
            .sidebar-header h2,
            .menu-category,
            .menu-item span {
                display: none;
            }
            
            .sidebar.expanded .sidebar-header h2,
            .sidebar.expanded .menu-category,
            .sidebar.expanded .menu-item span {
                display: block;
            }
            
            .menu-item a {
                justify-content: center;
                padding: 15px;
            }
            
            .sidebar.expanded .menu-item a {
                justify-content: flex-start;
                padding: 15px 20px;
            }
            
            .menu-item i {
                margin-right: 0;
            }
            
            .sidebar.expanded .menu-item i {
                margin-right: 15px;
            }
            
            .main-content,
            .header {
                left: 70px;
            }
            
            .main-content.expanded,
            .header.expanded {
                left: var(--sidebar-width);
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .panels-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 576px) {
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
            
            .user-info {
                display: none;
            }
            
            .property-table th:nth-child(3),
            .property-table td:nth-child(3) {
                display: none;
            }
        }

        /* Live update section styles */
        .live-updates {
            background-color: white;
            border-radius: var(--card-border-radius);
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }

        .live-updates:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--info-color));
        }

        .live-updates-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .live-updates-header h3 {
            display: flex;
            align-items: center;
            font-size: 18px;
            font-weight: 500;
            color: var(--dark-color);
        }

        .live-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            background-color: var(--success-color);
            border-radius: 50%;
            margin-right: 10px;
            position: relative;
        }

        .live-indicator:after {
            content: '';
            position: absolute;
            top: -5px;
            left: -5px;
            right: -5px;
            bottom: -5px;
            background-color: var(--success-color);
            border-radius: 50%;
            opacity: 0.4;
            animation: ping 1.5s cubic-bezier(0, 0, 0.2, 1) infinite;
        }

        @keyframes ping {
            75%, 100% {
                transform: scale(2);
                opacity: 0;
            }
        }

        #current-time {
            background-color: var(--dark-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .activity-log {
            max-height: 300px;
            overflow-y: auto;
            padding-right: 10px;
        }

        .activity-log::-webkit-scrollbar {
            width: 6px;
        }

        .activity-log::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .activity-log::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 10px;
        }

        .activity-log::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }

        /* Tab styles */
        .tabs {
            display: flex;
            background-color: #f9fafb;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .tab {
            padding: 12px 20px;
            cursor: pointer;
            transition: var(--main-transition);
            font-weight: 500;
            flex: 1;
            text-align: center;
            color: #555;
            position: relative;
        }

        .tab:not(:last-child):after {
            content: '';
            position: absolute;
            right: 0;
            top: 20%;
            height: 60%;
            width: 1px;
            background-color: #eee;
        }

        .tab.active {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Admin credentials form styles */
        .admin-credentials {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .admin-credentials h3 {
            margin-bottom: 15px;
            font-size: 18px;
            color: var(--dark-color);
        }

        .credentials-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .credentials-form .form-group {
            margin-bottom: 0;
        }

        .save-credentials-btn {
            grid-column: span 2;
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--main-transition);
        }

        .save-credentials-btn:hover {
            background-color: var(--secondary-color);
        }
        
        /* Database Overview Section Styles */
        .database-overview {
            margin-top: 20px;
        }
        
        .database-table {
            margin-bottom: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #f5f5f5;
            padding: 15px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .table-header:hover {
            background-color: #e9e9e9;
        }
        
        .table-header h3 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        
        .record-count {
            color: #666;
            font-size: 14px;
            font-weight: normal;
        }
        
        .table-content {
            padding: 20px;
            background-color: #fff;
            border-top: 1px solid #e0e0e0;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .view-all-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 15px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .view-all-btn:hover {
            background-color: #45a049;
        }
        
        .empty-data-message {
            padding: 15px;
            background-color: #f8f9fa;
            border-left: 4px solid #17a2b8;
            margin-top: 15px;
            color: #666;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-home fa-lg"></i>
            <h2>STYDH Admin</h2>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-category">Dashboard</div>
            <div class="menu-item">
                <a href="#" class="active" data-section="dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </div>
            
            <div class="menu-category">Property Management</div>
            <div class="menu-item">
                <a href="#" data-section="properties">
                    <i class="fas fa-building"></i>
                    <span>All Properties</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="#" data-section="pending-properties">
                    <i class="fas fa-clock"></i>
                    <span>Pending Approvals</span>
                </a>
            </div>
            
            <div class="menu-category">User Management</div>
            <div class="menu-item">
                <a href="#" data-section="tenants">
                    <i class="fas fa-users"></i>
                    <span>Buyers</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="#" data-section="lessors">
                    <i class="fas fa-user-tie"></i>
                    <span>Sellers</span>
                </a>
            </div>
            
            <div class="menu-category">Activity & Payments</div>
            <div class="menu-item">
                <a href="#" data-section="activity-logs">
                    <i class="fas fa-history"></i>
                    <span>Activity Logs</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="#" data-section="payments">
                    <i class="fas fa-credit-card"></i>
                    <span>Payment History</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="#" data-section="feedback">
                    <i class="fas fa-comment-alt"></i>
                    <span>User Feedback</span>
                </a>
            </div>
            
            <div class="menu-category">System</div>
            <div class="menu-item">
                <a href="#" data-section="database">
                    <i class="fas fa-database"></i>
                    <span>Database</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="#" data-section="settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="#" onclick="confirmLogout(event)">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Header -->
    <div class="header" id="header">
        <button class="toggle-sidebar" id="toggle-sidebar">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="user-profile">
            <div class="user-info">
                <h3><?php echo isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin'; ?></h3>
                <p>Administrator</p>
            </div>
            <div class="user-avatar">
                <?php echo isset($_SESSION['admin_name']) ? substr($_SESSION['admin_name'], 0, 1) : 'A'; ?>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <!-- Dashboard Section -->
        <div id="dashboard-section" class="content-section active">
            <h1 style="margin-bottom: 30px;">Dashboard Overview</h1>
            
            <!-- Live Updates Section -->
            <div class="live-updates">
                <div class="live-updates-header">
                    <h3><span class="live-indicator"></span> Real-time Activity</h3>
                    <span id="current-time">-</span>
                </div>
                <div id="activity-log" class="activity-log">
                    <!-- Live updates will be populated here via JavaScript -->
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="dashboard-stats">
                <div class="stat-card primary">
                    <div class="stat-header">
                        <div class="stat-icon icon-primary">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-properties">0</div>
                    <div class="stat-title"><i class="fas fa-chart-line"></i> Total Properties</div>
                    <div class="stat-change">+12% <i class="fas fa-arrow-up"></i></div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon icon-success">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-tenants">0</div>
                    <div class="stat-title"><i class="fas fa-chart-line"></i> Total Buyers</div>
                    <div class="stat-change">+8% <i class="fas fa-arrow-up"></i></div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-header">
                        <div class="stat-icon icon-warning">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-lessors">0</div>
                    <div class="stat-title"><i class="fas fa-chart-line"></i> Total Sellers</div>
                    <div class="stat-change">+5% <i class="fas fa-arrow-up"></i></div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-header">
                        <div class="stat-icon icon-danger">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pending-approvals">0</div>
                    <div class="stat-title"><i class="fas fa-exclamation-circle"></i> Pending Approvals</div>
                    <div class="stat-change">+3% <i class="fas fa-arrow-up"></i></div>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-header">
                        <div class="stat-icon icon-info">
                            <i class="fas fa-credit-card"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-payments">₹0</div>
                    <div class="stat-title"><i class="fas fa-chart-line"></i> Total Payments</div>
                    <div class="stat-change">+15% <i class="fas fa-arrow-up"></i></div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon icon-success">
                            <i class="fas fa-comment"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-feedback">0</div>
                    <div class="stat-title"><i class="fas fa-comments"></i> Total Feedback</div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-header">
                        <div class="stat-icon icon-success">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="avg-rating">0.0</div>
                    <div class="stat-title"><i class="fas fa-thumbs-up"></i> Average Rating</div>
                    <div class="stat-change">+0.3 <i class="fas fa-arrow-up"></i></div>
                </div>
            </div>
            
            <!-- Content Panels -->
            <div class="panels-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
                <!-- Recent Properties Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <h2><i class="fas fa-building"></i> Recent Properties</h2>
                        <a href="#" data-section="properties"><i class="fas fa-eye"></i> View All</a>
                    </div>
                    <div class="panel-body">
                        <table class="property-table" id="recent-properties-table">
                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Owner</th>
                                    <th>Location</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Recent User Activity Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <h2><i class="fas fa-history"></i> User Activity</h2>
                        <a href="#" data-section="activity-logs"><i class="fas fa-eye"></i> View All</a>
                    </div>
                    <div class="panel-body">
                        <ul class="user-activity" id="recent-user-activity">
                            <!-- Will be populated by JavaScript -->
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="panels-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                <!-- Recent Payments Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <h2><i class="fas fa-credit-card"></i> Recent Payments</h2>
                        <a href="#" data-section="payments"><i class="fas fa-eye"></i> View All</a>
                    </div>
                    <div class="panel-body">
                        <div id="recent-payments">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                </div>
                
                <!-- Recent Feedback Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <h2><i class="fas fa-comment-alt"></i> Recent Feedback</h2>
                        <a href="#" data-section="feedback"><i class="fas fa-eye"></i> View All</a>
                    </div>
                    <div class="panel-body">
                        <div id="recent-feedback">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Activity Logs Section -->
        <div id="activity-logs-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Activity Logs</h1>
            
            <div class="panel">
                <div class="panel-header">
                    <h2>User Activity History</h2>
                </div>
                <div class="panel-body">
                    <div class="tabs">
                        <div class="tab active" data-tab="all-activity">All Activity</div>
                        <div class="tab" data-tab="tenant-activity">Tenant Activity</div>
                        <div class="tab" data-tab="lessor-activity">Lessor Activity</div>
                    </div>
                    
                    <div id="all-activity" class="tab-content active">
                        <table class="property-table" id="all-activity-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Action</th>
                                    <th>Property</th>
                                    <th>Details</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    
                    <div id="tenant-activity" class="tab-content">
                        <table class="property-table" id="tenant-activity-table">
                            <thead>
                                <tr>
                                    <th>Buyer</th>
                                    <th>Action</th>
                                    <th>Property</th>
                                    <th>Details</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    
                    <div id="lessor-activity" class="tab-content">
                        <table class="property-table" id="lessor-activity-table">
                            <thead>
                                <tr>
                                    <th>Seller</th>
                                    <th>Action</th>
                                    <th>Property</th>
                                    <th>Details</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Payments Section -->
        <div id="payments-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Payment History</h1>
            
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon icon-primary">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-payments-amount">₹0</div>
                    <div class="stat-title">Total Payments Received</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon icon-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="completed-payments">0</div>
                    <div class="stat-title">Completed Payments</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon icon-warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="pending-payments">0</div>
                    <div class="stat-title">Pending Payments</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon icon-info">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                    <div class="stat-value" id="total-remaining">₹0</div>
                    <div class="stat-title">Total Remaining Amount</div>
                </div>
            </div>
            
            <div class="panel">
                <div class="panel-header">
                    <h2>All Payments</h2>
                </div>
                <div class="panel-body">
                    <table class="property-table" id="payments-table">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Property</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Remaining</th>
                                <th>Type</th>
                                <th>Last Payment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Feedback Section -->
        <div id="feedback-section" class="content-section">
            <h1 style="margin-bottom: 30px;">User Feedback</h1>
            
            <div class="panel">
                <div class="panel-header">
                    <h2>All Feedback</h2>
                </div>
                <div class="panel-body">
                    <div class="tabs">
                        <div class="tab active" data-tab="all-feedback">All Feedback</div>
                        <div class="tab" data-tab="tenant-feedback">Tenant Feedback</div>
                        <div class="tab" data-tab="lessor-feedback">Lessor Feedback</div>
                    </div>
                    
                    <div id="all-feedback" class="tab-content active">
                        <div id="all-feedback-list">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                    
                    <div id="tenant-feedback" class="tab-content">
                        <div id="tenant-feedback-list">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                    
                    <div id="lessor-feedback" class="tab-content">
                        <div id="lessor-feedback-list">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Properties Section -->
        <div id="properties-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Property Management</h1>
            
            <div class="panel">
                <div class="panel-header">
                    <h2>All Properties</h2>
                </div>
                <div class="panel-body">
                    <table class="property-table" id="all-properties-table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Owner</th>
                                <th>Location</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- All other sections would be added here -->
        
        <!-- Placeholder for other sections -->
        <div id="pending-properties-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Pending Approvals</h1>
            <div class="panel">
                <div class="panel-body">
                    <p>This section would show properties pending approval.</p>
                </div>
            </div>
        </div>
        
        <div id="tenants-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Tenant Management</h1>
            <div class="panel">
                <div class="panel-body">
                    <p>This section would show tenant management.</p>
                </div>
            </div>
        </div>
        
        <div id="lessors-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Lessor Management</h1>
            <div class="panel">
                <div class="panel-body">
                    <p>This section would show lessor management.</p>
                </div>
            </div>
        </div>
        
        <div id="settings-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Settings</h1>
            <div class="panel">
                <div class="panel-body">
                    <p>This section would show settings options.</p>
                </div>
            </div>
        </div>
        
        <!-- Database Section -->
        <div id="database-section" class="content-section">
            <h1 style="margin-bottom: 30px;">Database Management</h1>
            
            <div class="panel">
                <div class="panel-header">
                    <h2>Database Tables</h2>
                </div>
                <div class="panel-body">
                    <table class="property-table" id="database-tables">
                        <thead>
                            <tr>
                                <th>Table Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_tables as $table): ?>
                                <tr>
                                    <td><?php echo $table; ?></td>
                                    <td>
                                        <a href="admin.php?section=database&table=<?php echo $table; ?>" class="action-btn">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php if (!empty($current_table)): ?>
                <div class="panel">
                    <div class="panel-header">
                        <h2><?php echo $current_table; ?> Table Structure</h2>
                    </div>
                    <div class="panel-body">
                        <table class="property-table" id="table-structure">
                            <thead>
                                <tr>
                                    <th>Field</th>
                                    <th>Type</th>
                                    <th>Null</th>
                                    <th>Key</th>
                                    <th>Default</th>
                                    <th>Extra</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($table_structure as $column): ?>
                                    <tr>
                                        <td><?php echo $column['Field']; ?></td>
                                        <td><?php echo $column['Type']; ?></td>
                                        <td><?php echo $column['Null']; ?></td>
                                        <td><?php echo $column['Key']; ?></td>
                                        <td><?php echo $column['Default']; ?></td>
                                        <td><?php echo $column['Extra']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="panel">
                    <div class="panel-header">
                        <h2><?php echo $current_table; ?> Table Data</h2>
                    </div>
                    <div class="panel-body">
                        <table class="property-table" id="table-data">
                            <thead>
                                <tr>
                                    <?php foreach ($table_structure as $column): ?>
                                        <th><?php echo $column['Field']; ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($table_data as $row): ?>
                                    <tr>
                                        <?php foreach ($table_structure as $column): ?>
                                            <td><?php echo $row[$column['Field']]; ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="panel">
                    <div class="panel-header">
                        <h2>Update <?php echo $current_table; ?> Record</h2>
                    </div>
                    <div class="panel-body">
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <input type="hidden" name="table_name" value="<?php echo $current_table; ?>">
                            <input type="hidden" name="primary_key" value="<?php echo $primary_key; ?>">
                            <input type="hidden" name="record_id" value="<?php echo $table_data[0][$primary_key]; ?>">
                            
                            <?php foreach ($table_structure as $column): ?>
                                <?php if ($column['Field'] !== $primary_key): ?>
                                    <div class="form-group">
                                        <label for="<?php echo $column['Field']; ?>"><?php echo $column['Field']; ?></label>
                                        <input type="text" id="<?php echo $column['Field']; ?>" name="<?php echo $column['Field']; ?>" value="<?php echo $table_data[0][$column['Field']]; ?>">
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            
                            <button type="submit" name="update_table" class="save-credentials-btn">
                                Update Record
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Database Overview Section -->
            <div class="panel" style="margin-top: 30px;">
                <div class="panel-header">
                    <h2>Database Overview</h2>
                    <p>Complete data from all database tables</p>
                </div>
                <div class="panel-body">
                    <div class="database-overview">
                        <?php foreach ($dashboard_data as $table_name => $table_info): ?>
                            <div class="database-table">
                                <div class="table-header" onclick="toggleTableData('<?php echo $table_name; ?>')">
                                    <h3><?php echo $table_name; ?> <span class="record-count">(<?php echo $table_info['count']; ?> records)</span></h3>
                                    <i class="fas fa-chevron-down" id="icon-<?php echo $table_name; ?>"></i>
                                </div>
                                <div class="table-content" id="content-<?php echo $table_name; ?>" style="display: none;">
                                    <h4>Table Structure</h4>
                                    <div class="table-responsive">
                                        <table class="property-table">
                                            <thead>
                                                <tr>
                                                    <th>Field</th>
                                                    <th>Type</th>
                                                    <th>Null</th>
                                                    <th>Key</th>
                                                    <th>Default</th>
                                                    <th>Extra</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($table_info['structure'] as $column): ?>
                                                    <tr>
                                                        <td><?php echo $column['Field']; ?></td>
                                                        <td><?php echo $column['Type']; ?></td>
                                                        <td><?php echo $column['Null']; ?></td>
                                                        <td><?php echo $column['Key']; ?></td>
                                                        <td><?php echo $column['Default'] ?? 'NULL'; ?></td>
                                                        <td><?php echo $column['Extra']; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <?php if (!empty($table_info['sample_data'])): ?>
                                        <h4 style="margin-top: 20px;">Table Data</h4>
                                        <div class="table-responsive">
                                            <table class="property-table">
                                                <thead>
                                                    <tr>
                                                        <?php foreach ($table_info['structure'] as $column): ?>
                                                            <th><?php echo $column['Field']; ?></th>
                                                        <?php endforeach; ?>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($table_info['sample_data'] as $row): ?>
                                                        <tr>
                                                            <?php foreach ($table_info['structure'] as $column): ?>
                                                                <td>
                                                                    <?php 
                                                                        $field = $column['Field'];
                                                                        echo isset($row[$field]) ? htmlspecialchars(substr($row[$field], 0, 50)) : 'NULL'; 
                                                                        if (isset($row[$field]) && strlen($row[$field]) > 50) echo '...';
                                                                    ?>
                                                                </td>
                                                            <?php endforeach; ?>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <a href="admin.php?section=database&table=<?php echo $table_name; ?>" class="view-all-btn">
                                            View All Records
                                        </a>
                                    <?php else: ?>
                                        <div class="empty-data-message">No data available in this table.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Global variables for data
        let properties = <?php echo json_encode($properties); ?>;
        let users = <?php echo json_encode($users); ?>;
        let activityLogs = <?php echo json_encode($activity_logs); ?>;
        let stats = <?php echo json_encode($stats); ?>;
        
        // DOM elements
        const contentSections = document.querySelectorAll('.content-section');
        const menuItems = document.querySelectorAll('.menu-item a');
        const tabLinks = document.querySelectorAll('.tab');
        const tabContents = document.querySelectorAll('.tab-content');
        
        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle sidebar functionality
            const sidebar = document.getElementById('sidebar');
            const header = document.getElementById('header');
            const mainContent = document.getElementById('main-content');
            const toggleBtn = document.getElementById('toggle-sidebar');
            
            toggleBtn.addEventListener('click', function() {
                sidebar.classList.toggle('expanded');
                header.classList.toggle('expanded');
                mainContent.classList.toggle('expanded');
            });
            
            // Function to confirm property deletion
            window.confirmDelete = function(propertyId) {
                if (confirm('Are you sure you want to delete this property?')) {
                    // Send AJAX request to delete property
                    fetch('delete_property.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'property_id=' + propertyId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Property deleted successfully');
                            // Refresh the properties table
                            refreshPropertiesTable();
                        } else {
                            alert('Error deleting property: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while deleting the property');
                    });
                }
            };
            
            // Initialize sidebar state based on screen size
            function checkScreenSize() {
                if (window.innerWidth <= 992) {
                    sidebar.classList.remove('expanded');
                    header.classList.remove('expanded');
                    mainContent.classList.remove('expanded');
                } else {
                    sidebar.classList.add('expanded');
                    header.classList.add('expanded');
                    mainContent.classList.add('expanded');
                }
            }
            
            // Check on load and resize
            checkScreenSize();
            window.addEventListener('resize', checkScreenSize);
            
            // Initialize dashboard content
            initDashboard();
            
            // Initialize navigation
            initNavigation();
            
            // Initialize tabs
            initTabs();
            
            // Start real-time updates
            startRealTimeUpdates();
            
            // Show the appropriate section based on URL parameter
            const urlParams = new URLSearchParams(window.location.search);
            const section = urlParams.get('section');
            
            if (section) {
                showSection(section);
                
                // Update active menu item
                document.querySelectorAll('.menu-item a').forEach(item => {
                    if (item.getAttribute('data-section') === section) {
                        item.parentElement.classList.add('active');
                    } else {
                        item.parentElement.classList.remove('active');
                    }
                });
            }
            
            // Function to show a specific section
            function showSection(sectionId) {
                // Hide all sections
                document.querySelectorAll('.content-section').forEach(section => {
                    section.style.display = 'none';
                });
                
                // Show the selected section
                const selectedSection = document.getElementById(sectionId + '-section');
                if (selectedSection) {
                    selectedSection.style.display = 'block';
                }
                
                // Update URL without reloading the page
                const url = new URL(window.location);
                url.searchParams.set('section', sectionId);
                window.history.pushState({}, '', url);
            }
        });
        
        // Initialize dashboard data
        function initDashboard() {
            // Update stats
            document.getElementById('total-properties').textContent = stats.total_properties;
            document.getElementById('total-tenants').textContent = stats.total_tenants;
            document.getElementById('total-lessors').textContent = stats.total_lessors;
            document.getElementById('pending-approvals').textContent = stats.pending_approvals;
            document.getElementById('total-payments').textContent = '₹' + numberWithCommas(stats.total_payments);
            document.getElementById('total-feedback').textContent = stats.total_feedback;
            
            // Update payment stats
            document.getElementById('total-payments-amount').textContent = '₹' + numberWithCommas(stats.total_payments);
            
            // Populate properties table
            populatePropertiesTable();
            
            // Populate recent user activity
            populateRecentActivity();
            
            // Populate all activity logs
            populateActivityLogs();
            
            // Populate recent payments
            populateRecentPayments();
            
            // Populate all payments
            populateAllPayments();
            
            // Populate recent feedback
            populateRecentFeedback();
            
            // Populate all feedback
            populateAllFeedback();
        }
        
        // Initialize navigation between sections
        function initNavigation() {
            menuItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetSection = this.getAttribute('data-section');
                    
                    // Remove active class from all menu items and sections
                    menuItems.forEach(mi => mi.classList.remove('active'));
                    contentSections.forEach(section => section.classList.remove('active'));
                    
                    // Add active class to clicked item and target section
                    this.classList.add('active');
                    document.getElementById(targetSection + '-section').classList.add('active');
                });
            });
        }
        
        // Initialize tabs functionality
        function initTabs() {
            tabLinks.forEach(tab => {
                tab.addEventListener('click', function() {
                    const parent = this.parentElement;
                    const tabId = this.getAttribute('data-tab');
                    
                    // Remove active class from all tabs in this group
                    parent.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                    
                    // Add active class to clicked tab
                    this.classList.add('active');
                    
                    // Find tab contents container and update active content
                    const tabContentsContainer = parent.parentElement;
                    tabContentsContainer.querySelectorAll('.tab-content').forEach(content => {
                        content.classList.remove('active');
                    });
                    
                    tabContentsContainer.querySelector('#' + tabId).classList.add('active');
                });
            });
        }
        
        // Start real-time updates
        function startRealTimeUpdates() {
            // Update current time every second
            setInterval(updateCurrentTime, 1000);
            
            // Refresh dashboard data every 30 seconds
            setInterval(refreshDashboardData, 30000);
            
            // Refresh activity log every 15 seconds
            setInterval(refreshActivityLog, 15000);
        }
        
        // Update the current time in the dashboard
        function updateCurrentTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString();
            const dateString = now.toLocaleDateString('en-US', {
                weekday: 'short',
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
            
            document.getElementById('current-time').textContent = `${dateString} ${timeString}`;
        }
        
        // Refresh dashboard data
        function refreshDashboardData() {
            fetch('fetch_dashboard_data.php')
                .then(response => response.json())
                .then(data => {
                    // Update stats
                    stats = data.stats;
                    document.getElementById('total-properties').textContent = stats.total_properties;
                    document.getElementById('total-tenants').textContent = stats.total_tenants;
                    document.getElementById('total-lessors').textContent = stats.total_lessors;
                    document.getElementById('pending-approvals').textContent = stats.pending_approvals;
                    document.getElementById('total-payments').textContent = '₹' + numberWithCommas(stats.total_payments);
                    document.getElementById('total-feedback').textContent = stats.total_feedback;
                    
                    // Update properties
                    properties = data.properties;
                    populatePropertiesTable();
                    
                    // Update users
                    users = data.users;
                    
                    // Update activity logs
                    activityLogs = data.activity_logs;
                    populateRecentActivity();
                    populateActivityLogs();
                    
                    // Update payments
                    populateRecentPayments();
                    populateAllPayments();
                    
                    // Update feedback
                    populateRecentFeedback();
                    populateAllFeedback();
                })
                .catch(error => {
                    console.error('Error refreshing dashboard data:', error);
                });
        }
        
        // Refresh activity log
        function refreshActivityLog() {
            fetch('fetch_activity_logs.php')
                .then(response => response.json())
                .then(data => {
                    activityLogs = data;
                    populateRecentActivity();
                    populateActivityLogs();
                    
                    // Add new activities to the live updates section
                    const activityLog = document.getElementById('activity-log');
                    if (activityLog && data.length > 0) {
                        // Get the most recent activity
                        const latestActivity = data[0];
                        
                        // Create the activity element
                        const activityItem = document.createElement('div');
                        activityItem.className = 'activity-item';
                        
                        const now = new Date();
                        const formattedTime = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                        
                        activityItem.innerHTML = `
                            <div style="margin-bottom: 10px; border-bottom: 1px dashed #eee; padding-bottom: 10px;">
                                <span style="font-weight: 500;">${formattedTime}</span>: 
                                <span class="user-type ${latestActivity.user_type === 'tenant' ? 'tenant-type' : 'lessor-type'}" style="padding: 2px 6px;">
                                    ${latestActivity.user_type.charAt(0).toUpperCase() + latestActivity.user_type.slice(1)}
                                </span>
                                <strong>${latestActivity.user_name}</strong> ${latestActivity.action} property "${latestActivity.property_name}"
                            </div>
                        `;
                        
                        // Add to the log (at the top)
                        activityLog.insertBefore(activityItem, activityLog.firstChild);
                        
                        // Limit the number of items to 10
                        if (activityLog.children.length > 10) {
                            activityLog.removeChild(activityLog.lastChild);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error refreshing activity logs:', error);
                });
        }
        
        // Populate properties table with data
        function populatePropertiesTable() {
            const recentPropertiesTable = document.getElementById('recent-properties-table')?.querySelector('tbody');
            const allPropertiesTable = document.getElementById('all-properties-table')?.querySelector('tbody');
            
            if (recentPropertiesTable) recentPropertiesTable.innerHTML = '';
            if (allPropertiesTable) allPropertiesTable.innerHTML = '';
            
            properties.forEach(property => {
                // Recent properties table (dashboard)
                if (recentPropertiesTable) {
                    const row = document.createElement('tr');
                    
                    row.innerHTML = `
                        <td>
                            <div class="property-info">
                                <img src="${property.images[0] || 'default_property.jpg'}" alt="Property" class="property-image">
                                <div class="property-details">
                                    <h3>${property.property_name}</h3>
                                    <p>${property.type}</p>
                                </div>
                            </div>
                        </td>
                        <td>${property.lessor_name}</td>
                        <td>${property.location}</td>
                        <td>₹${numberWithCommas(property.price)}</td>
                        <td>
                            <span class="status-badge status-${property.status.toLowerCase()}">${property.status}</span>
                        </td>
                        <td>
                            <a href="#" class="action-btn" title="View" onclick="viewProperty(${property.property_id})">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="#" class="action-btn" title="Edit" onclick="editProperty(${property.property_id})">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="#" class="action-btn" title="Delete" onclick="confirmDelete(${property.property_id})">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    `;
                    
                    recentPropertiesTable.appendChild(row);
                }
                
                // All properties table
                if (allPropertiesTable) {
                    const row = document.createElement('tr');
                    
                    const date = new Date(property.created_at);
                    const formattedDate = date.toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    });
                    
                    row.innerHTML = `
                        <td>
                            <div class="property-info">
                                <img src="${property.images[0] || 'default_property.jpg'}" alt="Property" class="property-image">
                                <div class="property-details">
                                    <h3>${property.property_name}</h3>
                                    <p>${property.type}</p>
                                </div>
                            </div>
                        </td>
                        <td>${property.lessor_name}</td>
                        <td>${property.location}</td>
                        <td>₹${numberWithCommas(property.price)}</td>
                        <td>
                            <span class="status-badge status-${property.status.toLowerCase()}">${property.status}</span>
                        </td>
                        <td>${formattedDate}</td>
                        <td>
                            <a href="#" class="action-btn" title="View" onclick="viewProperty(${property.property_id})">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="#" class="action-btn" title="Edit" onclick="editProperty(${property.property_id})">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="#" class="action-btn" title="Delete" onclick="confirmDelete(${property.property_id})">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    `;
                    
                    allPropertiesTable.appendChild(row);
                }
            });
        }
        
        // Populate recent activity list
        function populateRecentActivity() {
            const recentActivity = document.getElementById('recent-user-activity');
            if (!recentActivity) return;
            
            recentActivity.innerHTML = '';
            
            // Sort activity logs by timestamp (most recent first)
            const sortedLogs = [...activityLogs].sort((a, b) => {
                return new Date(b.timestamp) - new Date(a.timestamp);
            });
            
            // Take just the most recent 5
            const recentLogs = sortedLogs.slice(0, 5);
            
            recentLogs.forEach(log => {
                const listItem = document.createElement('li');
                listItem.className = 'activity-item';
                
                const avatarClass = log.user_type === 'tenant' ? 'tenant-avatar' : 'lessor-avatar';
                const userTypeClass = log.user_type === 'tenant' ? 'tenant-type' : 'lessor-type';
                const userInitial = log.user_name.charAt(0).toUpperCase();
                
                const date = new Date(log.timestamp);
                const formattedTime = date.toLocaleString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: 'numeric',
                    hour12: true
                });
                
                listItem.innerHTML = `
                    <div class="activity-avatar ${avatarClass}">
                        ${userInitial}
                    </div>
                    <div class="activity-content">
                        <h4>
                            ${log.user_name}
                            <span class="user-type ${userTypeClass}">
                                ${log.user_type.charAt(0).toUpperCase() + log.user_type.slice(1)}
                            </span>
                        </h4>
                        <p>${log.user_name} ${log.action} ${log.property_name ? `property "${log.property_name}"` : ''}</p>
                        <span class="time">${formattedTime}</span>
                    </div>
                `;
                
                recentActivity.appendChild(listItem);
            });
        }
        
        // Populate activity logs tables
        function populateActivityLogs() {
            const allActivityTable = document.getElementById('all-activity-table')?.querySelector('tbody');
            const tenantActivityTable = document.getElementById('tenant-activity-table')?.querySelector('tbody');
            const lessorActivityTable = document.getElementById('lessor-activity-table')?.querySelector('tbody');
            
            if (allActivityTable) allActivityTable.innerHTML = '';
            if (tenantActivityTable) tenantActivityTable.innerHTML = '';
            if (lessorActivityTable) lessorActivityTable.innerHTML = '';
            
            // Sort activity logs by timestamp (most recent first)
            const sortedLogs = [...activityLogs].sort((a, b) => {
                return new Date(b.timestamp) - new Date(a.timestamp);
            });
            
            sortedLogs.forEach(log => {
                const date = new Date(log.timestamp);
                const formattedTime = date.toLocaleString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: 'numeric',
                    hour12: true
                });
                
                // All activity table
                if (allActivityTable) {
                    const row = document.createElement('tr');
                    
                    row.innerHTML = `
                        <td>${log.user_name}</td>
                        <td>${log.user_type.charAt(0).toUpperCase() + log.user_type.slice(1)}</td>
                        <td>${log.action}</td>
                        <td>${log.property_name || 'N/A'}</td>
                        <td>${log.additional_info || 'N/A'}</td>
                        <td>${formattedTime}</td>
                    `;
                    
                    allActivityTable.appendChild(row);
                }
                
                // Tenant activity table
                if (tenantActivityTable && log.user_type === 'tenant') {
                    const row = document.createElement('tr');
                    
                    row.innerHTML = `
                        <td>${log.user_name}</td>
                        <td>${log.action}</td>
                        <td>${log.property_name || 'N/A'}</td>
                        <td>${log.additional_info || 'N/A'}</td>
                        <td>${formattedTime}</td>
                    `;
                    
                    tenantActivityTable.appendChild(row);
                }
                
                // Lessor activity table
                if (lessorActivityTable && log.user_type === 'lessor') {
                    const row = document.createElement('tr');
                    
                    row.innerHTML = `
                        <td>${log.user_name}</td>
                        <td>${log.action}</td>
                        <td>${log.property_name || 'N/A'}</td>
                        <td>${log.additional_info || 'N/A'}</td>
                        <td>${formattedTime}</td>
                    `;
                    
                    lessorActivityTable.appendChild(row);
                }
            });
        }
        
        // Populate recent payments
        function populateRecentPayments() {
            const recentPayments = document.getElementById('recent-payments');
            if (!recentPayments) return;
            
            recentPayments.innerHTML = '';
            
            // Fetch recent payments from the server
            fetch('fetch_recent_payments.php')
                .then(response => response.json())
                .then(payments => {
                    payments.forEach(payment => {
                        const paymentItem = document.createElement('div');
                        paymentItem.className = 'payment-item';
                        
                        const date = new Date(payment.payment_date);
                        const formattedDate = date.toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric'
                        });
                        
                        let statusClass = '';
                        switch (payment.status) {
                            case 'Completed':
                                statusClass = 'status-completed';
                                break;
                            case 'Pending':
                                statusClass = 'status-pending';
                                break;
                            case 'Scheduled':
                                statusClass = 'status-scheduled';
                                break;
                        }
                        
                        paymentItem.innerHTML = `
                            <div class="payment-info">
                                <div class="payment-property">${payment.property_name}</div>
                                <div class="payment-tenant">Tenant: ${payment.tenant_name}</div>
                                <div class="payment-type">${payment.payment_type} - ${formattedDate}</div>
                            </div>
                            <div class="payment-amount">₹${numberWithCommas(payment.amount)}</div>
                            <span class="status-badge ${statusClass}">${payment.status}</span>
                        `;
                        
                        recentPayments.appendChild(paymentItem);
                    });
                })
                .catch(error => {
                    console.error('Error fetching recent payments:', error);
                });
        }
        
        // Populate all payments table
        function populateAllPayments() {
            const paymentsTable = document.getElementById('payments-table')?.querySelector('tbody');
            if (!paymentsTable) return;
            
            paymentsTable.innerHTML = '';
            
            // Fetch all payments from the server
            fetch('fetch_all_payments.php')
                .then(response => response.json())
                .then(payments => {
                    let totalAmount = 0;
                    let totalPaid = 0;
                    let totalRemaining = 0;
                    let completedCount = 0;
                    let pendingCount = 0;

                    payments.forEach(payment => {
                        const row = document.createElement('tr');
                        
                        const date = payment.payment_date ? new Date(payment.payment_date) : new Date();
                        const formattedDate = date.toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric'
                        });
                        
                        let statusClass = '';
                        switch (payment.status.toLowerCase()) {
                            case 'completed':
                                statusClass = 'status-completed';
                                completedCount++;
                                break;
                            case 'pending':
                                statusClass = 'status-pending';
                                pendingCount++;
                                break;
                            case 'partial':
                                statusClass = 'status-partial';
                                pendingCount++;
                                break;
                        }

                        totalAmount += parseFloat(payment.total_amount);
                        totalPaid += parseFloat(payment.amount);
                        totalRemaining += parseFloat(payment.remaining_amount);
                        
                        row.innerHTML = `
                            <td>${payment.tenant_name}</td>
                            <td>${payment.property_name}</td>
                            <td>₹${numberWithCommas(payment.total_amount)}</td>
                            <td>₹${numberWithCommas(payment.amount)}</td>
                            <td>₹${numberWithCommas(payment.remaining_amount)}</td>
                            <td>${payment.payment_type}</td>
                            <td>${formattedDate}</td>
                            <td><span class="status-badge ${statusClass}">${payment.status}</span></td>
                        `;
                        
                        paymentsTable.appendChild(row);
                    });

                    // Update dashboard stats
                    document.getElementById('total-payments-amount').textContent = `₹${numberWithCommas(totalPaid)}`;
                    document.getElementById('completed-payments').textContent = completedCount;
                    document.getElementById('pending-payments').textContent = pendingCount;
                    document.getElementById('total-remaining').textContent = `₹${numberWithCommas(totalRemaining)}`;
                })
                .catch(error => {
                    console.error('Error fetching all payments:', error);
                });
        }
        
        // Populate recent feedback
        function populateRecentFeedback() {
            const recentFeedback = document.getElementById('recent-feedback');
            if (!recentFeedback) return;
            
            recentFeedback.innerHTML = '';
            
            // Fetch recent feedback from the server
            fetch('fetch_recent_feedback.php')
                .then(response => response.json())
                .then(feedback => {
                    feedback.forEach(item => {
                        const feedbackItem = document.createElement('div');
                        feedbackItem.className = 'feedback-item';
                        
                        const date = new Date(item.submitted_at);
                        const formattedDate = date.toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric'
                        });
                        
                        const feedbackHTML = `
                            <div class="feedback-item">
                            <div class="feedback-header">
                                <div class="feedback-user">${item.user_name} (${item.user_type.charAt(0).toUpperCase() + item.user_type.slice(1)})</div>
                            </div>
                            ${item.property_name ? `<div class="feedback-property">Property: ${item.property_name}</div>` : ''}
                            <div class="feedback-text">${item.comment}</div>
                            <div class="feedback-date">${formattedDate}</div>
                            </div>
                        `;
                        
                        recentFeedback.innerHTML += feedbackHTML;
                    });
                })
                .catch(error => {
                    console.error('Error fetching recent feedback:', error);
                });
        }
        
        // Populate all feedback
        function populateAllFeedback() {
            const allFeedbackList = document.getElementById('all-feedback-list');
            const tenantFeedbackList = document.getElementById('tenant-feedback-list');
            const lessorFeedbackList = document.getElementById('lessor-feedback-list');
            
            if (allFeedbackList) allFeedbackList.innerHTML = '';
            if (tenantFeedbackList) tenantFeedbackList.innerHTML = '';
            if (lessorFeedbackList) lessorFeedbackList.innerHTML = '';
            
            // Fetch all feedback from the server
            fetch('fetch_all_feedback.php')
                .then(response => response.json())
                .then(feedback => {
                    feedback.forEach(item => {
                        const date = new Date(item.submitted_at);
                        const formattedDate = date.toLocaleDateString('en-US', {
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric'
                        });
                        
                        const feedbackHTML = `
                            <div class="feedback-item">
                                <div class="feedback-header">
                                    <div class="feedback-user">${item.user_name} (${item.user_type.charAt(0).toUpperCase() + item.user_type.slice(1)})</div>
                                </div>
                                ${item.property_name ? `<div class="feedback-property">Property: ${item.property_name}</div>` : ''}
                                <div class="feedback-text">${item.comment}</div>
                                <div class="feedback-date">${formattedDate}</div>
                            </div>
                        `;
                        
                        // All feedback
                        if (allFeedbackList) {
                            allFeedbackList.innerHTML += feedbackHTML;
                        }
                        
                        // Tenant feedback
                        if (tenantFeedbackList && item.user_type === 'tenant') {
                            tenantFeedbackList.innerHTML += feedbackHTML;
                        }
                        
                        // Lessor feedback
                        if (lessorFeedbackList && item.user_type === 'lessor') {
                            lessorFeedbackList.innerHTML += feedbackHTML;
                        }
                    });
                })
                .catch(error => {
                    console.error('Error fetching all feedback:', error);
                });
        }
        
        // Helper function to format numbers with commas
        function numberWithCommas(x) {
            return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        // Function to toggle table data visibility
        function toggleTableData(tableName) {
            const content = document.getElementById('content-' + tableName);
            const icon = document.getElementById('icon-' + tableName);
            
            if (content.style.display === 'none') {
                content.style.display = 'block';
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
            } else {
                content.style.display = 'none';
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            }
        }
        
        // Function to view property details
        function viewProperty(propertyId) {
            // Redirect to property details page
            window.location.href = `view_property.php?id=${propertyId}`;
        }
        
        // Function to edit property
        function editProperty(propertyId) {
            // Redirect to property edit page
            window.location.href = `edit_property.php?id=${propertyId}`;
        }

        // Add this function at the beginning of the script section
        function confirmLogout(event) {
            event.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'admin_logout.php';
            }
        }
    </script>
</body>
</html> 
