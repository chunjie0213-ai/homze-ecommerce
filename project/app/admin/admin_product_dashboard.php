<?php

require_once '../base.php';
require_admin();

global $_db;

$total_products = $_db->query("SELECT COUNT(*) FROM product")->fetchColumn();
$low_stock = $_db->query("SELECT COUNT(*) FROM product WHERE stock > 0 AND stock <= 10")->fetchColumn();
$out_of_stock = $_db->query("SELECT COUNT(*) FROM product WHERE stock = 0")->fetchColumn();

include 'admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Product Manager Dashboard</h1>

    <div class="product-stats-grid">
        <div class="product-stat-card blue">
            <div class="stat-icon blue">
                <i class="fas fa-box"></i>
            </div>
            <h2 style="margin-bottom: 10px; color: #2c3e50;">Total Products</h2>
            <div class="stat-value"><?= $total_products ?></div>
            <a href="admin_p.php" class="btn-stat-link" style="background: #3498db;">
                <i class="fas fa-list"></i> View All Products
            </a>
        </div>
        
        <div class="product-stat-card orange">
            <div class="stat-icon orange">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h2 style="margin-bottom: 10px; color: #2c3e50;">Low Stock</h2>
            <div> 
                <div class="stat-value"><?= $low_stock ?></div>
                <small style="color: #666;">(10 or less in stock)</small>
            </div>
            <a href="admin_p.php?stock_filter=low" class="btn-stat-link" style="background: #f39c12;">
                <i class="fas fa-search"></i> View Low Stock
            </a>
        </div>

        <div class="product-stat-card red">
            <div class="stat-icon red">
                <i class="fas fa-times-circle"></i>
            </div>
            <h2 style="margin-bottom: 10px; color: #2c3e50;">Out of Stock</h2>
            <div>
                <div class="stat-value"><?= $out_of_stock ?></div>
                <small style="color: #666;">(0 in stock)</small>
            </div>
            <a href="admin_p.php?stock_filter=zero" class="btn-stat-link" style="background: #e74c3c;">
                <i class="fas fa-eye"></i> View Out of Stock
            </a>
        </div>
    </div>

<?php include 'admin_footer.php'; ?>
