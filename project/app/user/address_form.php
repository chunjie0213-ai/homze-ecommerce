<?php
require '../base.php';

$states_list = [
    "Johor", "Kedah", "Kelantan", "Melaka", "Negeri Sembilan", 
    "Pahang", "Perak", "Perlis", "Pulau Pinang", "Sabah", 
    "Sarawak", "Selangor", "Terengganu", 
    "W.P. Kuala Lumpur", "W.P. Labuan", "W.P. Putrajaya"
];

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];
$edit_mode = false;
$address = null;

// Check if editing existing address
if (isset($_GET['id'])) {
    $edit_mode = true;
    $stmt = $_db->prepare("SELECT * FROM user_address WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['id'], $user_id]);
    $address = $stmt->fetch();
    
    if (!$address) {
        temp('error', 'Address not found');
        redirect('my_addresses.php');
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address_text = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state'] ?? ''); // Handle disabled select
    $postcode = trim($_POST['postcode']);
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    
    $error = null;
    $success = null;
    
    if (empty($address_text) || empty($city) || empty($state) || empty($postcode)) {
        $error = 'All fields are required';
    } elseif (!preg_match('/^\d{5}$/', $postcode)) {
        // EXACT same check as profile_setup.php
        $error = "Postcode must be exactly 5 digits.";
    } else {
        // Get user's name and phone from user table
        $user_stmt = $_db->prepare("SELECT username, phone FROM user WHERE id = ?");
        $user_stmt->execute([$user_id]);
        $user_info = $user_stmt->fetch();
        
        $name = $user_info['username'] ?? 'User';
        $phone = $user_info['phone'] ?? '';
        
        if ($edit_mode) {
            // Check if another address with same details exists (excluding current one)
            $check_stmt = $_db->prepare("
                SELECT id FROM user_address 
                WHERE user_id = ? AND address = ? AND city = ? AND state = ? AND postcode = ? AND id != ?
            ");
            $check_stmt->execute([$user_id, $address_text, $city, $state, $postcode, $_GET['id']]);
            
            if ($check_stmt->fetch()) {
                $error = 'This address already exists in your address book';
            } else {
                // Update existing address
                $stmt = $_db->prepare("
                    UPDATE user_address 
                    SET name = ?, phone = ?, address = ?, city = ?, state = ?, postcode = ?, is_default = ?
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$name, $phone, $address_text, $city, $state, $postcode, $is_default, $_GET['id'], $user_id]);
                
                // If set as default, remove default from others
                if ($is_default) {
                    $stmt = $_db->prepare("UPDATE user_address SET is_default = 0 WHERE id != ? AND user_id = ?");
                    $stmt->execute([$_GET['id'], $user_id]);
                }
                
                temp('success', 'Address updated successfully');
                redirect('my_addresses.php');
            }
        } else {
            // ========================================
            // Add New Address
            // ========================================
            
            // Check if address already exists (prevent duplicates)
            $check_stmt = $_db->prepare("
                SELECT id FROM user_address 
                WHERE user_id = ? AND address = ? AND city = ? AND state = ? AND postcode = ?
            ");
            $check_stmt->execute([$user_id, $address_text, $city, $state, $postcode]);
            
            if ($check_stmt->fetch()) {
                $error = 'This address already exists in your address book';
            } else {
                // Important Feature: If this is the first address, automatically set as default
                $count_stmt = $_db->prepare("SELECT COUNT(*) FROM user_address WHERE user_id = ?");
                $count_stmt->execute([$user_id]);
                $address_count = $count_stmt->fetchColumn();
                
                if ($address_count == 0) {
                    $is_default = 1; // Auto-set as default
                }
                
                // If set as default, remove default status from other addresses first
                if ($is_default) {
                    $stmt = $_db->prepare("UPDATE user_address SET is_default = 0 WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                }
                
                // Insert new address
                $stmt = $_db->prepare("
                    INSERT INTO user_address (user_id, name, phone, address, city, state, postcode, is_default, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$user_id, $name, $phone, $address_text, $city, $state, $postcode, $is_default]);
                
                temp('success', 'Address added successfully');
                redirect('my_addresses.php');
            }
        }
    }
}

include '../header.php';
?>

<div class="address-form-container">
    <h1><i class="fas fa-map-marker-alt"></i> <?= $edit_mode ? 'Edit' : 'Add New' ?> Address</h1>
    <p>Fill in your delivery address details</p>

    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
    <?php endif; ?>

    <form method="post" id="addressForm">
        <input type="hidden" id="edit_mode" value="<?= $edit_mode ? '1' : '0' ?>">
        
        <div class="form-group">
            <label for="address">Address *</label>
            <textarea id="address" name="address" rows="3" placeholder="Type your address here..." required><?= htmlspecialchars($address['address'] ?? '') ?></textarea>
            <button type="button" class="btn-get-location" onclick="getCurrentLocation()">
                <i class="fas fa-crosshairs"></i> Get Current Location
            </button>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="city">City *</label>
                <input type="text" id="city" name="city" value="<?= htmlspecialchars($address['city'] ?? '') ?>" placeholder="e.g., Kuala Lumpur" required>
            </div>

            <div class="form-group">
                <label for="state">State *</label>
                <select id="state" name="state" required>
                    <option value="">Select State</option>
                    <?php 
                    $current_state = $address['state'] ?? ''; 
                    foreach ($states_list as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>" <?= ($current_state === $s) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="postcode">Postcode *</label>
            <input type="text" id="postcode" name="postcode" 
                   value="<?= htmlspecialchars($address['postcode'] ?? '') ?>" 
                   placeholder="e.g., 50000" 
                   pattern="\d{5}" 
                   maxlength="5" 
                   inputmode="numeric" 
                   title="Postcode must be exactly 5 digits" 
                   required>
        </div>

        <div class="checkbox-group">
            <input type="checkbox" id="is_default" name="is_default" <?= ($address['is_default'] ?? 0) ? 'checked' : '' ?>>
            <label for="is_default">Set as default address</label>
        </div>

        <div class="form-actions">
            <a href="my_addresses.php" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i> <?= $edit_mode ? 'Update' : 'Save' ?> Address
            </button>
        </div>
    </form>
</div>

<script src="../js/address_form.js"></script>