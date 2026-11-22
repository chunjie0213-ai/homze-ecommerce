<?php
/**
 * ENHANCED MEMBER REGISTRATION PAGE
 * Features: Drag & Drop Photo Upload, Profile Completion, Structured Address
 */
require '../base.php';

if (!current_user()) { 
    redirect('../login.php'); 
}

// If already a member, redirect to home
if (is_member()) { 
    redirect('index.php'); 
}

$check_existing = $_db->prepare("SELECT id FROM members WHERE user_id = ?");
$check_existing->execute([current_user()['id']]);

if ($check_existing->fetch()) {
    // User is in the trash/deactivated
    temp('warning', 'Your membership has been deactivated. Please contact the admin to reactivate your account.');
    redirect('../index.php');
}

$user = current_user();
$error = null;
$success = null;

// --- DEFINED STATES LIST ---
$states_list = [
    "Johor", "Kedah", "Kelantan", "Melaka", "Negeri Sembilan", 
    "Pahang", "Perak", "Perlis", "Pulau Pinang", "Sabah", 
    "Sarawak", "Selangor", "Terengganu", 
    "W.P. Kuala Lumpur", "W.P. Labuan", "W.P. Putrajaya"
];

// Load existing address from user_address table
$existing_street = '';
$existing_city = '';
$existing_state = '';
$existing_postcode = '';
$existing_phone = '';

$addr_stmt = $_db->prepare("SELECT address, city, state, postcode, phone FROM user_address WHERE user_id = ? AND is_default = 1 LIMIT 1");
$addr_stmt->execute([$user['id']]);
$addr_data = $addr_stmt->fetch();

if ($addr_data) {
    $existing_street = $addr_data['address'];
    $existing_city = $addr_data['city'];
    $existing_state = $addr_data['state'];
    $existing_postcode = $addr_data['postcode'];
    $existing_phone = $addr_data['phone'];
} else {
    // Fallback to user table (assumes user table 'address' contains street info)
    $existing_street = $user['address'] ?? '';
    $existing_phone = $user['phone'] ?? '';
}

if (is_post()) {
    $phone = post('phone');
    $address_text = post('address');
    $city = post('city');
    $state = post('state');
    $postcode = post('postcode');
    
    $username = post('username');
    $email = post('email');
    $gender = post('gender');
    $birthdate = post('birthdate');
    
    // Validation
    if (empty($username) || empty($email) || empty($phone) || empty($address_text) || empty($city) || empty($state) || empty($postcode) || empty($gender) || empty($birthdate)) {
        $error = "All fields are required!";
    } elseif (!preg_match('/^\d{3}-\d{7,8}$/', $phone)) {
        $error = "Invalid phone format! Use: XXX-XXXXXXXX";
    } elseif (!preg_match('/^\d{5}$/', $postcode)) {
        $error = "Postcode must be exactly 5 digits.";
    } else {
        $photo_path = null;
        
        // Handle photo upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['photo']['name'];
            $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($file_ext, $allowed)) {
                $upload_dir = "uploads/avatars/";
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $new_name = "avatar_" . $user['id'] . "_" . time() . "." . $file_ext;
                $destination = $upload_dir . $new_name;
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                    $photo_path = $destination;
                } else {
                    $error = "Failed to upload photo.";
                }
            } else {
                $error = "Only JPG, JPEG, PNG, GIF formats allowed!";
            }
        }

        if (!$error) {
            try {
                $_db->beginTransaction();

                // Update user table (storing street address in legacy column)
                $update_sql = "UPDATE user SET username = ?, email = ?, phone = ?, address = ?, gender = ?, birthdate = ?";
                $params = [$username, $email, $phone, $address_text, $gender, $birthdate];

                if ($photo_path) {
                    $update_sql .= ", avatar_path = ?";
                    $params[] = $photo_path;
                }
                $update_sql .= " WHERE id = ?";
                $params[] = $user['id'];

                $stmt = $_db->prepare($update_sql);
                $stmt->execute($params);
                
                // Save complete structured address to user_address table
                // Check if user already has an address
                $check_addr = $_db->prepare("SELECT id FROM user_address WHERE user_id = ? LIMIT 1");
                $check_addr->execute([$user['id']]);
                $existing_addr = $check_addr->fetch();
                
                if ($existing_addr) {
                    // Update existing address
                    $addr_stmt = $_db->prepare("
                        UPDATE user_address 
                        SET name = ?, phone = ?, address = ?, city = ?, state = ?, postcode = ?
                        WHERE user_id = ? AND id = ?
                    ");
                    $addr_stmt->execute([$username, $phone, $address_text, $city, $state, $postcode, $user['id'], $existing_addr['id']]);
                } else {
                    // Create new address
                    $addr_stmt = $_db->prepare("
                        INSERT INTO user_address (user_id, name, phone, address, city, state, postcode, is_default, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                    ");
                    $addr_stmt->execute([
                        $user['id'],
                        $username,
                        $phone,
                        $address_text,
                        $city,
                        $state,
                        $postcode
                    ]);
                }
                
                // Update session
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['email'] = $email;
                if ($photo_path) { 
                    $_SESSION['user']['avatar_path'] = $photo_path; 
                }

                // Create member record with welcome bonus
                $stmt = $_db->prepare("INSERT INTO members (user_id, points, tier) VALUES (?, 100, 'Bronze')");
                $stmt->execute([$user['id']]);

                // Log Welcome Bonus in History
                $history_stmt = $_db->prepare("INSERT INTO point_history (user_id, points, type, created_at) VALUES (?, 100, 'earned', NOW())");
                $history_stmt->execute([$user['id']]);

                // AUTO-ASSIGN VIP50 VOUCHER TO NEW MEMBER
                try {
                    // Find VIP50 voucher
                    $vip_stmt = $_db->prepare("SELECT id FROM vouchers WHERE code = 'VIP50' AND (valid_until IS NULL OR valid_until > NOW()) LIMIT 1");
                    $vip_stmt->execute();
                    $vip_voucher = $vip_stmt->fetch();
                    
                    if ($vip_voucher) {
                        // Check if user already has it (shouldn't happen, but safe check)
                        $check_stmt = $_db->prepare("SELECT id FROM user_vouchers WHERE user_id = ? AND voucher_id = ?");
                        $check_stmt->execute([$user['id'], $vip_voucher['id']]);
                        
                        if (!$check_stmt->fetch()) {
                            // Assign VIP50 to new member
                            $assign_vip = $_db->prepare("INSERT INTO user_vouchers (user_id, voucher_id, status) VALUES (?, ?, 'active')");
                            $assign_vip->execute([$user['id'], $vip_voucher['id']]);
                        }
                    }
                } catch (Exception $e) {
                    // Log error but don't fail member registration
                    error_log("Failed to assign VIP50 to new member: " . $e->getMessage());
                }

                // Update session member flags
                $_SESSION['is_member'] = true;
                $_SESSION['member_points'] = 100;
                $_SESSION['member_tier'] = 'Bronze';

                $_db->commit();
                
                $success = "Welcome to the HomeZ Member Club! You've earned 100 bonus points!";
                
                // Redirect after 2 seconds
                echo "<script>
                    setTimeout(function() {
                        window.location.href = '../index.php';
                    }, 2000);
                </script>";

            } catch (Exception $e) {
                $_db->rollBack();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Registration</title>
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include '../header.php'; ?>

    <div class="reg-container">
        <div class="reg-header">
            <h2>🏆 Join HomeZ Member Club</h2>
            <p>Complete your profile and enjoy exclusive benefits!</p>
        </div>
        
        <div class="member-benefits">
            <h3>✨ Member Benefits</h3>
            <ul>
                <li>Earn reward points on every purchase</li>
                <li>Get 100 welcome bonus points instantly</li>
                <li>Exclusive member-only discounts</li>
                <li>Your cart saves automatically</li>
                <li>Priority customer support</li>
                <li>Tier upgrades: Bronze → Silver → Gold → Platinum</li>
            </ul>
        </div>

        <?php if($error): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            
            <div class="form-row">
                <label>📸 Profile Photo (Drag & Drop or Click)</label>
                <div class="drop-zone" id="dropZone">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <div class="drop-text">
                        <h4>Drag & Drop your photo here</h4>
                        <p>or click to browse (JPG, PNG, GIF - Max 2MB)</p>
                    </div>
                    <img id="imagePreview" class="preview-img" alt="Preview">
                    <button type="button" class="remove-image" onclick="removeImage()">×</button>
                    <input type="file" name="photo" id="fileInput" accept="image/*">
                </div>
            </div>
            
            <div class="form-grid">
                <div class="form-row">
                    <label>Username *</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>

                <div class="form-row">
                    <label>Email Address *</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-row">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($existing_phone) ?>" placeholder="010-12345678" pattern="\d{3}-\d{7,8}" required>
                </div>
                
                <div class="form-row">
                    <label>Gender *</label>

                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male" <?= ($user['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($user['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other" <?= ($user['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <label>Date of Birth *</label>
                <input type="date" name="birthdate" value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>" max="<?= date('Y-m-d') ?>" required>
            </div>
            
            <div class="form-row" style="position: relative;">
                <label>Street Address *</label>
                <textarea id="address" name="address" rows="3" placeholder="Start typing to search address..." required><?= htmlspecialchars($existing_street) ?></textarea>
                
                <div id="address-suggestions" class="address-suggestions" style="display: none;"></div>
                
                <button type="button" class="btn-get-location" onclick="getCurrentLocation()">
                    <i class="fas fa-crosshairs"></i> Get Current Location
                </button>
            </div>

            <div class="form-grid">
                <div class="form-row">
                    <label>City *</label>
                    <input type="text" id="city" name="city" value="<?= htmlspecialchars($existing_city) ?>" placeholder="e.g., Kuala Lumpur" required>
                </div>

                <div class="form-row">
                    <label>State *</label>
                    
                    <select id="state" name="state" required>
                        <option value="">Select State</option>
                        
                        <?php foreach ($states_list as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= ($existing_state === $s) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <label>Postcode *</label>
                <input type="text" id="postcode" name="postcode" 
                       value="<?= htmlspecialchars($existing_postcode) ?>" 
                       placeholder="e.g., 50000" 
                       pattern="\d{5}" 
                       maxlength="5" 
                       inputmode="numeric" 
                       title="Please enter a valid 5-digit postcode"
                       required>
                <small id="postcode-hint" style="display: none; color: #dc3545; margin-top: 5px;">
                    <i class="fas fa-info-circle"></i> Postcode not found in database. Please enter manually.
                </small>
            </div>
            
            <button type="submit" class="btn-submit">
                🎉 Register as Member
            </button>
        </form>
    </div>

    <script src="../js/user.js"></script>

    <?php include '../footer.php'; ?>
</body>
</html>