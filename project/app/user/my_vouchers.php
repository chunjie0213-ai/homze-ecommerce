<?php
require '../base.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];

// Get filter from URL
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Fetch all vouchers for this user
$stmt = $_db->prepare("
    SELECT 
        v.*,
        uv.id as user_voucher_id,
        uv.redeemed_at,
        uv.status,
        CASE 
            WHEN uv.status = 'used' THEN 'used'
            WHEN v.valid_until IS NOT NULL AND v.valid_until < NOW() THEN 'expired'
            WHEN v.valid_from IS NOT NULL AND v.valid_from > NOW() THEN 'pending'
            ELSE 'active'
        END as actual_status
    FROM user_vouchers uv
    JOIN vouchers v ON uv.voucher_id = v.id
    WHERE uv.user_id = ? AND uv.status != 'suspended'
    ORDER BY 
        CASE 
            WHEN uv.status = 'used' THEN 2
            WHEN v.valid_until IS NOT NULL AND v.valid_until < NOW() THEN 3
            ELSE 1
        END,
        v.valid_until ASC
");
$stmt->execute([$user_id]);
$all_vouchers = $stmt->fetchAll();

// Update expired vouchers in database
foreach ($all_vouchers as &$voucher) {
    if ($voucher['actual_status'] === 'expired' && $voucher['status'] !== 'expired') {
        $update_stmt = $_db->prepare("UPDATE user_vouchers SET status = 'expired' WHERE id = ?");
        $update_stmt->execute([$voucher['user_voucher_id']]);
        $voucher['status'] = 'expired';
    }
}
unset($voucher); 

// Count vouchers by status
$available_count = count(array_filter($all_vouchers, fn($v) => $v['actual_status'] === 'active'));
$used_count = count(array_filter($all_vouchers, fn($v) => $v['status'] === 'used'));
$expired_count = count(array_filter($all_vouchers, fn($v) => $v['actual_status'] === 'expired'));

// Filter vouchers based on selection
if ($filter === 'active') {
    $vouchers = array_filter($all_vouchers, fn($v) => $v['actual_status'] === 'active');
} elseif ($filter === 'used') {
    $vouchers = array_filter($all_vouchers, fn($v) => $v['status'] === 'used');
} elseif ($filter === 'expired') {
    $vouchers = array_filter($all_vouchers, fn($v) => $v['actual_status'] === 'expired');
} else {
    $vouchers = $all_vouchers;
}

$_title = 'My Vouchers';
include '../header.php';
?>

<div class="vouchers-page-container">
    <div class="vouchers-page-header">
        <h1>
            <a href="my_vouchers.php">
                <i class="fas fa-ticket-alt"></i> My Vouchers
            </a>
        </h1>
    </div>

    <div class="voucher-dashboard-stats">
        <a href="my_vouchers.php?filter=active" class="voucher-stat-card status-available <?= $filter === 'active' ? 'filter-active' : '' ?>">
            <h3><?= $available_count ?></h3>
            <p>Available</p>
        </a>
        
        <a href="my_vouchers.php?filter=used" class="voucher-stat-card status-used <?= $filter === 'used' ? 'filter-active' : '' ?>">
            <h3><?= $used_count ?></h3>
            <p>Used</p>
        </a>
        
        <a href="my_vouchers.php?filter=expired" class="voucher-stat-card status-expired <?= $filter === 'expired' ? 'filter-active' : '' ?>">
            <h3><?= $expired_count ?></h3>
            <p>Expired</p>
        </a>
    </div>

    <?php if (empty($vouchers)): ?>
        <div class="voucher-page-empty">
            <i class="fas fa-ticket-alt"></i>
            <h2>No <?= $filter !== 'all' ? ucfirst($filter) : '' ?> Vouchers</h2>
            <p>
                <?php if ($filter === 'active'): ?>
                    You don't have any available vouchers at the moment.
                <?php elseif ($filter === 'used'): ?>
                    You haven't used any vouchers yet.
                <?php elseif ($filter === 'expired'): ?>
                    You don't have any expired vouchers.
                <?php else: ?>
                    You don't have any vouchers at the moment. Check back later for special offers!
                <?php endif; ?>
            </p>
            
            <?php if ($filter !== 'all'): ?>
                <a href="my_vouchers.php" class="btn-voucher-empty">View All Vouchers</a>
            <?php else: ?>
                <a href="../product/product_list.php" class="btn-voucher-empty">Continue Shopping</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="vouchers-list-grid">
            <?php foreach ($vouchers as $voucher): 
                $status_class = $voucher['actual_status'];
                $discount_text = 'RM ' . number_format($voucher['discount_amount'], 2) . ' OFF';
                
                $days_until_expiry = null;
                if ($voucher['valid_until'] && $status_class === 'active') {
                    $expiry_date = new DateTime($voucher['valid_until']);
                    $now = new DateTime();
                    $interval = $now->diff($expiry_date);
                    $days_until_expiry = $interval->days;
                }
                
                // Determine style class based on status
                $card_style_class = 'card-' . ($status_class === 'active' ? 'available' : $status_class);
            ?>
                <div class="user-voucher-card <?= $card_style_class ?>">
                    <div class="user-voucher-status-badge">
                        <?= $status_class === 'active' ? 'Available' : ucfirst($status_class) ?>
                    </div>
                    
                    <div class="user-voucher-code" id="code-<?= $voucher['user_voucher_id'] ?>">
                        <?= htmlspecialchars($voucher['code']) ?>
                    </div>
                    
                    <div class="user-voucher-name">
                        <?= htmlspecialchars($voucher['name']) ?>
                    </div>
                    
                    <?php if (!empty($voucher['description'])): ?>
                    <div class="user-voucher-desc">
                        <?= htmlspecialchars($voucher['description']) ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="user-voucher-info">
                        <div class="user-voucher-row">
                            <span class="user-voucher-row-label">Discount:</span>
                            <span class="user-voucher-row-value"><?= $discount_text ?></span>
                        </div>
                        
                        <?php if ($voucher['min_spend'] > 0): ?>
                        <div class="user-voucher-row">
                            <span class="user-voucher-row-label">Min Spend:</span>
                            <span class="user-voucher-row-value">RM <?= number_format($voucher['min_spend'], 2) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($voucher['valid_until']): ?>
                        <div class="user-voucher-row">
                            <span class="user-voucher-row-label">
                                <?= $status_class === 'expired' ? 'Expired On:' : 'Valid Until:' ?>
                            </span>
                            <span class="user-voucher-row-value">
                                <?= date('d M Y', strtotime($voucher['valid_until'])) ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($days_until_expiry !== null && $days_until_expiry <= 7): ?>
                        <div class="user-voucher-warning">
                            <span class="user-voucher-row-label">⚠️ Expiring Soon:</span>
                            <span class="user-voucher-row-value"><?= $days_until_expiry ?> day(s) left</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($voucher['status'] === 'used' && $voucher['redeemed_at']): ?>
                        <div class="user-voucher-row">
                            <span class="user-voucher-row-label">Used On:</span>
                            <span class="user-voucher-row-value"><?= date('d M Y', strtotime($voucher['redeemed_at'])) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="user-voucher-actions">
                        <?php if ($status_class === 'active'): ?>
                            <a href="../product/product_list.php" style="width: 100%;">
                                <i class="fas fa-shopping-bag"></i> Shop Now
                            </a>
                        
                            <?php else: ?>
                            <button disabled>
                                <?= ucfirst($status_class) ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>