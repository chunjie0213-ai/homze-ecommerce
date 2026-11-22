<?php
require '../base.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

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

// Get current points
$member_stmt = $_db->prepare("SELECT points FROM members WHERE user_id = ?");
$member_stmt->execute([$user_id]);
$member = $member_stmt->fetch();
$current_points = $member ? $member['points'] : 0;

include '../header.php';
?>

<div class="points-container">
    
    <div class="points-header">
        <h1><i class="fas fa-coins"></i> Points History</h1>
        <div class="current-points-display">
            <span>Current Balance</span>
            <strong><?= number_format($current_points) ?> PTS</strong>
        </div>
    </div>

    <div class="points-card">
        <?php if (count($history) > 0): ?>
            <table class="points-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th class="align-right">Points</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td class="points-date">
                                <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?>
                            </td>
                            <td class="points-desc">
                                <?php 
                                if ($row['type'] == 'earned') {
                                    if (!empty($row['order_no'])) {
                                        echo "Earned from Order <strong>#" . htmlspecialchars($row['order_no']) . "</strong>";
                                    } else {
                                        echo "<strong>✨ Welcome Bonus Reward</strong>";
                                    }
                                } 
                                elseif ($row['type'] == 'used') {
                                    echo "Redeemed for Order <strong>#" . htmlspecialchars($row['order_no'] ?? 'N/A') . "</strong>";
                                } 
                                elseif ($row['type'] == 'refund') {
                                    echo "<span class='refund-text'>Refunded</span> from Cancelled Order <strong>#" . htmlspecialchars($row['order_no'] ?? 'N/A') . "</strong>";
                                } 
                                elseif ($row['type'] == 'deduction') {
                                    echo "<span class='deduct-text'>Reversed</span> from Cancelled Order <strong>#" . htmlspecialchars($row['order_no'] ?? 'N/A') . "</strong>";
                                }
                                ?>
                            </td>
                            <td class="points-amount">
                                <?php 
                                if ($row['type'] == 'earned' || $row['type'] == 'refund') {
                                    // Refund adds points back, so it is GREEN (+)
                                    echo "<span class='points-plus'>+ " . number_format($row['points']) . "</span>";
                                } else {
                                    // Deduction removes points, so it is RED (-)
                                    echo "<span class='points-minus'>- " . number_format($row['points']) . "</span>";
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>

            <div class="points-empty">
                <i class="fas fa-history"></i>
                <p>No point history found.</p>
            </div>
            
        <?php endif; ?>
    </div>
    
</div>

<?php include '../footer.php'; ?>