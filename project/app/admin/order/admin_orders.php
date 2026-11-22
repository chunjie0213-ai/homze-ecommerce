<?php
$path_to_root = '..';

require_once '../../base.php';
require_admin();

require_specific_admin(['super_admin', 'admin']);

global $_db;

// Get filter & Search
$status_filter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? ''); 

// Build query
$where = "1=1";
$params = [];

if ($status_filter !== 'all') {
    $where .= " AND o.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $timestamp = strtotime($search);
    if ($timestamp) {
        $formatted_date = date('Y-m-d', $timestamp);
        $where .= " AND (o.order_no LIKE ? OR DATE(o.created_at) = ?)";
        $params[] = "%$search%";
        $params[] = $formatted_date; 
    } else {
        $where .= " AND o.order_no LIKE ?";
        $params[] = "%$search%";
    }
}

// Fetch orders
$stmt = $_db->prepare("
    SELECT 
        o.*,
        u.username,
        u.email,
        COUNT(op.id) as item_count,
        GROUP_CONCAT(CONCAT(op.product_name, ' (x', op.quantity, ')') SEPARATOR ', ') as items,
        (
            SELECT i.filename 
            FROM order_products op2
            LEFT JOIN image i ON op2.product_id = i.product_id AND i.is_thumbnail = 1
            WHERE op2.order_id = o.id
            ORDER BY op2.id ASC
            LIMIT 1
        ) as first_product_image
    FROM orders o
    LEFT JOIN user u ON o.user_id = u.id
    LEFT JOIN order_products op ON o.id = op.order_id
    WHERE $where
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get status counts
$total_orders = $_db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_count = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
$confirmed_count = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'Order Confirmation'")->fetchColumn();
$shipped_count = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'Shipped'")->fetchColumn();
$delivered_count = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'Delivered'")->fetchColumn();
$received_count = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'Received'")->fetchColumn();
$cancelled_count = $_db->query("SELECT COUNT(*) FROM orders WHERE status = 'Cancel'")->fetchColumn();

include '../admin_header.php';
?>

<div class="orders-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="admin-title" style="margin: 0;">Manage Orders</h1>
        
        <form method="GET" style="display: flex; gap: 5px;">
            <?php if ($status_filter !== 'all'): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
            <?php endif; ?>
            <input type="text" name="search" placeholder="Search Order ID or Date..." 
                   value="<?= htmlspecialchars($search) ?>" 
                   style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; width: 250px;">
            <button type="submit" style="padding: 8px 15px; background: #33397d; color: white; border: none; border-radius: 4px; cursor: pointer;">
                <i class="fas fa-search"></i>
            </button>
            <?php if (!empty($search)): ?>
                <a href="admin_orders.php?status=<?= $status_filter ?>" style="padding: 8px 15px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; display: inline-flex; align-items: center;">
                    <i class="fas fa-times"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="filter-tabs">
        <a href="?status=all&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'all' ? 'active' : '' ?>">
            All Orders <span class="badge"><?= $total_orders ?></span>
        </a>
        <a href="?status=Pending&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'Pending' ? 'active' : '' ?>">
            Pending <span class="badge"><?= $pending_count ?></span>
        </a>
        <a href="?status=Order Confirmation&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'Order Confirmation' ? 'active' : '' ?>">
            Confirmed <span class="badge"><?= $confirmed_count ?></span>
        </a>
        <a href="?status=Shipped&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'Shipped' ? 'active' : '' ?>">
            Shipped <span class="badge"><?= $shipped_count ?></span>
        </a>
        <a href="?status=Delivered&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'Delivered' ? 'active' : '' ?>">
            Delivered <span class="badge"><?= $delivered_count ?></span>
        </a>
        <a href="?status=Received&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'Received' ? 'active' : '' ?>">
            Received <span class="badge"><?= $received_count ?></span>
        </a>
        <a href="?status=Cancel&search=<?= urlencode($search) ?>" class="filter-tab <?= $status_filter === 'Cancel' ? 'active' : '' ?>">
            Cancelled <span class="badge"><?= $cancelled_count ?></span>
        </a>
    </div>

    <div class="orders-table">
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <i class="fas fa-inbox"></i>
                <h3>No orders found</h3>
                <p>There are no orders matching your search or filter.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th style="width: 100px;">Image</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Order Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($order['order_no']) ?></strong></td>
                            <td>
                                <div><?= htmlspecialchars($order['username']) ?></div>
                                <small style="color: #666;"><?= htmlspecialchars($order['email']) ?></small>
                            </td>
                            <td>
                                <?php if (!empty($order['first_product_image'])): ?>
                                    <img src="../../images/products/<?= htmlspecialchars($order['first_product_image']) ?>" 
                                         alt="Product" 
                                         class="product-thumb"
                                         onerror="this.src='../../image/blank.png'">
                                <?php else: ?>
                                    <img src="../../image/blank.png" alt="No image" class="product-thumb">
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="order-items" title="<?= htmlspecialchars($order['items']) ?>">
                                    <?= htmlspecialchars($order['items']) ?>
                                </div>
                                <small style="color: #999;"><?= $order['item_count'] ?> item(s)</small>
                            </td>
                            <td><strong>RM <?= number_format($order['total_amount'], 2) ?></strong></td>
                            
                            <td>
                                <?php 
                                $status_colors = getStatusColor($order['status']);
                                ?>
                                <span class="status-badge" style="background: <?= $status_colors['bg'] ?>; color: <?= $status_colors['text'] ?>;">
                                    <?= htmlspecialchars($order['status']) ?>
                                </span>
                            </td>
                            
                            <td>
                                <?= date('M j, Y', strtotime($order['created_at'])) ?><br>
                                <small style="color: #999;"><?= date('g:i A', strtotime($order['created_at'])) ?></small>
                            </td>
                            <td>
                                <a href="admin_order_details.php?id=<?= $order['id'] ?>" class="action-btn btn-view">
                                    <i class="fas fa-edit"></i> Manage
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include '../admin_footer.php'; ?>