<?php

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Ensure database connection is available
require_once __DIR__ . '/base.php'; 

// Initialize variables
$userAvatar = null;

// Refresh User Data (Points & Avatar) on Every Page Load
if (isset($_SESSION['user']) && isset($_SESSION['user']['id'])) {
    $userId = $_SESSION['user']['id'];

    // 1. Fetch latest Avatar
    $stmt = $_db->prepare("SELECT avatar_path FROM user WHERE id = ?");
    $stmt->execute([$userId]);
    $userData = $stmt->fetch();
    
    if ($userData && !empty($userData['avatar_path'])) {
        // Check if file exists - avatars are stored in /user/uploads/
        // From /app directory, we need to check /user subfolder
        $avatarFilePath = __DIR__ . '/user/' . ltrim($userData['avatar_path'], '/');
        if (file_exists($avatarFilePath)) {
            // Web path should point to /user/uploads/...
            $userAvatar = '/user/' . ltrim($userData['avatar_path'], '/');
        }
    }

    // 2. Fetch latest Points & Update Tier in Session
    $stmt = $_db->prepare("SELECT points FROM members WHERE user_id = ?");
    $stmt->execute([$userId]);
    $memberData = $stmt->fetch();

    if ($memberData) {
        // Update Session with real-time database value
        $_SESSION['member_points'] = $memberData['points'];
        
        // Re-calculate Tier immediately
        if ($memberData['points'] >= 10000) {
            $_SESSION['member_tier'] = 'Platinum';
        } elseif ($memberData['points'] >= 5000) {
            $_SESSION['member_tier'] = 'Gold';
        } elseif ($memberData['points'] >= 2000) {
            $_SESSION['member_tier'] = 'Silver';
        } else {
            $_SESSION['member_tier'] = 'Bronze';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HomeZ Electrical Appliances Online</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="/image/logo.png">
    <link rel="stylesheet" href="/css/app.css?v=<?php echo time(); ?>">
</head>

<body>
    <header>
        
        <div class="header-top-bar">
            <div class="container">
                <div class="top-bar-socials">
                    <a href="https://www.instagram.com" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.facebook.com" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                </div>
                <div class="top-bar-help">
                    Need help? <a href="mailto:admin@homezonline.my">admin@homezonline.my</a>
                </div>
            </div>
        </div>

        <div class="header-main">
            <div class="container">
                <div class="header-logo" style="display: flex; align-items: center;">
                    <a href="/index.php"><img src="/image/logo.png" alt="HomeZ"></a>
                    <a href="/product/product_list.php" class="products-icon-link" title="Browse Products">
                        <i class="fas fa-shopping-bag"></i>
                        <span class="icon-letter">H</span>
                    </a>
                </div>

                <div class="header-search">
                    <input 
                        type="text" 
                        id="search-input" 
                        placeholder="Search for products..." 
                        autocomplete="off"
                    >
                    <div id="search-results"></div>
                </div>

                <div class="header-icons">
                    <div class="dropdown icon-badge">
                        <a href="#" id="user-menu-toggle" class="dropdown-toggle" aria-label="My Account" style="position: relative;">
                            <?php if ($userAvatar): ?>
                                <img src="<?php echo htmlspecialchars($userAvatar); ?>" alt="User Avatar" class="header-avatar">
                            <?php else: ?>
                                <i class="fas fa-user"></i>
                            <?php endif; ?>

                            <?php if (function_exists('is_member') && is_member()): ?>
                                <span class="header-crown" title="<?= $_SESSION['member_tier'] ?? 'Member' ?>">👑</span>
                            <?php endif; ?>
                        </a>
                        
                        <div class="dropdown-content" id="user-menu-content" style="min-width: 200px;">
                            <?php if (current_user()): ?>
                                <div class="dropdown-member-info">
                                    <span class="username"><?= htmlspecialchars(current_user()['username']) ?></span>
                                    
                                    <?php if (is_member()): ?>
                                        <?php 
                                        $tier = $_SESSION['member_tier'] ?? 'Bronze';
                                        $points = $_SESSION['member_points'] ?? 0;
                                        ?>

                                        <span class="tier-badge tier-<?= strtolower($tier) ?>">
                                            <?= $tier ?> Member
                                        </span>

                                        <div style="font-size: 12px; color: #666; margin-top: 5px;">
                                            Points: <strong><?= $points ?></strong>
                                        </div>

                                    <?php else: ?>
                                        <a href="/user/member_register.php" style="font-size: 12px; color: #007bff; text-decoration: underline;">
                                            Join Member Club
                                        </a>
                                        
                                    <?php endif; ?>
                                </div>

                                <a href="/user/profile.php"><i class="fas fa-id-card"></i> My Profile</a>
                                <a href="/order/history.php"><i class="fas fa-history"></i> Order History</a>
                                <a href="/user/my_vouchers.php"><i class="fas fa-ticket-alt"></i> My Vouchers</a>
                                <a href="/logout.php" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            <?php else: ?>
                                <a href="/login.php">LOGIN</a>
                                <a href="/user/register.php">REGISTER</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <a href="/user/wishlist.php" class="icon-badge" aria-label="Wish List">
                        <i class="fas fa-heart"></i>
                        <span class="badge">
                        <?php
                        if (isset($_SESSION['user']) && isset($_SESSION['user']['id'])) {
                            try {
                                $countStmt = $_db->prepare("
                                    SELECT COUNT(*) 
                                    FROM wishlist w 
                                    JOIN wishlist_product wp ON w.id = wp.wishlist_id 
                                    WHERE w.user_id = ?
                                ");
                                $countStmt->execute([$_SESSION['user']['id']]);
                                echo $countStmt->fetchColumn();
                            } catch (Exception $e) {
                                echo '0'; 
                            }
                        } else {
                            echo '0';
                        }
                        ?>
                        </span>
                    </a>

                    <a href="/cart/cart.php" class="icon-badge" aria-label="Shopping Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="badge">
                            <?php
                                echo function_exists('get_cart_count') ? get_cart_count() : (isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0);
                            ?>
                        </span>
                    </a>
                    
                    <a href="/user/my_reviews.php" class="icon-badge" aria-label="My Reviews" style="position: relative;">
                        <i class="fas fa-star"></i>
                        <?php
                        if (isset($_SESSION['user']) && isset($_SESSION['user']['id'])) {
                            try {
                                $uid = $_SESSION['user']['id'];
                                $review_count_stmt = $_db->prepare("
                                    SELECT COUNT(*) FROM (
                                        SELECT DISTINCT op.product_id
                                        FROM order_products op
                                        JOIN orders o ON op.order_id = o.id
                                        WHERE o.user_id = ? AND o.status = 'Received'
                                        AND NOT EXISTS (
                                            SELECT 1 FROM review r 
                                            WHERE r.user_id = ? AND r.product_id = op.product_id
                                        )
                                    ) as pending_products
                                ");
                                $review_count_stmt->execute([$uid, $uid]);
                                $pending_reviews = $review_count_stmt->fetchColumn();
                                if ($pending_reviews > 0) {
                                    echo '<span class="badge">' . $pending_reviews . '</span>';
                                }
                            } catch (Exception $e) {
                                // Silent fail
                            }
                        }
                        ?>
                    </a>
                </div>
            </div>
        </div>

    </header>