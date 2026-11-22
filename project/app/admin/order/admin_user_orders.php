<?php
$path_to_root = '..';
require '../../base.php';
require_admin();

require_specific_admin(['super_admin', 'admin']);

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (!$user_id) {
    redirect('../user/admin_members.php');
}

// Get user details
$stmt = $_db->prepare("
    SELECT u.username, u.email, u.phone, m.id as member_id, m.points
    FROM user u
    LEFT JOIN members m ON u.id = m.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    temp('danger', 'User not found');
    redirect('../user/admin_members.php');
}

// Get filter parameters
$order_status_filter = isset($_GET['order_status']) ? $_GET['order_status'] : 'all';

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build WHERE clause
$where_conditions = ["o.user_id = ?"];
$params = [$user_id];

if ($order_status_filter !== 'all') {
    $where_conditions[] = "o.status = ?";
    $params[] = $order_status_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count
$count_stmt = $_db->prepare("SELECT COUNT(*) FROM orders o WHERE $where_clause");
$count_stmt->execute($params);
$total_orders = $count_stmt->fetchColumn();
$total_pages = ceil($total_orders / $per_page);

// Fetch orders
$params_with_limit = array_merge($params, [$per_page, $offset]);
$stmt = $_db->prepare("
    SELECT 
        o.id,
        o.order_no,
        o.total_amount,
        o.status,
        o.created_at,
        GROUP_CONCAT(CONCAT(op.product_name, ' (x', op.quantity, ')') SEPARATOR ', ') as items,
        COUNT(DISTINCT op.id) as item_count
    FROM orders o
    LEFT JOIN order_products op ON o.id = op.order_id
    WHERE $where_clause
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute($params_with_limit);
$orders = $stmt->fetchAll();

$all_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?"); $all_count->execute([$user_id]); $total_all = $all_count->fetchColumn();
$pending_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'Pending'"); $pending_count->execute([$user_id]); $total_pending = $pending_count->fetchColumn();
$confirmed_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'Order Confirmation'"); $confirmed_count->execute([$user_id]); $total_confirmed = $confirmed_count->fetchColumn();
$shipped_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'Shipped'"); $shipped_count->execute([$user_id]); $total_shipped = $shipped_count->fetchColumn();
$delivered_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'Delivered'"); $delivered_count->execute([$user_id]); $total_delivered = $delivered_count->fetchColumn();
$received_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'Received'"); $received_count->execute([$user_id]); $total_received = $received_count->fetchColumn();
$cancelled_count = $_db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'Cancel'"); $cancelled_count->execute([$user_id]); $total_cancelled = $cancelled_count->fetchColumn();

include '../admin_header.php';
?>

<div class="form-container">
    <div style="margin-bottom: 20px;">
        <a href="../user/admin_members.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Members
        </a>
    </div>

    <h1 class="admin-title">
        <i class="fas fa-shopping-cart"></i> Order History - <?= encode($user['username']) ?>
    </h1>

    <div class="user-info-card">
        <div class="user-info-grid">
            <div>
                <div class="info-label-sm">Member ID</div>
                <div class="info-value-lg" style="color: #33397d;">
                    MEM<?= sprintf('%05d', $user['member_id']) ?>
                </div>
            </div>
            <div>
                <div class="info-label-sm">Email</div>
                <div class="info-value-lg"><?= encode($user['email']) ?></div>
            </div>
            <div>
                <div class="info-label-sm">Phone</div>
                <div class="info-value-lg"><?= encode($user['phone'] ?? 'N/A') ?></div>
            </div>
            <div>
                <div class="info-label-sm">Reward Points</div>
                <div class="info-value-lg" style="color: #d35400;">
                    <?= number_format($user['points']) ?> pts
                </div>
            </div>
        </div>
    </div>

    <div class="user-info-card" style="margin-bottom: 20px;">
        <div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
            <a href="?user_id=<?= $user_id ?>&order_status=all" class="btn-submit <?= $order_status_filter === 'all' ? '' : 'btn-secondary' ?>">
                All Orders (<?= $total_all ?>)
            </a>
            <a href="?user_id=<?= $user_id ?>&order_status=Pending" class="btn-submit <?= $order_status_filter === 'Pending' ? '' : 'btn-secondary' ?>">
                Pending (<?= $total_pending ?>)
            </a>
            <a href="?user_id=<?= $user_id ?>&order_status=Order+Confirmation" class="btn-submit <?= $order_status_filter === 'Order Confirmation' ? '' : 'btn-secondary' ?>">
                Confirmed (<?= $total_confirmed ?>)
            </a>
            <a href="?user_id=<?= $user_id ?>&order_status=Shipped" class="btn-submit <?= $order_status_filter === 'Shipped' ? '' : 'btn-secondary' ?>">
                Shipped (<?= $total_shipped ?>)
            </a>
            <a href="?user_id=<?= $user_id ?>&order_status=Delivered" class="btn-submit <?= $order_status_filter === 'Delivered' ? '' : 'btn-secondary' ?>">
                Delivered (<?= $total_delivered ?>)
            </a>
            <a href="?user_id=<?= $user_id ?>&order_status=Received" class="btn-submit <?= $order_status_filter === 'Received' ? '' : 'btn-secondary' ?>">
                Received (<?= $total_received ?>)
            </a>
            <a href="?user_id=<?= $user_id ?>&order_status=Cancel" class="btn-submit <?= $order_status_filter === 'Cancel' ? '' : 'btn-secondary' ?>">
                Cancelled (<?= $total_cancelled ?>)
            </a>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div style="background: white; padding: 60px 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <i class="fas fa-shopping-bag" style="font-size: 60px; color: #ddd; margin-bottom: 15px;"></i>
            <h2 style="color: #666; margin-bottom: 10px;">No Orders Found</h2>
            <p style="color: #999;">This user hasn't placed any orders matching the selected filters.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 180px;">Order Number</th>
                        <th style="width: 150px;">Date</th>
                        <th>Items</th>
                        <th style="width: 120px;">Total Amount</th>
                        <th style="width: 130px;">Status</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td style="font-weight: 600; color: #33397d;">
                            <i class="fas fa-receipt"></i> <?= encode($order['order_no']) ?>
                        </td>
                        <td>
                            <div style="font-size: 14px;"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                            <div style="font-size: 12px; color: #999;"><?= date('H:i', strtotime($order['created_at'])) ?></div>
                        </td>
                        <td>
                            <div style="font-size: 13px; color: #666;">
                                <?= $order['item_count'] ?> item(s)
                            </div>
                            <div style="font-size: 12px; color: #999; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?= encode($order['items']) ?>
                            </div>
                        </td>
                        <td style="font-weight: 600; color: #28a745; font-size: 15px;">
                            RM <?= number_format($order['total_amount'], 2) ?>
                        </td>
                        <td>
                            <?php $status_colors = getStatusColor($order['status']); ?>
                            <span class="order-status-pill" style="background: <?= $status_colors['bg'] ?>; color: <?= $status_colors['text'] ?>;">
                                <?= encode($order['status']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="admin_order_details.php?order_id=<?= $order['id'] ?>&user_id=<?= $user_id ?>" 
                               class="btn-submit" 
                               style="padding: 6px 12px; font-size: 0.85em; background-color: #17a2b8;"
                               title="View Details">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 30px;">
                <?php
                $base_url = "admin_user_orders.php?user_id=$user_id";
                if ($order_status_filter !== 'all') $base_url .= "&order_status=$order_status_filter";
                ?>

                <?php if ($page > 1): ?>
                    <a href="<?= $base_url ?>&page=<?= $page - 1 ?>" class="btn-submit btn-secondary">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>

                <span style="padding: 8px 15px; background: #f8f9fa; border-radius: 4px; font-weight: 600;">
                    Page <?= $page ?> of <?= $total_pages ?>
                </span>

                <?php if ($page < $total_pages): ?>
                    <a href="<?= $base_url ?>&page=<?= $page + 1 ?>" class="btn-submit btn-secondary">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-left: 4px solid #2196F3; border-radius: 4px;">
        <strong><i class="fas fa-info-circle"></i> Note:</strong> This is a read-only view of the user's order history.
    </div>
</div>

<?php include '../admin_footer.php'; ?>