<?php
session_start();
require_once 'db_connect.php';

// Function to format number in Indian currency style
function format_indian_currency($number) {
    // Convert to integer to remove any decimal points
    $number = (int)$number;
    
    // Convert to string for manipulation
    $str = (string)$number;
    $length = strlen($str);
    
    // For numbers less than 1000
    if ($length <= 3) {
        return $str;
    }
    
    // For numbers greater than 999
    // First, get the last 3 digits
    $last_three = substr($str, -3);
    // Get the remaining digits
    $remaining = substr($str, 0, -3);
    $remaining_length = strlen($remaining);
    
    // Format the remaining digits with commas after every 2 digits from right
    $formatted = '';
    for ($i = 0; $i < $remaining_length; $i++) {
        if ($i > 0 && ($remaining_length - $i) % 2 == 0) {
            $formatted .= ',';
        }
        $formatted .= $remaining[$i];
    }
    
    // Combine the parts
    return $formatted . ',' . $last_three;
}

// Initialize variables
$is_logged_in = isset($_SESSION['tenant_id']);
$favorites_result = null;

if ($is_logged_in) {
    $tenant_id = $_SESSION['tenant_id'];
    
    // Fetch favorite properties with correct table structure
    $favorites_query = "
        SELECT p.*, l.full_name as lessor_name, l.profile_picture as lessor_picture,
        f.favourite_id, f.added_at,
        DATEDIFF(CURRENT_DATE, f.added_at) as days_listed
        FROM favourites f
        JOIN property p ON f.lessor_property_id = p.property_id
        JOIN lessor l ON p.lessor_id = l.lessor_id
        WHERE f.tenant_id = ?
        ORDER BY f.added_at DESC
    ";
    
    try {
        $favorites_stmt = $conn->prepare($favorites_query);
        $favorites_stmt->bind_param("i", $tenant_id);
        $favorites_stmt->execute();
        $favorites_result = $favorites_stmt->get_result();
    } catch (Exception $e) {
        error_log("Error fetching favorites: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - STYDH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .header {
            background: linear-gradient(135deg, #4098e0 0%, #3178c6 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            text-align: center;
            font-size: 19px;
        }
        .property-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: transform 0.2s;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        .property-card:hover {
            transform: translateY(-5px);
        }
        .property-image {
            height: 200px;
            object-fit: cover;
            border-radius: 8px 8px 0 0;
            width: 100%;
        }
        .property-info {
            padding: 1rem;
        }
        .price {
            color: #4098e0;
            font-size: 1.25rem;
            font-weight: bold;
        }
        .heart-icon {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #e74c3c;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .btn-proceed {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            flex: 1;
            text-decoration: none;
            text-align: center;
            transition: background-color 0.3s;
        }
        .btn-proceed:hover {
            background: #45a049;
            color: white;
        }
        .btn-remove {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            flex: 1;
            transition: background-color 0.3s;
        }
        .btn-remove:hover {
            background: #c0392b;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        .empty-state i {
            font-size: 4rem;
            color: #4098e0;
            margin-bottom: 1rem;
        }
        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            background-color: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .back-button:hover {
            background-color: rgba(255,255,255,0.3);
            color: white;
        }
        .notification-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1060;
        }

        .notification-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 90%;
            text-align: center;
        }

        .notification-box h4 {
            margin-bottom: 15px;
            color: #333;
        }

        .notification-box .buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .notification-box .btn-confirm {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            cursor: pointer;
        }

        .notification-box .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            cursor: pointer;
        }

        .floating-alert {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
            min-width: 300px;
            max-width: 90%;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="header position-relative">
        <a href="home.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
        <div class="container">
            <h1>Welcome to Favourites Page</h1>
            <p><i>Your collection of dream homes</i></p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <?php if (!$is_logged_in): ?>
            <div class="empty-state">
                <i class="fas fa-user-lock"></i>
                <h2>Please Log In to View Your Favorites</h2>
                <p>Create an account or log in to save and view your favorite properties.</p>
                <div class="mt-4">
                    <a href="login.php" class="btn btn-primary">Login as Tenant</a>
                </div>
            </div>
        <?php else: ?>
            <?php if ($favorites_result && $favorites_result->num_rows > 0): ?>
                <div class="row">
                    <?php while ($property = $favorites_result->fetch_assoc()): 
                        $images = json_decode($property['images'], true);
                        $main_image = (!empty($images) && is_array($images)) ? $images[0] : 'images/default-property.jpg';
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="property-card" data-favorite-id="<?php echo $property['favourite_id']; ?>">
                                <div class="heart-icon">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <img src="<?php echo htmlspecialchars($main_image); ?>" 
                                     class="property-image" alt="<?php echo htmlspecialchars($property['property_name']); ?>">
                                <div class="property-info">
                                    <h5><?php echo htmlspecialchars($property['property_name']); ?></h5>
                                    <p class="price">₹<?php echo format_indian_currency($property['price']); ?></p>
                                    <p class="mb-2"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property['location']); ?></p>
                                    <p class="mb-2"><i class="fas fa-user"></i> Listed by: <?php echo htmlspecialchars($property['lessor_name']); ?></p>
                                    <p class="text-muted"><small>Added <?php echo $property['days_listed']; ?> days ago</small></p>
                                    <div class="property-actions">
                                        <button class="btn btn-danger btn-sm remove-favorite" onclick="removeFavorite(<?php echo $property['favourite_id']; ?>)">
                                            <i class="fas fa-heart"></i> Remove from Favourites
                                        </button>
                                        <a href="payments.php?property_id=<?php echo $property['property_id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-money-bill-wave"></i> Proceed to Payment
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="far fa-heart"></i>
                    <h2>No Favorites Yet</h2>
                    <p>Start exploring properties and add them to your favorites!</p>
                    <a href="home.php" class="btn btn-primary mt-3">Browse Properties</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showNotification(message, type = 'success') {
            const alert = document.createElement('div');
            alert.className = `floating-alert alert alert-${type} alert-dismissible fade show`;
            alert.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            document.body.appendChild(alert);
            
            setTimeout(() => {
                alert.remove();
            }, 3000);
        }

        function showConfirmDialog(message) {
            return new Promise((resolve) => {
                const overlay = document.createElement('div');
                overlay.className = 'notification-overlay';
                overlay.innerHTML = `
                    <div class="notification-box">
                        <h4>Confirm Action</h4>
                        <p>${message}</p>
                        <div class="buttons">
                            <button class="btn-confirm">Remove</button>
                            <button class="btn-cancel">Cancel</button>
                        </div>
                    </div>
                `;

                document.body.appendChild(overlay);

                const confirmBtn = overlay.querySelector('.btn-confirm');
                const cancelBtn = overlay.querySelector('.btn-cancel');

                confirmBtn.addEventListener('click', () => {
                    overlay.remove();
                    resolve(true);
                });

                cancelBtn.addEventListener('click', () => {
                    overlay.remove();
                    resolve(false);
                });
            });
        }

        // Add event listeners when the document loads
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.remove-favorite').forEach(button => {
                button.addEventListener('click', async function(e) {
                    e.preventDefault();
                    const favoriteId = this.closest('.property-card').dataset.favoriteId;
                    const confirmed = await showConfirmDialog('Are you sure you want to remove this property from your favorites?');
                    if (confirmed) {
                        removeFavorite(favoriteId);
                    }
                });
            });
        });

        function removeFavorite(favoriteId) {
            if (!favoriteId) {
                console.error('No favorite ID provided');
                return;
            }

            // Show confirmation dialog
            if (!confirm('Are you sure you want to remove this property from your favorites?')) {
                return; // If user clicks Cancel, do nothing
            }

            fetch('remove_from_favourites.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ favourite_id: favoriteId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const propertyCard = document.querySelector(`[data-favorite-id="${favoriteId}"]`);
                    if (propertyCard) {
                        const columnElement = propertyCard.closest('.col-md-4');
                        if (columnElement) {
                            columnElement.remove();
                            
                            const remainingProperties = document.querySelectorAll('.property-card');
                            if (remainingProperties.length === 0) {
                                const container = document.querySelector('.container');
                                container.innerHTML = `
                                    <div class="empty-state">
                                        <i class="far fa-heart"></i>
                                        <h2>No Favorites Yet</h2>
                                        <p>Start exploring properties and add them to your favorites!</p>
                                        <a href="home.php" class="btn btn-primary mt-3">Browse Properties</a>
                                    </div>
                                `;
                            }
                            // Show a success notification
                            showNotification('Property removed from favorites successfully', 'success');
                        }
                    }
                } else {
                    // Don't show the "Property not found" error if it's a successful removal
                    if (data.message !== 'Property not found in favorites') {
                        throw new Error(data.message || 'Failed to remove property');
                    }
                }
            })
            .catch(error => {
                // Only show error if it's not the "Property not found" message
                if (error.message !== 'Property not found in favorites') {
                    console.error('Error:', error);
                    showNotification(error.message, 'danger');
                }
            });
        }
    </script>
</body>
</html> 