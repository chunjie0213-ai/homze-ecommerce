<?php
require '../base.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];

// Handle set default address
if (isset($_POST['set_default'])) {
    $address_id = $_POST['address_id'];
    
    // Remove default from all addresses
    $stmt = $_db->prepare("UPDATE user_address SET is_default = 0 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Set new default
    $stmt = $_db->prepare("UPDATE user_address SET is_default = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$address_id, $user_id]);
    
    temp('success', 'Default address updated');
    redirect('my_addresses.php');
}

// Handle delete address
if (isset($_POST['delete_address'])) {
    $address_id = $_POST['address_id'];
    
    // Check if this is the only address
    $count_stmt = $_db->prepare("SELECT COUNT(*) FROM user_address WHERE user_id = ?");
    $count_stmt->execute([$user_id]);
    $address_count = $count_stmt->fetchColumn();
    
    if ($address_count <= 1) {
        temp('danger', 'Cannot delete your only address. Please add another address first.');
    } else {
        // Check if deleting default address
        $check_stmt = $_db->prepare("SELECT is_default FROM user_address WHERE id = ? AND user_id = ?");
        $check_stmt->execute([$address_id, $user_id]);
        $addr_data = $check_stmt->fetch();
        
        if ($addr_data && $addr_data['is_default']) {
            // If deleting default address, set another one as default first
            $stmt = $_db->prepare("DELETE FROM user_address WHERE id = ? AND user_id = ?");
            $stmt->execute([$address_id, $user_id]);
            
            // Set the first remaining address as default
            $stmt = $_db->prepare("UPDATE user_address SET is_default = 1 WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$user_id]);
            
            temp('success', 'Default address deleted. A new default address has been set.');
        } else {
            $stmt = $_db->prepare("DELETE FROM user_address WHERE id = ? AND user_id = ?");
            $stmt->execute([$address_id, $user_id]);
            temp('success', 'Address deleted successfully');
        }
    }
    
    redirect('my_addresses.php');
}

// Fetch all addresses
$stmt = $_db->prepare("SELECT * FROM user_address WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$user_id]);
$addresses = $stmt->fetchAll();

include '../header.php';
?>

<div class="addresses-container">
    <div class="addresses-header">
        <h1><i class="fas fa-map-marker-alt"></i> My Addresses</h1>
        <div class="header-buttons">
            <a href="address_form.php" class="btn-add-address">
                <i class="fas fa-plus"></i> Add New Address
            </a>
            <a href="profile.php" class="btn-back-profile">
                <i class="fas fa-user"></i> Back to Profile
            </a>
        </div>
    </div>

    <?php if (empty($addresses)): ?>
        <div class="empty-state">
            <i class="fas fa-map-marked-alt"></i>
            <h2>No Addresses Yet</h2>
            <p>Add your first address to make checkout easier</p>
            <a href="address_form.php" class="btn-add-address">
                <i class="fas fa-plus"></i> Add New Address
            </a>
        </div>
    <?php else: ?>
        
        <div class="address-list">
            <?php foreach ($addresses as $addr): ?>
                <div class="address-card <?= $addr['is_default'] ? 'default' : '' ?>">
                    <div class="address-name"><?= htmlspecialchars($addr['name']) ?></div>
                    <div class="address-phone"><i class="fas fa-phone"></i> <?= htmlspecialchars($addr['phone']) ?></div>
                    <div class="address-details">
                        <?= htmlspecialchars($addr['address']) ?><br>
                        <?= htmlspecialchars($addr['city']) ?>, <?= htmlspecialchars($addr['state']) ?> <?= htmlspecialchars($addr['postcode']) ?>
                    </div>
                    
                    <?php if ($addr['is_default']): ?>
                        <div class="address-badges">
                            <span class="badge-default">Default</span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="address-actions">
                        <?php if (!$addr['is_default']): ?>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                <button type="submit" name="set_default" class="btn-set-default">
                                    <i class="fas fa-check"></i> Set as Default
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <a href="address_form.php?id=<?= $addr['id'] ?>" class="btn-edit">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        
                        <?php 
                        // Check total address count
                        $address_count = count($addresses);
                        if ($address_count <= 1): 
                        ?>
                            <button type="button" class="btn-delete" disabled title="Cannot delete your only address">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        <?php else: ?>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this address?');">
                                <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                <button type="submit" name="delete_address" class="btn-delete">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>