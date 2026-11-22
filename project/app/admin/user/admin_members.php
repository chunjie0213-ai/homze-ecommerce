<?php
$path_to_root = '..';
require '../../base.php'; 
require_admin();
require_specific_admin(['super_admin']);

$is_trash = get('status') === 'trash';

// --- ACTIONS ---
if (is_post() && post('action') == 'delete') {
    $user_id = post('user_id');
    // 1. Deactivate User
    $stm = $_db->prepare("UPDATE user SET deleted_at = NOW() WHERE id = ?");
    $stm->execute([$user_id]);

    // 2. Suspend Unused Vouchers (VIP/Member-Only)
    // Instead of deleting, we mark them as 'suspended' so they can be restored if the user is reactivated.
    $suspend = $_db->prepare("
        UPDATE user_vouchers uv
        JOIN vouchers v ON uv.voucher_id = v.id
        SET uv.status = 'suspended'
        WHERE uv.user_id = ? 
        AND uv.status = 'active'
        AND v.code NOT IN ('WELCOME10', 'SAVE20', 'SAVE50')
    ");
    $suspend->execute([$user_id]);

    $_SESSION['success'] = "Member deactivated and their VIP/Member vouchers suspended.";
    header('Location: admin_members.php');
    exit;
}

if (is_post() && post('action') == 'restore') {
    $user_id = post('user_id');
    // 1. Reactivate user
    $stm = $_db->prepare("UPDATE user SET deleted_at = NULL WHERE id = ?");
    $stm->execute([$user_id]);

    // 2. Reactivate Member Vouchers
    $restore_vouchers = $_db->prepare("
        UPDATE user_vouchers 
        SET status = 'active'
        WHERE user_id = ? 
        AND status = 'suspended'
    ");
    $restore_vouchers->execute([$user_id]);

    $_SESSION['success'] = "Member reactivated and vouchers restored successfully.";
    header('Location: admin_members.php?status=trash');
    exit;
}

if (is_post() && post('action') == 'batch_update') {
    $ids = post('ids', []);
    $sub_action = post('sub_action'); 

    if (!empty($ids) && is_array($ids)) {
        try {
            $_db->beginTransaction();

            if ($sub_action == 'delete') {
                $stmt = $_db->prepare("UPDATE user SET deleted_at = NOW() WHERE id = ? AND usertype != 'admin'");
                // Suspend vouchers
                $voucher_action_stmt = $_db->prepare("
                    UPDATE user_vouchers uv
                    JOIN vouchers v ON uv.voucher_id = v.id
                    SET uv.status = 'suspended'
                    WHERE uv.user_id = ? 
                    AND uv.status = 'active' 
                    AND v.code NOT IN ('WELCOME10', 'SAVE20', 'SAVE50')
                ");
                $msg = "moved to trash (and VIP vouchers suspended)";
            } elseif ($sub_action == 'restore') {
                $stmt = $_db->prepare("UPDATE user SET deleted_at = NULL WHERE id = ?");
                // Restore vouchers
                $voucher_action_stmt = $_db->prepare("
                    UPDATE user_vouchers 
                    SET status = 'active'
                    WHERE user_id = ? 
                    AND status = 'suspended'
                ");
                $msg = "restored";
            }

            $count = 0;
            foreach ($ids as $id) {
                $stmt->execute([$id]);
                if (isset($voucher_action_stmt)) {
                    $voucher_action_stmt->execute([$id]);
                }
                $count++;
            }

            $_db->commit();
            $_SESSION['success'] = "$count member(s) $msg successfully.";

        } catch (PDOException $e) {
            $_db->rollBack();
            $_SESSION['error'] = "Batch error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "No members selected.";
    }
    
    $redirect_tab = ($sub_action == 'restore') ? '?status=trash' : '';
    header("Location: admin_members.php$redirect_tab");
    exit;
}

// --- DATA FETCHING ---
$search = trim(get('search'));        
$gender_filter = get('gender'); 

const MEMBERS_PER_PAGE = 5;
$current_page = max(1, intval(get('page', 1)));
$offset = ($current_page - 1) * MEMBERS_PER_PAGE;

$sql = "SELECT SQL_CALC_FOUND_ROWS u.id as user_id, u.email, u.username as name, 
               u.phone, u.gender, u.avatar_path as profile_photo,
               m.id as member_id, m.points as reward_points, m.tier,
               u.deleted_at
        FROM members m
        JOIN user u ON m.user_id = u.id
        WHERE u.usertype = 'user'";

if ($is_trash) {
    $sql .= " AND u.deleted_at IS NOT NULL";
} else {
    $sql .= " AND u.deleted_at IS NULL";
}

$params = [];

if ($search) {
    $search_term = trim($search);
    if (stripos($search_term, 'MEM') === 0) {
        $clean_id = (int)str_ireplace('MEM', '', $search_term); 
        $sql .= " AND m.id = ?";
        $params[] = $clean_id;
    } else {
        $sql .= " AND (u.username LIKE ? OR u.phone LIKE ? OR m.id LIKE ?)";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
    }
}

if ($gender_filter) {
    $sql .= " AND u.gender = ?";
    $params[] = $gender_filter;
}

$sql .= " ORDER BY m.id ASC"; 
$sql .= " LIMIT ? OFFSET ?";
$params[] = MEMBERS_PER_PAGE;
$params[] = $offset;

$stmt = $_db->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

$total_members = $_db->query("SELECT FOUND_ROWS()")->fetchColumn();
$total_pages = ceil($total_members / MEMBERS_PER_PAGE);

include '../admin_header.php';
?>

<form id="batchForm" method="post" onsubmit="return confirm('Are you sure you want to proceed with selected members?');">
    <input type="hidden" name="action" value="batch_update">
    <input type="hidden" name="sub_action" id="batchSubAction"> 
</form>

<div class="form-container">
    <h1 class="admin-title">Member Maintenance <?= $is_trash ? '<span style="color:#c0392b; font-size:0.6em;">(Trash Bin)</span>' : '' ?></h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']) ?>
            <?php unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <div style="display: flex; gap: 10px; margin-bottom: 30px; flex-wrap: wrap; align-items: center;">
        <a href="../admin_dashboard.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <?php if ($is_trash): ?>
            <button type="submit" form="batchForm" onclick="document.getElementById('batchSubAction').value='restore'" class="btn-submit" style="background-color: #27ae60;">
                <i class="fas fa-trash-restore"></i> Reactivate
            </button>
            <a href="admin_members.php" class="btn-submit" style="background-color: #3498db;">
                <i class="fas fa-users"></i> View Active Members
            </a>
        <?php else: ?>
            <button type="submit" form="batchForm" onclick="document.getElementById('batchSubAction').value='delete'" class="btn-submit" style="background-color: #c0392b;">
                <i class="fas fa-trash"></i> Deactivate
            </button>
            <a href="admin_members.php?status=trash" class="btn-submit btn-secondary" style="background-color: #e67e22;">
                <i class="fas fa-trash-alt"></i> Trash Bin
            </a>
        <?php endif; ?>
    </div>

    <form class="controls-bar" method="get" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end;">
        <?php if($is_trash): ?><input type="hidden" name="status" value="trash"><?php endif; ?>
        <div class="controls-group">
            <input type="text" name="search" placeholder="Search Name, ID or Phone..." value="<?= encode($search) ?>" style="width: 300px;">
        </div>
        <div class="controls-group">
            <label style="display:block; margin-bottom:5px;">Gender:</label>
            <select name="gender" style="height: 40px;">
                <option value="">All</option>
                <option value="Male" <?= $gender_filter == 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $gender_filter == 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
        </div>
        <div class="controls-group">
            <button type="submit" class="btn-submit"><i class="fas fa-filter"></i> Filter</button>
            <a href="admin_members.php<?= $is_trash ? '?status=trash' : '' ?>" class="btn-submit btn-secondary">
                <i class="fas fa-undo"></i> Reset
            </a>
        </div>
    </form>

    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll"></th>
                    <th style="cursor: pointer;" onclick="sortMembersTable(1)">Member ID ▴</th>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Gender</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th style="cursor: pointer;" onclick="sortMembersTable(7)">Points</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($members) > 0): ?>
                    <?php foreach ($members as $m): ?>
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" name="ids[]" value="<?= $m['user_id'] ?>" form="batchForm" class="row-checkbox">
                        </td>

                        <td data-sort="<?= $m['member_id'] ?>" style="font-weight:bold; color:#33397d;">
                            MEM<?= sprintf('%05d', $m['member_id']) ?>
                        </td>

                        <td>
                            <?php 
                                $photo_url = "../../user/" . $m['profile_photo']; 
                                if (!empty($m['profile_photo']) && file_exists("../../user/" . $m['profile_photo'])) {
                                    echo '<img src="' . encode($photo_url) . '" style="width:40px; height:40px; border-radius:50%; object-fit:cover;">';
                                } else {
                                    echo '<div style="width:40px; height:40px; border-radius:50%; background:#eee; display:flex; align-items:center; justify-content:center;">' . getInitials($m['name']) . '</div>';
                                }
                            ?>
                        </td>
                        <td><?= encode($m['name']) ?></td>
                        <td><?= encode($m['gender'] ?? '-') ?></td>
                        <td><?= encode($m['phone'] ?? '-') ?></td>
                        <td><?= encode($m['email']) ?></td>

                        <td data-sort="<?= $m['reward_points'] ?>">
                            <span style="color: #d35400; font-weight: bold;">
                                <?= number_format($m['reward_points']) ?> pts
                            </span>
                        </td>

                        <td>
                            <div style="display: flex; gap: 5px;">
                                <?php if ($is_trash): ?>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Restore this member?');">
                                        <input type="hidden" name="action" value="restore">
                                        <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">
                                        <button type="submit" class="btn-icon-action" style="background-color: #27ae60;" title="Restore">
                                            <i class="fas fa-trash-restore"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="admin_member_edit.php?id=<?= $m['user_id'] ?>" class="btn-icon-action" style="background-color: #3498db;" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../order/admin_user_orders.php?user_id=<?= $m['user_id'] ?>" class="btn-icon-action" style="background-color: #f39c12;" title="Orders">
                                        <i class="fas fa-history"></i>
                                    </a>
                                    <a href="admin_point_history.php?user_id=<?= $m['user_id'] ?>" class="btn-icon-action" style="background-color: #28a745;" title="View Points History">
                                        <i class="fas fa-star"></i>
                                    </a>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Move member to trash? This will also suspend their VIP/Member Vouchers.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">
                                        <button type="submit" class="btn-icon-action" style="background-color: #e74c3c;" title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" style="text-align:center; padding: 40px; color: #7f8c8d;">No members found in <?= $is_trash ? 'Trash' : 'Active list' ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-controls" style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-top: 1px solid #eee;">
        <div class="pagination-info" style="color: #666; font-size: 0.9em;">
            Showing <?= count($members) ?> of <?= $total_members ?> members • Page <?= $current_page ?> of <?= $total_pages ?>
        </div>
        
        <div class="pagination" style="display: flex; gap: 5px;">
            <?php if ($current_page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page - 1])) ?>" title="Previous Page">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php else: ?>
                <a class="disabled"><i class="fas fa-chevron-left"></i></a>
            <?php endif; ?>

            <?php
            $start_page = max(1, $current_page - 2);
            $end_page = min($total_pages, $start_page + 4);
            $start_page = max(1, $end_page - 4);
            
            for ($i = $start_page; $i <= $end_page; $i++):
                $page_url = '?' . http_build_query(array_merge($_GET, ['page' => $i]));
            ?>
                <a href="<?= $page_url ?>" class="<?= $i == $current_page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($current_page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page + 1])) ?>" title="Next Page">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php else: ?>
                <a class="disabled"><i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php 
function getInitials($name) {
    if (empty($name)) return '?';
    $parts = explode(' ', trim($name));
    return strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
}
include '../admin_footer.php'; 
?>