<?php
// Check if user is logged in
$is_logged_in = isset($_SESSION['tenant_id']) || isset($_SESSION['lessor_id']);
$is_tenant = isset($_SESSION['tenant_id']);
$is_lessor = isset($_SESSION['lessor_id']);

// Determine username if logged in
$username = '';
if ($is_tenant && isset($_SESSION['tenant_name'])) {
    $username = $_SESSION['tenant_name'];
} elseif ($is_lessor && isset($_SESSION['lessor_name'])) {
    $username = $_SESSION['lessor_name'];
}

// Get profile picture if it exists
$profile_pic = 'default_profile.jpg'; // Default image
if ($is_tenant && isset($_SESSION['tenant_profile_pic']) && !empty($_SESSION['tenant_profile_pic'])) {
    $profile_pic = 'uploads/' . $_SESSION['tenant_profile_pic'];
} elseif ($is_lessor && isset($_SESSION['lessor_profile_pic']) && !empty($_SESSION['lessor_profile_pic'])) {
    $profile_pic = 'uploads/' . $_SESSION['lessor_profile_pic'];
}

// Remove initials display
$show_initials = false;

?>

<header>
    <div class="top-header">
        <div class="header-content">
            <h1>Straight To Your Dream Home (STYDH)</h1>
            <p>Find your perfect home with us</p>
        </div>
    </div>
    
    <div class="navbar">
        <div class="welcome-text">
            <div class="user-welcome">
                <?php if ($is_logged_in): ?>
                    <img src="<?php echo $profile_pic; ?>" alt="Profile Picture" class="profile-pic">
                    <span class="welcome-message">Welcome, <?php echo htmlspecialchars($username); ?></span>
                <?php else: ?>
                    <span class="welcome-message">Welcome, Guest</span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="profile-container">
            <div class="profile-actions">
                <?php if ($is_logged_in): ?>
                    <div class="dropdown">
                        <button class="profile-btn">
                            <i class="fas fa-user-circle"></i> Menu <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-content">
                            <?php if ($is_tenant): ?>
                                <a href="home.php"><i class="fas fa-home"></i> Dashboard</a>
                                <a href="favourites.php"><i class="fas fa-heart"></i> My Favourites</a>
                                <a href="my_payments.php"><i class="fas fa-credit-card"></i> My Payments</a>
                                <a href="tenant_profile.php"><i class="fas fa-user"></i> My Profile</a>
                                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            <?php elseif ($is_lessor): ?>
                                <a href="addmyproperty.php"><i class="fas fa-home"></i> Dashboard</a>
                                <a href="lessor_profile.php"><i class="fas fa-user"></i> My Profile</a>
                                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Login</a>
                    <a href="signup.php" class="btn btn-secondary">Signup</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<style>
    .dropdown {
        position: relative;
        display: inline-block;
    }
    
    .profile-btn {
        background-color: #f9f9f9;
        color: #333;
        padding: 8px 16px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
    }
    
    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        background-color: white;
        min-width: 200px;
        box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
        z-index: 1000;
        border-radius: 4px;
    }
    
    .dropdown-content a {
        color: #333;
        padding: 12px 16px;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: background-color 0.3s;
    }
    
    .dropdown-content a:hover {
        background-color: #f1f1f1;
    }
    
    .dropdown:hover .dropdown-content {
        display: block;
    }
    
    .btn {
        padding: 8px 16px;
        border-radius: 4px;
        text-decoration: none;
        font-size: 14px;
        margin-left: 10px;
    }
    
    .btn-primary {
        background-color: #2193b0;
        color: white;
    }
    
    .btn-secondary {
        background-color: white;
        color: #2193b0;
        border: 1px solid #2193b0;
    }
</style> 