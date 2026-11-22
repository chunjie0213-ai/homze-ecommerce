<?php
$path_to_root = '.';
require_once '../base.php';

// ONLY super admin can access the main dashboard
if (!is_super_admin()) {
    if (is_product_admin()) {
        redirect('product/admin_product_dashboard.php');
    }
    redirect('login.php?secret=123456');
}

global $_db;

$total_products = $_db->query("SELECT COUNT(*) FROM product")->fetchColumn();
$total_members = $_db->query("SELECT COUNT(*) FROM members m JOIN user u ON m.user_id = u.id WHERE u.usertype = 'user'")->fetchColumn();
$total_orders = $_db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$low_stock = $_db->query("SELECT COUNT(*) FROM product WHERE stock<= 10 AND stock > 0")->fetchColumn();
$out_of_stock = $_db->query("SELECT COUNT(*) FROM product WHERE stock= 0")->fetchColumn();
$total_vouchers = $_db->query("SELECT COUNT(*) FROM vouchers")->fetchColumn();
$active_vouchers = $_db->query("SELECT COUNT(*) FROM vouchers WHERE (valid_until IS NULL OR valid_until > NOW())")->fetchColumn();

include 'admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Super Admin Dashboard</h1>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 20px; margin: 30px 0;">
        <div style="background: white; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #0191f0ff;">
            <h3>Total Products</h3>
            <div style="font-size: 2em; font-weight: bold; color: #0191f0ff;"><?= $total_products ?></div>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #9b59b6;">
            <h3>Total Members</h3>
            <div style="font-size: 2em; font-weight: bold; color: #9b59b6;"><?= $total_members ?></div>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #f39c12;">
            <h3>Low Stock Items</h3>
            <div style="font-size: 2em; font-weight: bold; color: #f39c12;"><?= $low_stock ?></div>
            <small style="color: #666;">(10 or less in stock)</small>
        </div>

        <div style="background: white; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #e74c3c;">
            <h3>Out of Stock Items</h3>
            <div style="font-size: 2em; font-weight: bold; color: #e74c3c;"><?= $out_of_stock ?></div>
            <small style="color: #666;">(0 in stock)</small>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #16a085;">
            <h3>Total Orders</h3>
            <div style="font-size: 2em; font-weight: bold; color: #16a085;"><?= $total_orders ?></div>
            <small style="color: #666;"><?= $pending_orders ?> pending</small>
        </div>

        <div style="background: white; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #3ccbe7ff;">
            <h3>Total Vouchers</h3>
            <div style="font-size: 2em; font-weight: bold; color: #3cd0e7ff;"><?= $total_vouchers ?></div>
            <small style="color: #666;"><?= $active_vouchers ?> active</small>
        </div>
    </div>
    
    <div style="margin-top: 40px;">
        <h2 style="margin-bottom: 20px; color: #333;">Super Admin Actions</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <a href="user/admin_users.php" class="action-card" style="text-decoration: none;">
                <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; border: 2px solid #33397d; transition: transform 0.3s;">
                    <div style="font-size: 40px; color: #33397d; margin-bottom: 15px;">
                        <i class="fas fa-user-cog"></i>
                    </div>
                    <h3 style="margin-bottom: 10px; color: #333;">Manage Admins</h3>
                    <p style="color: #666; margin: 0;">Add or remove admin accounts</p>
                </div>
            </a>
            
            <a href="product/admin_p.php" class="action-card" style="text-decoration: none;">
                <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; border: 2px solid #28a745; transition: transform 0.3s;">
                    <div style="font-size: 40px; color: #28a745; margin-bottom: 15px;">
                        <i class="fas fa-box"></i>
                    </div>
                    <h3 style="margin-bottom: 10px; color: #333;">Product Management</h3>
                    <p style="color: #666; margin: 0;">View and edit products</p>
                </div>
            </a>
            
            <a href="product/admin_product_create.php" class="action-card" style="text-decoration: none;">
                <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; border: 2px solid #17a2b8; transition: transform 0.3s;">
                    <div style="font-size: 40px; color: #17a2b8; margin-bottom: 15px;">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <h3 style="margin-bottom: 10px; color: #333;">Add New Product</h3>
                    <p style="color: #666; margin: 0;">Create new product entry</p>
                </div>
            </a>
        </div>
    </div>
</div>

<?php include 'admin_footer.php'; ?>