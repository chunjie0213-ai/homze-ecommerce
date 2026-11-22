<?php
$path_to_root = '..';
require '../../base.php';
require_admin();

$id = get('id');
if (!$id) redirect('admin_members.php');

$sql = "SELECT u.*, m.id as member_id, m.points, m.tier 
        FROM user u 
        JOIN members m ON u.id = m.user_id 
        WHERE u.id = ?";
$stmt = $_db->prepare($sql);
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    temp('error', 'Member not found.');
    redirect('admin_members.php');
}

if (is_post()) {
    $username = trim(post('username'));
    $email    = trim(post('email'));
    $phone    = trim(post('phone'));
    $gender   = post('gender');
    $address  = trim(post('address'));

    if (!$username || !$email) {
        temp('error', 'Username and Email are required.');
    } else {
        try {
            $_db->beginTransaction();
            $sql1 = "UPDATE user SET username=?, email=?, phone=?, gender=?, address=? WHERE id=?";
            $stm1 = $_db->prepare($sql1);
            $stm1->execute([$username, $email, $phone, $gender, $address, $id]);
            $_db->commit();
            temp('success', 'Member updated successfully.');
            redirect('admin_members.php');
        } catch (Exception $e) {
            $_db->rollBack();
            temp('error', 'Update Failed: ' . $e->getMessage());
        }
    }
}

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Edit Member</h1>
    
    <div style="margin-bottom: 20px;">
        <a href="admin_members.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Members
        </a>
    </div>

    <form method="post" class="edit-grid">
        <div class="profile-card">
            <?php 
            $db_path = $member['avatar_path'];
            $file_system_path = __DIR__ . "/../../user/" . $db_path;
            $web_url = "../../user/" . $db_path;
            if (!empty($db_path) && file_exists($file_system_path)) {
                echo '<img src="' . htmlspecialchars($web_url) . '" class="profile-img">';
            } else {
                $initials = strtoupper(substr($member['username'], 0, 1));
                echo '<div class="profile-img" style="background:#eee; display:flex; align-items:center; justify-content:center; font-size:40px; color:#777; margin:0 auto 15px auto;">'.$initials.'</div>';
            }
            ?>
            <h2 style="margin: 10px 0 5px 0; font-size: 1.2em;"><?= htmlspecialchars($member['username']) ?></h2>
            <div style="color: #777; font-weight: bold;">
                MEM<?= sprintf('%05d', $member['member_id']) ?>
            </div>
            <div class="badge-tier-<?= strtolower($member['tier']) ?>">
                <i class="fas fa-crown"></i> <?= htmlspecialchars($member['tier']) ?> Member
            </div>
            <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
            <div style="text-align: left; color: #555; font-size: 0.9em;">
                <p><i class="fas fa-envelope" style="width:20px;"></i> <?= htmlspecialchars($member['email']) ?></p>
                <p><i class="fas fa-phone" style="width:20px;"></i> <?= htmlspecialchars($member['phone'] ?: '-') ?></p>
            </div>
        </div>

        <div class="form-card">
            <h3 class="section-title" style="margin-top:0;">Personal Details</h3>
            <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                <div style="flex: 1;">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="input-field" value="<?= htmlspecialchars($member['username']) ?>" required>
                </div>
                <div style="flex: 1;">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="input-field" value="<?= htmlspecialchars($member['email']) ?>" required>
                </div>
            </div>
            <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                <div style="flex: 1;">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="input-field" value="<?= htmlspecialchars($member['phone']) ?>">
                </div>
                <div style="flex: 1;">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="input-field">
                        <option value="">Select Gender</option>
                        <option value="Male" <?= $member['gender']=='Male'?'selected':'' ?>>Male</option>
                        <option value="Female" <?= $member['gender']=='Female'?'selected':'' ?>>Female</option>
                    </select>
                </div>
            </div>
            <div style="margin-bottom: 20px;">
                <label class="form-label">Shipping Address</label>
                <textarea name="address" class="input-field" rows="3"><?= htmlspecialchars($member['address']) ?></textarea>
            </div>
            <hr style="margin: 30px 0; border: 0; border-top: 1px solid #eee;">
            <h3 class="section-title">Membership Management</h3>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; border: 1px solid #e9ecef;">
                <div style="display: flex; gap: 20px; align-items: flex-end;">
                    <div style="flex: 1;">
                        <label class="form-label">Reward Points <small>(Read Only)</small></label>
                        <input type="text" disabled class="input-field" value="<?= $member['points'] ?>" 
                               style="font-weight: bold; color: #555; background: #e9ecef; cursor: not-allowed;">
                    </div>
                    <div style="flex: 1;">
                        <label class="form-label">Current Tier</label>
                        <input type="text" value="<?= $member['tier'] ?>" disabled class="input-field" style="background: #e9ecef; cursor: not-allowed;">
                    </div>
                </div>
            </div>
            <div style="margin-top: 30px; text-align: right;">
                <button type="submit" class="btn-submit" style="padding: 12px 30px;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </form>
</div>

<?php include '../admin_footer.php'; ?>