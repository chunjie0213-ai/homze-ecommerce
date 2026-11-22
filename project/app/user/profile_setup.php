<?php
require '../base.php';

$states_list = [
    "Johor", "Kedah", "Kelantan", "Melaka", "Negeri Sembilan", 
    "Pahang", "Perak", "Perlis", "Pulau Pinang", "Sabah", 
    "Sarawak", "Selangor", "Terengganu", 
    "W.P. Kuala Lumpur", "W.P. Labuan", "W.P. Putrajaya"
];

// Security: If they didn't just register, kick them to login
if (!isset($_SESSION['setup_user_id'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['setup_user_id'];
$error_message = "";

// Data Persistence (to keep user input if validation fails)
$phone = "";
$address = "";
$city = "";
$state = "";
$postcode = "";
$bio = "";

// Handle Form Submission
if (is_post()) {
    // "Skip" button was clicked
    if (isset($_POST['skip'])) {
        unset($_SESSION['setup_user_id']);
        redirect('../login.php');
    }

    // Get Inputs
    $phone     = trim(post('phone'));
    $gender    = post('gender');
    $birthdate = post('birthdate');
    $address   = trim(post('address'));
    $city      = trim(post('city'));
    $state     = trim(post('state'));
    $postcode  = trim(post('postcode'));
    $bio       = trim(post('bio'));

    // ======================================================
    //  VALIDATION LOGIC
    // ======================================================
    
    // If phone is not empty, it must match format (XXX-XXXXXXX)
    if (!empty($phone)) {
        if (!preg_match('/^\d{3}-\d{7,8}$/', $phone)) {
            $error_message = "Invalid phone number format! Please use format: XXX-XXXXXXXX";
        } else {
            // Check if phone number is already in use by another user
            $check_stm = $_db->prepare("SELECT COUNT(*) FROM user WHERE phone = ? AND id != ?");
            $check_stm->execute([$phone, $user_id]);
            if ($check_stm->fetchColumn() > 0) {
                $error_message = "Warning: This phone number is already registered by another user.";
            }
        }
    }
    // Validate Postcode
    if (!empty($postcode) && !preg_match('/^\d{5}$/', $postcode)) {
        $error_message = "Postcode must be exactly 5 digits.";
    }

    // Only save to database if there are no errors ($error_message is empty)
    if (empty($error_message)) {
        try {
            $_db->beginTransaction();
            
            $stm = $_db->prepare("
                UPDATE user 
                SET gender = ?, birthdate = ?, address = ?, phone = ?, bio = ?
                WHERE id = ?
            ");
            // Use null if empty
            $stm->execute([
                $gender ?: null,
                $birthdate ?: null,
                $address ?: null,
                $phone ?: null,
                $bio ?: null,
                $user_id
            ]);
            
            // If address is provided, save to user_address table
            if (!empty($address)) {
                // Get username for the address record
                $user_stmt = $_db->prepare("SELECT username FROM user WHERE id = ?");
                $user_stmt->execute([$user_id]);
                $user_data = $user_stmt->fetch();
                $username = $user_data['username'] ?? 'User';
                
                // Insert address with city, state, and postcode from form
                $address_stmt = $_db->prepare("
                    INSERT INTO user_address (user_id, name, phone, address, city, state, postcode, is_default, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                    ON DUPLICATE KEY UPDATE 
                        address = VALUES(address),
                        city = VALUES(city),
                        state = VALUES(state),
                        postcode = VALUES(postcode),
                        phone = VALUES(phone)
                ");
                $address_stmt->execute([
                    $user_id,
                    $username,
                    $phone ?: '',
                    $address,
                    $city ?: 'To be updated',
                    $state ?: 'To be updated',
                    $postcode ?: '00000',
                ]);
            }

            if (!empty($address_text)) { 
                // Get username
                $user_stmt = $_db->prepare("SELECT username FROM user WHERE id = ?");
                $user_stmt->execute([$user_id]);
                $username = $user_stmt->fetchColumn() ?? 'User';
                
                // Insert/Update user_address table
                $address_stmt = $_db->prepare("
                    INSERT INTO user_address (user_id, name, phone, address, city, state, postcode, is_default, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                    ON DUPLICATE KEY UPDATE 
                        address = VALUES(address), city = VALUES(city), 
                        state = VALUES(state), postcode = VALUES(postcode)
                ");
                $address_stmt->execute([
                    $user_id, $username, $phone ?: '', $address_text, 
                    $city ?: '', $state ?: '', $postcode ?: '00000'
                ]);
            }
            
            $_db->commit();

            // Cleanup and Redirect
            unset($_SESSION['setup_user_id']);
            
            temp('success', 'Profile updated! Please login to continue.');
            redirect('../login.php');

        } catch (Exception $e) {
            $_db->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complete Your Profile</title>
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="form-page-body"> 

    <div class="setup-container"> 
        <div class="setup-header">
            <h1 class="form-title">Welcome!</h1>
            <p class="form-subtitle">Tell us a bit more about yourself.</p>
        </div>

        <?php if($error_message): ?>
            <div class="error-message"><?= $error_message ?></div>
        <?php endif; ?>

        <form id="profileSetupForm" method="post">
            <input type="hidden" id="address_verified" name="address_verified" value="0">
            
            <label class="form-label">Phone Number <span class="optional-tag">Optional</span></label>
            <input type="text" name="phone" class="input-field" 
                   placeholder="Format: 010-1234567" 
                   pattern="\d{3}-\d{7}"
                   title="Please use format: XXX-XXXXXXX"
                   value="<?= htmlspecialchars($phone) ?>">

            <label class="form-label">Gender <span class="optional-tag">Optional</span></label>
            <select name="gender" class="input-field">
                <option value="">- Select Gender -</option>
                <option value="Male" <?= (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : '' ?>>Other</option>
            </select>

            <label class="form-label">Date of Birth <span class="optional-tag">Optional</span></label>
            <input type="date" id="birthdate" name="birthdate" class="input-field" 
                   max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>"
                   value="<?= isset($_POST['birthdate']) ? htmlspecialchars($_POST['birthdate']) : '' ?>">

            <label class="form-label">Address <span class="optional-tag">Optional</span></label>
            <div style="position: relative;">
                <textarea id="address" name="address" class="input-field" rows="3" placeholder="Start typing to search address..."><?= htmlspecialchars($address) ?></textarea>
                <div id="address-hint" style="display: none; color: #dc3545; font-size: 13px; margin-top: 5px;">
                    <i class="fas fa-exclamation-circle"></i> Please select an address from the dropdown or use "Get Current Location"
                </div>
            </div>

            <button type="button" class="btn-get-location" onclick="getCurrentLocation()">
                <i class="fas fa-crosshairs"></i> Get Current Location
            </button>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                <div>
                    <label class="form-label">City <span class="optional-tag">Optional</span></label>
                    <input type="text" id="city" name="city" class="input-field" placeholder="e.g., Kuala Lumpur" value="<?= isset($_POST['city']) ? htmlspecialchars($_POST['city']) : '' ?>" readonly style="background-color: #e9ecef;">
                </div>

                <div>
                    <label class="form-label">State <span class="optional-tag">Optional</span></label>
                    <input type="hidden" id="state_hidden" name="state" value="<?= htmlspecialchars($state) ?>">
                    <select id="state" class="input-field" style="pointer-events: none; background-color: #e9ecef;">
                        <option value="">Select State</option>
                        <?php foreach ($states_list as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= ($state === $s) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="margin-top: 15px;">
                <label class="form-label">Postcode <span class="optional-tag">Optional</span></label>
                <input type="text" id="postcode" name="postcode" class="input-field" 
                    placeholder="e.g., 50000" 
                    value="<?= htmlspecialchars($postcode) ?>"
                    pattern="\d{5}" 
                    maxlength="5" 
                    inputmode="numeric" 
                    title="Please enter a valid 5-digit postcode"
                    readonly
                    style="background-color: #e9ecef;">
            </div>
            
            <label class="form-label">Bio <span class="optional-tag">Optional</span></label>
            <textarea name="bio" class="input-field" rows="2" placeholder="Short description..."><?= htmlspecialchars($bio) ?></textarea>

            <button type="submit" class="btn-submit">Save & Continue</button>
            <button type="submit" name="skip" value="1" class="btn-submit btn-skip">Skip for Now</button>

        </form>
    </div>

        <script src="../js/user.js"></script>

</body>
</html>