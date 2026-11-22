<?php
$p = isset($path_to_root) ? $path_to_root : '.';
$asset = $p . '/..';

require_once __DIR__ . '/../base.php'; 
require_admin();

$current_user = current_user();
$current_role = $current_user['usertype'];
$is_super_admin = is_super_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?= get_admin_role_display($current_role) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= $asset ?>/css/admin.css">

</head>
<body>
    <header>
        <nav class="admin-nav">
            <div class="container">
                <div class="nav-left">
                    <a href="<?= ($current_role === 'super_admin' || $current_role === 'admin') ? $p.'/admin_dashboard.php' : $p.'/product/admin_p.php' ?>" class="logo-admin">
                        <img src="<?= $asset ?>/image/logo.png" alt="HomeZ" class="logo-image">
                        <span class="logo-text"><?= get_admin_role_display($current_role) ?></span>
                    </a>
                </div>
                <div class="nav-right">
                    <div class="menu-dropdown">
                        <a href="javascript:void(0)" class="nav-link">
                            <i class="fas fa-bars"></i> Menu
                        </a>
                        <div class="menu-dropdown-content">
                            <?php if ($is_super_admin): ?>
                                <a href="<?= $p ?>/admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                                <a href="<?= $p ?>/user/admin_users.php"><i class="fas fa-user-cog"></i> Manage Admins</a>
                                <a href="<?= $p ?>/product/admin_p.php"><i class="fas fa-box"></i> Products Maintenance</a>
                                <a href="<?= $p ?>/product/admin_categories.php"><i class="fas fa-tags"></i> Category</a>
                                <a href="<?= $p ?>/user/admin_members.php"><i class="fas fa-users"></i> Members</a>
                                <a href="<?= $p ?>/order/admin_orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
                                <a href="<?= $p ?>/user/admin_reviews.php"><i class="fas fa-star"></i> Reviews</a>
                                
                                <a href="<?= $p ?>/user/admin_chat.php" class="menu-item" id="nav-chat-link">
                                    <i class="fas fa-comments"></i> Customer Chat
                                    <span id="global-nav-badge" class="nav-badge">0</span>
                                </a>

                                <a href="<?= $p ?>/user/admin_vouchers.php"><i class="fas fa-list-alt"></i> Voucher</a>
                                <a href="<?= $p ?>/admin_reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                            <?php elseif ($current_role === 'product_admin'): ?>
                                <a href="<?= $p ?>/product/admin_product_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                                <a href="<?= $p ?>/product/admin_p.php"><i class="fas fa-box"></i> Products Maintenance</a>
                                <a href="<?= $p ?>/product/admin_product_create.php"><i class="fas fa-plus-circle"></i> Add New Product</a>
                                <a href="<?= $p ?>/product/admin_categories.php"><i class="fas fa-tags"></i> Category</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="user-info">
                        <i class="fas fa-user"></i>
                        <span><?= htmlspecialchars($current_user['username']) ?></span>
                        <a href="<?= $p ?>/logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </header>
    
    <div class="admin-main-wrapper">
        <div class="container">
