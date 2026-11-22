<?php
$path_to_root = '..'; // Root of admin
require '../../base.php';
require_admin();

$user_id = get('user_id');
if (!$user_id) {
    redirect('admin_members.php');
}

// Fetch user details
$user_stmt = $_db->prepare("SELECT username, email FROM user WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

if (!$user) {
    temp('error', 'User not found');
    redirect('admin_members.php');
}

// Fetch point history
$stmt = $_db->prepare("
    SELECT ph.*, o.order_no 
    FROM point_history ph
    LEFT JOIN orders o ON ph.order_id = o.id
    WHERE ph.user_id = ?
    ORDER BY ph.created_at DESC
");
$stmt->execute([$user_id]);
$history = $stmt->fetchAll();

// Get User ID from URL
$user_id = get('user_id');

// Fetch the member's name to show in the title
$stmt = $_db->prepare("SELECT username FROM user WHERE id = ?");
$stmt->execute([$user_id]);
$member = $stmt->fetch();
$member_name = $member ? $member['username'] : 'Unknown Member';

include '../admin_header.php';
?>

<div class="admin-table-container">
    <div class="form-container">
    <h1 class="admin-title">
        Point History: <span style="color: #33397d;"><?= htmlspecialchars($member_name) ?></span>
    </h1>

    <div style="margin-bottom: 20px;">
        <a href="admin_members.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Members
        </a>
    </div>

    <?php if (count($history) > 0): ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th style="text-align: right;">Points</th>
                </tr>
            </thead>
            
            <tbody>
                <?php foreach ($history as $row): ?>
                    <tr>
                        <td>
                            <?= date('d M Y, h:i A', strtotime($row['created_at'])) ?>
                        </td>
                        <td>
                            <?php if ($row['type'] == 'earned' || $row['type'] == 'refund'): ?>
                                <span class="point-badge success"><?= $row['type'] ?></span>
                            <?php else: ?>
                                <span class="point-badge danger"><?= $row['type'] == 'deduction' ? 'Reversal' : $row['type'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            if ($row['type'] == 'earned') {
                                if (!empty($row['order_no'])) {
                                echo "Order Reward #" . htmlspecialchars($row['order_no']);
                                }else {
                                    echo "<strong>✨ Welcome Bonus Reward</strong>";
                                }
                            } elseif ($row['type'] == 'used') {
                                echo "Redeemed on Order #" . htmlspecialchars($row['order_no']);
                            } elseif ($row['type'] == 'refund') {
                                echo "Points Refunded (Cancelled Order #" . htmlspecialchars($row['order_no']) . ")";
                            } elseif ($row['type'] == 'deduction') {
                                echo "Points Reversed (Cancelled Order #" . htmlspecialchars($row['order_no']) . ")";
                            }
                            ?>
                        </td>
                        <td style="text-align: right;">
                            <?php 
                            if ($row['type'] == 'earned' || $row['type'] == 'refund') {
                                echo "<span class='text-green'>+ " . number_format($row['points']) . "</span>";
                            } else {
                                echo "<span class='text-red'>- " . number_format($row['points']) . "</span>";
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div style="text-align: center; padding: 40px; color: #666;">No point history found.</div>
    <?php endif; ?>
</div>

<?php include '../admin_footer.php'; ?>
