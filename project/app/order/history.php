<?php
require '../base.php';
require_once '../lib/order_status_helper.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];

// ----------------------
// 1. HANDLE CANCEL ORDER
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];
    
    // Verify order belongs to user
    $stmt = $_db->prepare("SELECT o.*, u.email, u.username FROM orders o JOIN user u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if ($order && canCancelOrder($order['status'])) {
        $_db->beginTransaction();
        
        try {
            // 1. Restore stock
            $items_stmt = $_db->prepare("
                SELECT op.product_id, op.quantity, op.price, p.name 
                FROM order_products op 
                JOIN product p ON op.product_id = p.id 
                WHERE op.order_id = ?
            ");
            $items_stmt->execute([$order_id]);
            $order_items = $items_stmt->fetchAll();
            
            foreach ($order_items as $item) {
                // Restore stock
                $restore_stmt = $_db->prepare("UPDATE product SET stock = stock + ? WHERE id = ?");
                $restore_stmt->execute([$item['quantity'], $item['product_id']]);
            }

            // 2. Handle Point Reversal
            // Fetch existing point transactions for this order
            $point_stmt = $_db->prepare("SELECT points, type FROM point_history WHERE order_id = ?");
            $point_stmt->execute([$order_id]);
            $point_transactions = $point_stmt->fetchAll();

            $member_stmt = $_db->prepare("SELECT points FROM members WHERE user_id = ?");
            $member_stmt->execute([$user_id]);
            $current_points = $member_stmt->fetchColumn();

            $points_to_refund = 0; 
            $points_to_deduct = 0; 

            foreach ($point_transactions as $pt) {
                if ($pt['type'] == 'used') $points_to_refund += $pt['points'];
                elseif ($pt['type'] == 'earned') $points_to_deduct += $pt['points'];
            }

            if ($points_to_refund > 0) {
                $log_stmt = $_db->prepare("INSERT INTO point_history (user_id, order_id, points, type, created_at) VALUES (?, ?, ?, 'refund', NOW())");
                $log_stmt->execute([$user_id, $order_id, $points_to_refund]);
            }

            if ($points_to_deduct > 0) {
                $log_stmt = $_db->prepare("INSERT INTO point_history (user_id, order_id, points, type, created_at) VALUES (?, ?, ?, 'deduction', NOW())");
                $log_stmt->execute([$user_id, $order_id, $points_to_deduct]);
            }

            // Update user's point balance
            $new_balance = max(0, $current_points + $points_to_refund - $points_to_deduct);
            $update_member = $_db->prepare("UPDATE members SET points = ? WHERE user_id = ?");
            $update_member->execute([$new_balance, $user_id]);

            if (function_exists('update_member_tier')) {
                update_member_tier($user_id, $new_balance);
            }
            
            // 3. Update order status and payment status
            // Note: We verified 'payment_status' column exists now
            $stmt = $_db->prepare("UPDATE orders SET status = 'Cancel', payment_status = 'Refund' WHERE id = ?");
            $stmt->execute([$order_id]);
            
            // 4. Send cancellation email
            try {
                sendOrderCancelledEmail($order);
            } catch (Exception $e) {
                // Ignore email errors to not block cancellation
                error_log("Email sending failed: " . $e->getMessage());
            }

            $_db->commit();
            temp('success', 'Order cancelled successfully. Stock restored and refund initiated.');
            redirect('history.php');

        } catch (Exception $e) {
            $_db->rollBack();
            error_log("Order cancellation error: " . $e->getMessage());
            temp('danger', 'Failed to cancel order: ' . $e->getMessage()); // Show error to user for now
            redirect('history.php');
        }
    } else {
        temp('danger', 'Invalid order or status. Cannot cancel.');
        redirect('history.php');
    }
}

// ---------------------------
// 1B. HANDLE CONFIRM RECEIVED
// ---------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_received'])) {
    $order_id = (int)$_POST['order_id'];
    
    // Verify order belongs to user and status is Delivered
    $stmt = $_db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status = 'Delivered'");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if ($order) {
        // Update order status to Received
        $update_stmt = $_db->prepare("UPDATE orders SET status = 'Received' WHERE id = ?");
        $update_stmt->execute([$order_id]);
        
        temp('success', 'Order marked as Received. Thank you!');
        redirect('history.php');
    } else {
        temp('danger', 'Invalid order. Cannot mark as received.');
        redirect('history.php');
    }
}

// -------------------------
// 2. PAGINATION & FILTERING
// -------------------------
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

// Filters
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
$category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$status_filter = isset($_GET['order_status']) ? $_GET['order_status'] : 'all';
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : '';
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : '';

// Fetch Categories for Dropdown
$categories_stmt = $_db->query("SELECT * FROM category ORDER BY name ASC");
$all_categories = $categories_stmt->fetchAll();

// Build query string for pagination
$params_array = [
    'order_status' => $status_filter,
    'sort' => $sort_by,
    'category' => $category_filter,
    'min_price' => $min_price,
    'max_price' => $max_price
];
$filter_qs = http_build_query(array_filter($params_array, function($v) { return $v !== ''; }));

// Build Query
// FIXED: Changed p.image to p.image_path
$query = "
    SELECT o.*, 
           (SELECT p.image_path FROM order_products op JOIN product p ON op.product_id = p.id WHERE op.order_id = o.id LIMIT 1) as product_image,
           (SELECT p.name FROM order_products op JOIN product p ON op.product_id = p.id WHERE op.order_id = o.id LIMIT 1) as product_name,
           (SELECT COUNT(*) FROM order_products op WHERE op.order_id = o.id) as item_count
    FROM orders o 
    WHERE o.user_id = ?
";
$params = [$user_id];

if ($status_filter != 'all') {
    $query .= " AND o.status = ?";
    $params[] = $status_filter;
}

if ($category_filter != 'all') {
    $query .= " AND EXISTS (SELECT 1 FROM order_products op JOIN product p ON op.product_id = p.id JOIN type t ON p.type_id = t.id WHERE op.order_id = o.id AND t.category_id = ?)";
    $params[] = $category_filter;
}

if ($min_price !== '') {
    $query .= " AND o.total_amount >= ?";
    $params[] = $min_price;
}

if ($max_price !== '') {
    $query .= " AND o.total_amount <= ?";
    $params[] = $max_price;
}

// Sorting
switch ($sort_by) {
    case 'date_asc': $query .= " ORDER BY o.created_at ASC"; break;
    case 'price_high': $query .= " ORDER BY o.total_amount DESC"; break;
    case 'price_low': $query .= " ORDER BY o.total_amount ASC"; break;
    case 'date_desc': default: $query .= " ORDER BY o.created_at DESC"; break;
}

// Pagination Count
$count_sql = "SELECT COUNT(*) FROM orders o WHERE o.user_id = ?";
$count_params = [$user_id];

if ($status_filter != 'all') {
    $count_sql .= " AND o.status = ?";
    $count_params[] = $status_filter;
}
if ($category_filter != 'all') {
    $count_sql .= " AND EXISTS (SELECT 1 FROM order_products op JOIN product p ON op.product_id = p.id JOIN type t ON p.type_id = t.id WHERE op.order_id = o.id AND t.category_id = ?)";
    $count_params[] = $category_filter;
}

if ($min_price !== '') {
    $count_sql .= " AND o.total_amount >= ?";
    $count_params[] = $min_price;
}

if ($max_price !== '') {
    $count_sql .= " AND o.total_amount <= ?";
    $count_params[] = $max_price;
}

$total_stmt = $_db->prepare($count_sql);
$total_stmt->execute($count_params);
$total_filtered_orders = $total_stmt->fetchColumn();
$total_pages = ceil($total_filtered_orders / $limit);

// Execute Main Query
$query .= " LIMIT $limit OFFSET $offset";
$stmt = $_db->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get counts for tabs
$status_counts = [];
$statuses = ['Pending', 'Order Confirmation', 'Shipped', 'Delivered', 'Received', 'Cancel'];
foreach ($statuses as $s) {
    $c_stmt = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = ?");
    $c_stmt->execute([$user_id, $s]);
    $status_counts[$s] = $c_stmt->fetchColumn();
}
// Get all count
$all_stmt = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$all_stmt->execute([$user_id]);
$all_count = $all_stmt->fetchColumn();

include '../header.php';
?>

<link rel="stylesheet" href="../css/order.css">

<main>
<div class="order-history-container">
    <div class="order-history-header">
        <h1><i class="fas fa-history"></i> Order History</h1>
    </div>

    <!-- FILTER SECTION -->
    <div class="filter-section" style="background:#f8f9fa; padding:20px; border-radius:8px; margin-bottom:20px; border:1px solid #e0e0e0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <form id="filterForm" method="GET" action="history.php" style="display:flex; flex-wrap:wrap; gap:15px; align-items:flex-end;">
            
            <input type="hidden" name="order_status" value="<?= htmlspecialchars($status_filter) ?>">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort_by) ?>">
            
            <div>
                <label style="font-weight:600; font-size:14px; display:block; margin-bottom:5px; color:#555;">Category</label>
                <select name="category" style="padding:8px 12px; border:1px solid #ced4da; border-radius:4px; min-width:180px; background-color:white;">
                    <option value="all">All Categories</option>
                    <?php foreach ($all_categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex; gap:10px; align-items:flex-end;">
                <div>
                    <label style="font-weight:600; font-size:14px; display:block; margin-bottom:5px; color:#555;">Min Price</label>
                    <input type="text" name="min_price" id="min_price_input" value="<?= $min_price ?>" placeholder="0.00" 
                           style="padding:8px 12px; border:1px solid #ced4da; border-radius:4px; width:100px;">
                </div>
                <div style="padding-bottom:10px; color:#777;">-</div>
                <div>
                    <label style="font-weight:600; font-size:14px; display:block; margin-bottom:5px; color:#555;">Max Price</label>
                    <input type="text" name="max_price" id="max_price_input" value="<?= $max_price ?>" placeholder="0.00" 
                           style="padding:8px 12px; border:1px solid #ced4da; border-radius:4px; width:100px;">
                </div>
            </div>

            <div>
                <button type="submit" style="padding:9px 25px; background:#33397d; color:white; border:none; border-radius:4px; cursor:pointer; font-weight:600; transition: background 0.2s;">
                    Apply Filter
                </button>
                <a href="history.php?order_status=<?= urlencode($status_filter) ?>&sort=<?= urlencode($sort_by) ?>" style="margin-left:15px; color:#6c757d; text-decoration:none; font-size:14px;">Reset</a>
            </div>
        </form>
    </div>

    <!-- TABS -->
    <div class="filter-tabs">
        <a href="history.php?sort=<?= $sort_by ?>&category=<?= urlencode($category_filter) ?>&min_price=<?= $min_price ?>&max_price=<?= $max_price ?>" class="filter-tab <?= $status_filter == 'all' ? 'active' : '' ?>">
            All Orders <span class="count"><?= $all_count ?></span>
        </a>
        <?php foreach ($status_counts as $s => $c): ?>
            <a href="history.php?order_status=<?= urlencode($s) ?>&sort=<?= $sort_by ?>&category=<?= urlencode($category_filter) ?>&min_price=<?= $min_price ?>&max_price=<?= $max_price ?>" class="filter-tab <?= $status_filter == $s ? 'active' : '' ?>">
                <?= $s ?> <span class="count"><?= $c ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- LIST -->
    <?php if (empty($orders)): ?>
        <div style="text-align:center; param:50px;">
            <h2>No orders found</h2>
            <a href="../index.php" class="btn btn-primary">Shop Now</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                                <a href="details.php?id=<?= $order['id'] ?>" style="text-decoration:none; color:inherit;">
                    <div class="order-header">
                        <div>
                            <strong><?= $order['order_no'] ?></strong><br>
                            <small><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></small>
                        </div>
                        <div>
                            <?php $statusColors = getStatusColor($order['status']); ?>
                            <span class="order-status" style="background:<?= $statusColors['bg'] ?>; color:<?= $statusColors['text'] ?>;">
                                <?= $order['status'] ?>
                            </span>
                        </div>
                    </div>
                    <div class="order-body">
                        <div class="order-items">
                            <?php 
                                $img_name = basename($order['product_image']); 
                                $img_src = '/images/products/' . $img_name;
                            ?>
                            <img src="<?= $img_src ?>" onerror="this.src='/image/blank.png'" class="order-product-image">
                            <div>
                                <strong>Items:</strong><br>
                                <?= $order['product_name'] ?> 
                                <?php if ($order['item_count'] > 1) echo " and " . ($order['item_count'] - 1) . " others..."; ?>
                            </div>
                        </div>
                        <div class="order-footer">
                            <div class="order-total">Total: RM <?= number_format($order['total_amount'], 2) ?></div>
                            <div class="no-print">
                                <button type="button" onclick="window.open('details.php?id=<?= $order['id'] ?>&print=true', '_blank')" class="order-action-btn" style="background:#6c757d;">
                                    Print
                                </button>
                                
                                <?php if (canCancelOrder($order['status'])): ?>
                                    <form method="POST" action="history.php" onsubmit="return confirm('Confirm cancel order?');" style="display:inline;">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <button type="submit" name="cancel_order" value="1" class="order-action-btn btn-cancel">
                                            Cancel
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($order['status'] == 'Delivered'): ?>
                                    <form method="POST" action="history.php" onsubmit="return confirm('Confirm that you have received this order?');" style="display:inline;">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <button type="submit" name="confirm_received" value="1" class="order-action-btn" style="background:#28a745;">
                                            Received
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- PAGINATION -->
    <?php if ($total_pages > 1): ?>
        <div class="pagination-container" style="display:flex; justify-content:center; gap:5px; margin-top:30px;">
            <?php
            // Range of pages to show
            $range = 2;
            $start = max(1, $page - $range);
            $end = min($total_pages, $page + $range);

            if ($end - $start + 1 < 5) {
                if ($start == 1) {
                    $end = min($total_pages, $start + 4);
                } elseif ($end == $total_pages) {
                    $start = max(1, $end - 4);
                }
            }
            ?>

            <!-- Prev -->
            <a href="<?= ($page > 1) ? "?page=" . ($page - 1) . "&" . $filter_qs : '#' ?>" 
               class="page-btn <?= ($page <= 1) ? 'disabled' : '' ?>">
               <i class="fas fa-chevron-left"></i>
            </a>

            <!-- First Page + Ellipsis if needed -->
            <?php if ($start > 1): ?>
                <a href="?page=1&<?= $filter_qs ?>" class="page-btn">1</a>
                <?php if ($start > 2): ?>
                    <span class="page-dots">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Numbered Pages -->
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <a href="?page=<?= $i ?>&<?= $filter_qs ?>" 
                   class="page-btn <?= ($i == $page) ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <!-- Last Page + Ellipsis if needed -->
            <?php if ($end < $total_pages): ?>
                <?php if ($end < $total_pages - 1): ?>
                    <span class="page-dots">...</span>
                <?php endif; ?>
                <a href="?page=<?= $total_pages ?>&<?= $filter_qs ?>" class="page-btn"><?= $total_pages ?></a>
            <?php endif; ?>

            <!-- Next -->
            <a href="<?= ($page < $total_pages) ? "?page=" . ($page + 1) . "&" . $filter_qs : '#' ?>" 
               class="page-btn <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
               <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    <?php endif; ?>
</div>
</main>

<script src="../js/order.js"></script>

<?php include '../footer.php'; ?>