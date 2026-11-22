<?php
require '../base.php';

// ====================
// AUTHENTICATION CHECK
// ====================
// Redirect to login page if user is not logged in
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit();
}

// Check for success message from change_password.php or change_email.php
$profileSuccessFromRedirect = null;
if (isset($_SESSION['profile_success'])) {
    $profileSuccessFromRedirect = $_SESSION['profile_success'];
    unset($_SESSION['profile_success']);
}

// ====================================
// HANDLE PROFILE UPDATE FORM SUBMISSION
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    // Sanitize and retrieve form inputs (username and email are now read-only)
    $phone = trim($_POST['phone']);
    $bio = trim($_POST['bio']);
    $gender = $_POST['gender'];
    $birthdate = $_POST['birthdate'];
    
    $userId = $_SESSION['user']['id'];
    
    // Validate required fields are not empty
    if (empty($phone)) {
        $profileError = "Phone number cannot be empty!";
    } elseif (empty($gender)) {
        $profileError = "Gender cannot be empty!";
    } elseif (empty($birthdate)) {
        $profileError = "Birthdate cannot be empty!";
    } elseif (!preg_match('/^\d{3}-\d{7,8}$/', $phone)) {
        // Validate phone number format (XXX-XXXXXXX)
        $profileError = "Incorrect phone number format! Please use: XXX-XXXXXXX (e.g., 010-1234567)";
    } else {
        // Check for duplicate phone number
        $stmt = $_db->prepare("SELECT COUNT(*) FROM user WHERE phone = ? AND id != ?");
        $stmt->execute([$phone, $userId]);
        if ($stmt->fetchColumn() > 0) {
            $profileError = "Warning: This phone number is already registered by another user.";
        } else {
            try {
            // Update user profile in user table (excluding username and email)
            $stmt = $_db->prepare("UPDATE user SET phone = ?, bio = ?, gender = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$phone, $bio, $gender, $birthdate, $userId]);

            // Update session user data to reflect changes immediately
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['bio'] = $bio;
            $_SESSION['user']['gender'] = $gender;
            $_SESSION['user']['birthdate'] = $birthdate;
            
            $profileSuccess = "Profile updated successfully!";

        } catch (Exception $e) {
            $profileError = "Error updating profile: " . $e->getMessage();
        }
      }
    }
}

// ====================================
// HANDLE PASSWORD CHANGE - REQUEST OTP
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_password_otp'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    $userId = $_SESSION['user']['id'];
    
    $lockout_time = 300; // 5 minutes lockout (same as login.php)
    
    // Initialize session attempts and timestamp if not exists
    if (!isset($_SESSION['password_change_attempts'])) {
        $_SESSION['password_change_attempts'] = 0;
        $_SESSION['password_change_lockout_time'] = null;
    }
    
    // Check if locked out (3 failed attempts)
    if ($_SESSION['password_change_attempts'] >= 3 && $_SESSION['password_change_lockout_time'] !== null) {
        $time_since_lockout = time() - $_SESSION['password_change_lockout_time'];
        
        if ($time_since_lockout < $lockout_time) {
            $remaining = $lockout_time - $time_since_lockout;
            $minutes = floor($remaining / 60);
            $seconds = $remaining % 60;
            $passwordError = "Too many failed attempts. Please try again in " . $minutes . " minutes " . $seconds . " seconds or use 'Forgot Password'.";
        } else {
            // Reset after lockout period
            $_SESSION['password_change_attempts'] = 0;
            $_SESSION['password_change_lockout_time'] = null;
        }
    }
    
    if (!isset($passwordError)) {
        // Validation (same as registration)
        if ($newPassword !== $confirmPassword) {
            $passwordError = "Passwords do not match.";
        } 
        elseif (strlen($newPassword) < 8) {
            $passwordError = "Password must be at least 8 characters.";
        } 
        elseif (!preg_match("/[a-z]/i", $newPassword)) {
            $passwordError = "Password must contain at least one letter.";
        } 
        elseif (!preg_match("/[0-9]/", $newPassword)) {
            $passwordError = "Password must contain at least one number.";
        } 
        else {
            // Verify current password
            $stmt = $_db->prepare("SELECT password, email FROM user WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            // Check SHA1 password
            $isPasswordCorrect = (sha1($currentPassword) === $user['password']);
            
            if (!$isPasswordCorrect) {
                // Increment failed attempts
                $_SESSION['password_change_attempts']++;
                $attemptsLeft = 3 - $_SESSION['password_change_attempts'];
                
                if ($attemptsLeft > 0) {
                    $passwordError = "Invalid password. Attempts left: " . $attemptsLeft;
                } else {
                    $_SESSION['password_change_lockout_time'] = time();
                    $passwordError = "Too many failed attempts. Please try again in 5 minutes or use 'Forgot Password'.";
                }
            } else {
                // Check if new password is same as current password
                $isSamePassword = (sha1($newPassword) === $user['password']);
                
                if ($isSamePassword) {
                    $passwordError = "New password cannot be the same as your current password.";
                } else {
                    // Reset attempts on successful verification
                    $_SESSION['password_change_attempts'] = 0;
                    $_SESSION['password_change_lockout_time'] = null;
                    
                    // Generate OTP
                    $otp = rand(100000, 999999);
                    
                    // Store in session
                    $_SESSION['password_change_data'] = [
                        'user_id' => $userId,
                        'new_password' => $newPassword,
                        'otp' => $otp,
                        'timestamp' => time()
                    ];
                    
                    // Send OTP email
                    $subject = "Password Change Verification Code";
                    $body = "Your verification code to change password is: <b>$otp</b><br><br>This code will expire in 10 minutes.";
                    
                    $result = send_email($user['email'], $subject, $body);
                    
                    if ($result === true) {
                        $passwordInfo = "OTP has been sent to your email. Please check your inbox.";
                        $_SESSION['show_password_otp'] = true;
                    } else {
                        $passwordError = "Failed to send OTP: " . $result;
                    }
                }
            }
        }
    }
}

// ===================================
// HANDLE PASSWORD CHANGE - VERIFY OTP
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_password_otp'])) {
    $userOtp = $_POST['password_otp'];
    
    if (!isset($_SESSION['password_change_data'])) {
        $passwordError = "Session expired. Please request a new OTP.";
    } elseif (time() - $_SESSION['password_change_data']['timestamp'] > 600) {
        // OTP expires after 10 minutes
        $passwordError = "OTP has expired. Please request a new one.";
        unset($_SESSION['password_change_data']);
        unset($_SESSION['show_password_otp']);
    } elseif ($userOtp != $_SESSION['password_change_data']['otp']) {
        $passwordError = "Invalid OTP. Please try again.";
    } else {
        try {
            // Update password with new hash (using SHA1 to match registration)
            $hashedPassword = sha1($_SESSION['password_change_data']['new_password']);
            $stmt = $_db->prepare("UPDATE user SET password = ? WHERE id = ?");
            $result = $stmt->execute([$hashedPassword, $_SESSION['password_change_data']['user_id']]);
            
            if ($result && $stmt->rowCount() > 0) {
                $passwordSuccess = "Password changed successfully! Please use your new password for next login.";
                unset($_SESSION['password_change_data']);
                unset($_SESSION['show_password_otp']);
            } else {
                $passwordError = "Failed to update password in database. Please try again.";
            }
        } catch (Exception $e) {
            $passwordError = "Database error: " . $e->getMessage();
        }
    }
}

// ===================================
// HANDLE EMAIL CHANGE - REQUEST OTP
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_email_otp'])) {
    $currentPassword = $_POST['current_password_email'];
    $newEmail = trim($_POST['new_email']);
    $userId = $_SESSION['user']['id'];
    
    $lockout_time = 300; // 5 minutes lockout (same as login.php)
    
    // Initialize session attempts and timestamp if not exists
    if (!isset($_SESSION['email_change_attempts'])) {
        $_SESSION['email_change_attempts'] = 0;
        $_SESSION['email_change_lockout_time'] = null;
    }
    
    // Check if locked out (3 failed attempts)
    if ($_SESSION['email_change_attempts'] >= 3 && $_SESSION['email_change_lockout_time'] !== null) {
        $time_since_lockout = time() - $_SESSION['email_change_lockout_time'];
        if ($time_since_lockout < $lockout_time) {
            $remaining = $lockout_time - $time_since_lockout;
            $minutes = floor($remaining / 60);
            $seconds = $remaining % 60;
            $emailError = "Too many failed attempts. Please try again in " . $minutes . " minutes " . $seconds . " seconds.";
        } else {
            // Reset after lockout period
            $_SESSION['email_change_attempts'] = 0;
            $_SESSION['email_change_lockout_time'] = null;
        }
    }
    
    if (!isset($emailError)) {
        // Validate inputs
        if (empty($newEmail)) {
            $emailError = "New email address is required!";
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $emailError = "Invalid email format!";
        } else {
            // Get current user email
            $current_email_stmt = $_db->prepare("SELECT email, password FROM user WHERE id = ?");
            $current_email_stmt->execute([$userId]);
            $current_user = $current_email_stmt->fetch();
            
            // Check if new email is same as current email
            if (strtolower($newEmail) === strtolower($current_user['email'])) {
                $emailError = "New email cannot be the same as your current email.";
            } else {
                // Check if new email already exists
                $check_stmt = $_db->prepare("SELECT id FROM user WHERE email = ? AND id != ?");
                $check_stmt->execute([$newEmail, $userId]);
                
                if ($check_stmt->fetch()) {
                    $emailError = "This email is already registered!";
                } else {
                    // Verify current password
                    $user = $current_user;
                    
                    // Check SHA1 password
                    $isPasswordCorrect = (sha1($currentPassword) === $user['password']);
                    
                    if (!$isPasswordCorrect) {
                        // Increment failed attempts
                        $_SESSION['email_change_attempts']++;
                        $attemptsLeft = 3 - $_SESSION['email_change_attempts'];
                        
                        if ($attemptsLeft > 0) {
                            $emailError = "Invalid password. Attempts left: " . $attemptsLeft;
                        } else {
                            $_SESSION['email_change_lockout_time'] = time();
                            $emailError = "Too many failed attempts. Please try again in 5 minutes.";
                        }
                    } else {
                        // Reset attempts on successful verification
                        $_SESSION['email_change_attempts'] = 0;
                        $_SESSION['email_change_lockout_time'] = null;
                        
                        // Generate OTP
                        $otp = rand(100000, 999999);
                        
                        // Store in session
                        $_SESSION['email_change_data'] = [
                            'user_id' => $userId,
                            'new_email' => $newEmail,
                            'otp' => $otp,
                            'timestamp' => time()
                        ];
                        
                        // Send OTP to NEW email
                        $subject = "Email Change Verification Code";
                        $body = "Your verification code to change your email address is: <b>$otp</b><br><br>This code will expire in 10 minutes.";
                        
                        $result = send_email($newEmail, $subject, $body);
                        
                        if ($result === true) {
                            $emailInfo = "OTP has been sent to your new email address ($newEmail). Please check your inbox.";
                            $_SESSION['show_email_otp'] = true;
                        } else {
                            $emailError = "Failed to send OTP: " . $result;
                        }
                    }
                }
            }
        }
    }
}

// ===================================
// HANDLE EMAIL CHANGE - VERIFY OTP
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_email_otp'])) {
    $userOtp = $_POST['email_otp'];
    
    if (!isset($_SESSION['email_change_data'])) {
        $emailError = "Session expired. Please request a new OTP.";
    } elseif (time() - $_SESSION['email_change_data']['timestamp'] > 600) {
        // OTP expires after 10 minutes
        $emailError = "OTP has expired. Please request a new one.";
        unset($_SESSION['email_change_data']);
        unset($_SESSION['show_email_otp']);
    } elseif ($userOtp != $_SESSION['email_change_data']['otp']) {
        $emailError = "Invalid OTP. Please try again.";
    } else {
        try {
            // Update email
            $update_stmt = $_db->prepare("UPDATE user SET email = ? WHERE id = ?");
            $update_stmt->execute([$_SESSION['email_change_data']['new_email'], $_SESSION['email_change_data']['user_id']]);
            
            // Update session
            $_SESSION['user']['email'] = $_SESSION['email_change_data']['new_email'];
            
            $emailSuccess = "Email address updated successfully!";
            unset($_SESSION['email_change_data']);
            unset($_SESSION['show_email_otp']);
        } catch (Exception $e) {
            $emailError = "Error updating email: " . $e->getMessage();
        }
    }
}

// ===================================
// HANDLE AVATAR UPLOAD (File Upload)
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['avatar'])) {
    $uploadDir = 'uploads/avatars/';
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $userId = $_SESSION['user']['id'];
    
    // Generate unique filename using user ID and timestamp
    $fileExtension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $fileExtension;
    $targetFile = $uploadDir . $fileName;
    
    // Check file type - only allow image formats
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
    $fileType = strtolower($fileExtension);
    
    if (!in_array($fileType, $allowedTypes)) {
        $uploadError = "Only JPG, JPEG, PNG, GIF formats are allowed!";
    } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
        // Enforce 2MB file size limit
        $uploadError = "File size cannot exceed 2MB!";
    } elseif (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFile)) {
        // Update avatar path in database
        $stmt = $_db->prepare("UPDATE user SET avatar_path = ? WHERE id = ?");
        $stmt->execute([$targetFile, $userId]);
        
        // Update avatar in session
        $_SESSION['user']['avatar_path'] = $targetFile; // Update the user array specifically
        $_SESSION['avatar'] = $targetFile; // Keep this if other parts of your app use it
        $uploadSuccess = "Avatar uploaded successfully!";
    } else {
        $uploadError = "Avatar upload failed, please try again!";
    }
}

// ===================================
// HANDLE WEBCAM PHOTO UPLOAD (Base64)
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['webcam_image'])) {
    $uploadDir = 'uploads/avatars/';
    
    $userId = $_SESSION['user']['id'];
    
    // Get base64 image data
    $img = $_POST['webcam_image'];
    
    // Split base64 string to separate metadata from actual image data
    $image_parts = explode(";base64,", $img);
    
    if (count($image_parts) == 2) {
        // Extract image type (png, jpg, etc.)
        $image_type_aux = explode("image/", $image_parts[0]);
        $image_type = isset($image_type_aux[1]) ? $image_type_aux[1] : 'png';
        
        // Decode base64 string to binary image data
        $image_base64 = base64_decode($image_parts[1]);
        
        // Generate unique filename
        $fileName = 'avatar_' . $userId . '_' . time() . '.' . $image_type;
        $targetFile = $uploadDir . $fileName;
        
        // Save the image file to server
        if (file_put_contents($targetFile, $image_base64)) {
            // Update avatar path in database
            $stmt = $_db->prepare("UPDATE user SET avatar_path = ? WHERE id = ?");
            $stmt->execute([$targetFile, $userId]);
            
            // Update avatar in session
            $_SESSION['user']['avatar_path'] = $targetFile; // Update the user array specifically
            $_SESSION['avatar'] = $targetFile; // Keep this if other parts of your app use it
            $uploadSuccess = "Avatar captured and uploaded successfully!";
        }
    }
}

// ===================================
// FETCH USER DATA
// ===================================
// Retrieve current user's information from database
// Join with members table to get points and tier info if they exist
$stmt = $_db->prepare("SELECT u.*, m.points as member_points, m.tier 
                       FROM user u 
                       LEFT JOIN members m ON u.id = m.user_id 
                       WHERE u.id = ?");
$stmt->execute([$_SESSION['user']['id']]);
$user = $stmt->fetch();

// Include header
include '../header.php';
?>

<body>
    <div class="profile-container">
        <a href="../index.php" class="btn-back-home">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
        <div class="profile-header">
            <div class="avatar-section">
                <?php 
                // Fix avatar path - avatars are stored in /user subfolder
                $avatarExists = false;
                $avatarWebPath = '';
                if (!empty($user['avatar_path'])) {
                    // Build absolute file path (check in current /user directory)
                    $avatarFilePath = __DIR__ . '/' . ltrim($user['avatar_path'], '/');
                    $avatarExists = file_exists($avatarFilePath);
                    if ($avatarExists) {
                        // Web path should point to /user/uploads/...
                        $avatarWebPath = '/user/' . ltrim($user['avatar_path'], '/');
                    }
                }
                ?>
                <?php if ($avatarExists): ?>
                    <img src="<?php echo htmlspecialchars($avatarWebPath); ?>" alt="User Avatar" class="profile-avatar-img">
                <?php else: ?>
                    <img src="../image/defaultAvatar.jpg" alt="Default Avatar" class="profile-avatar-default">
                <?php endif; ?>
                
                <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                
                <?php if(is_member() && isset($user['tier'])): ?>
                    <div style="margin-top: 5px; margin-bottom: 15px;">
                        <span class="tier-badge tier-<?= strtolower($user['tier']) ?>">
                            <?= htmlspecialchars($user['tier']) ?> Member
                        </span>
                    </div>
                <?php endif; ?>
                
                <?php if(is_member()): ?>
                <p class="profile-points-label">
                    Points: <strong><?= number_format($user['member_points'] ?? 0) ?></strong>
                </p>
                <?php endif; ?>

            </div>

                <div class="upload-options">
                    <button type="button" class="upload-option-btn" onclick="document.getElementById('file-upload-section').style.display='block'; document.getElementById('avatar').click();">
                        <i class="fas fa-folder-open"></i> Upload from Computer
                    </button>
                    <button type="button" class="upload-option-btn" onclick="openWebcamModal()">
                        <i class="fas fa-camera"></i> Use Webcam
                    </button>
                </div>
                
                <div id="file-upload-section" style="display: none;">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="file" id="avatar" name="avatar" accept="image/*" required onchange="this.form.submit()" style="display:none;">
                    </form>
                </div>
            </div>

            <div class="profile-details-section">
                <h2 style="margin-top:0;">My Profile</h2>
                
                <?php if (isset($profileSuccessFromRedirect)): ?>
                    <div class="message success"><?php echo $profileSuccessFromRedirect; ?></div>
                <?php endif; ?>
                
                <?php if (isset($profileSuccess)): ?>
                    <div class="message success"><?php echo $profileSuccess; ?></div>
                <?php endif; ?>
                
                <?php if (isset($profileError)): ?>
                    <div class="message error"><?php echo $profileError; ?></div>
                <?php endif; ?>
                
                <?php if (isset($uploadSuccess)): ?>
                    <div class="message success"><?php echo $uploadSuccess; ?></div>
                <?php endif; ?>
                
                <?php if (isset($uploadError)): ?>
                    <div class="message error"><?php echo $uploadError; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly class="input-readonly">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly class="input-readonly">
                            <p class="email-helper-text">To change email, use the button below</p>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Format: 010-1234567" pattern="\d{3}-\d{7}" title="Please use format: XXX-XXXXXXX" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Please select</option>
                                <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo ($user['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="birthdate">Birthdate *</label>
                            <?php
                            // Set default to 18 years ago (Jan 1) if user has no birthdate
                            $default_birthdate = !empty($user['birthdate']) ? $user['birthdate'] : (date('Y') - 18) . '-01-01';
                            ?>
                            <input type="date" id="birthdate" name="birthdate" 
                                   value="<?php echo htmlspecialchars($default_birthdate); ?>" 
                                   max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>" 
                                   required>
                        </div>
                        
                        <?php if(is_member()): ?>
                        <div class="form-group">
                            <label>Member Points</label>
                            <div class="points-display-container">
                                <input type="text" value="<?php echo htmlspecialchars($user['member_points'] ?? '0'); ?> PTS" disabled class="points-input-readonly">
                                <a href="point_history.php" class="btn-secondary btn-history">
                                    <i class="fas fa-history"></i> History
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <p><strong>Registration Date:</strong> <?php echo htmlspecialchars($user['created_at'] ?? 'N/A'); ?></p>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <a href="my_addresses.php" class="btn-my-address">
                            <i class="fas fa-map-marker-alt"></i> My Addresses
                        </a>
                        <p class="address-helper-text">
                            Manage your delivery addresses
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn-primary">Save Changes</button>
                        <a href="change_password.php" class="btn-secondary btn-change-password">Change Password</a>
                        <a href="change_email.php" class="btn-secondary btn-change-email">
                            <i class="fas fa-envelope"></i> Change Email
                        </a>
                        <a href="../logout.php" class="btn-logout btn-profile-logout">Logout</a>
                    </div>
                </form>
            </div>
        </div>

    </div>
    
    <div id="passwordModal" class="password-modal" style="display:none;"
        data-auto-open="<?= (isset($passwordError) || isset($passwordSuccess) || isset($passwordInfo)) ? 'true' : 'false' ?>"
        data-auto-close="<?= isset($passwordSuccess) ? 'true' : 'false' ?>">  

        <div class="form-container" style="position: relative; max-width: 450px; margin: auto;">
            <button type="button" onclick="closePasswordModal()" class="modal-close-btn">&times;</button>
            
            <h1 class="form-title">Change Password</h1>
            <p class="form-subtitle">Update your account password</p>
            
            <?php if (isset($passwordError)): ?>
                <div class="error-message" id="passwordError"><?php echo $passwordError; ?></div>
            <?php endif; ?>
            
            <?php if (isset($passwordInfo)): ?>
                <div style="background-color: #d1ecf1; color: #0c5460; padding: 12px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #bee5eb;" id="passwordInfo"><?php echo $passwordInfo; ?></div>
            <?php endif; ?>
            
            <?php if (isset($passwordSuccess)): ?>
                <div style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb;" id="passwordSuccess"><?php echo $passwordSuccess; ?></div>
            <?php endif; ?>
            
            <?php if (!isset($_SESSION['show_password_otp'])): ?>
                <form method="POST" action="" id="passwordForm">
                    <label class="form-label">Current Password</label>
                    <div style="position: relative;">
                        <input type="password" id="current_password" name="current_password" class="input-field input-with-icon" placeholder="Enter current password" required autocomplete="current-password">
                        <button type="button" onclick="togglePasswordVisibility('current_password', 'currentPasswordIcon')" class="btn-password-toggle">
                            <i id="currentPasswordIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <label class="form-label">New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="new_password" name="new_password" class="input-field input-with-icon" placeholder="Enter new password (min 8 characters)" minlength="8" required autocomplete="new-password" data-form-type="other">
                        <button type="button" onclick="togglePasswordVisibility('new_password', 'newPasswordIcon')" class="btn-password-toggle">
                            <i id="newPasswordIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">Must contain at least one letter and one number</p>
                    
                    <label class="form-label">Confirm New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="confirm_password" name="confirm_password" class="input-field input-with-icon" placeholder="Re-enter new password" required autocomplete="new-password" data-form-type="other">
                        <button type="button" onclick="togglePasswordVisibility('confirm_password', 'confirmPasswordIcon')" class="btn-password-toggle">
                            <i id="confirmPasswordIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <button type="submit" name="request_password_otp" class="btn-submit">Send OTP</button>
                    
                    <p class="form-link-bottom">
                        <a href="forgot_password.php">Forgot your current password?</a>
                    </p>
                </form>
            <?php else: ?>
                <form method="POST" action="" id="passwordOtpForm">
                    <label class="form-label">Enter OTP Code</label>
                    <input type="text" name="password_otp" class="input-field" placeholder="Enter 6-digit code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">Check your email for the verification code</p>
                    
                    <button type="submit" name="verify_password_otp" class="btn-submit">Verify & Change Password</button>
                    
                    <button type="button" onclick="window.location.reload();" style="width: 100%; padding: 12px; margin-top: 10px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer;">Request New OTP</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <div id="emailModal" class="password-modal" style="display:none;"
        data-auto-open="<?= (isset($emailError) || isset($emailSuccess) || isset($emailInfo)) ? 'true' : 'false' ?>"
        data-auto-close="<?= isset($emailSuccess) ? 'true' : 'false' ?>">
            <div class="form-container" style="position: relative; max-width: 450px; margin: auto;">
            <button type="button" onclick="closeEmailModal()" class="modal-close-btn">&times;</button>
            
            <h1 class="form-title"><i class="fas fa-envelope"></i> Change Email Address</h1>
            <p class="form-subtitle">Update your account email</p>
            
            <div style="background: #f0f0f0; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                <strong style="color: #333;">Current Email:</strong>
                <span style="color: #007bff; display: block; margin-top: 5px;"><?= htmlspecialchars($user['email']) ?></span>
            </div>
            
            <?php if (isset($emailError)): ?>
                <div class="error-message" id="emailError"><?php echo $emailError; ?></div>
            <?php endif; ?>
            
            <?php if (isset($emailInfo)): ?>
                <div style="background-color: #d1ecf1; color: #0c5460; padding: 12px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #bee5eb;" id="emailInfo"><?php echo $emailInfo; ?></div>
            <?php endif; ?>
            
            <?php if (isset($emailSuccess)): ?>
                <div style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb;" id="emailSuccess"><?php echo $emailSuccess; ?></div>
            <?php endif; ?>
            
            <?php if (!isset($_SESSION['show_email_otp'])): ?>
                <form method="POST" action="" id="emailForm">
                    <label class="form-label">Current Password</label>
                    <div style="position: relative;">
                        <input type="password" id="current_password_email" name="current_password_email" class="input-field input-with-icon" placeholder="Enter your current password" required autocomplete="current-password">
                        <button type="button" onclick="togglePasswordVisibility('current_password_email', 'currentPasswordEmailIcon')" class="btn-password-toggle">
                            <i id="currentPasswordEmailIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <label class="form-label">New Email Address</label>
                    <input type="email" id="new_email" name="new_email" class="input-field" placeholder="Enter new email address" required>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">OTP will be sent to this new email address for verification</p>
                    
                    <button type="submit" name="request_email_otp" class="btn-submit">Send OTP to New Email</button>
                </form>
            <?php else: ?>
                <form method="POST" action="" id="emailOtpForm">
                    <label class="form-label">Enter OTP Code</label>
                    <input type="text" name="email_otp" class="input-field" placeholder="Enter 6-digit code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">Check your new email (<?= htmlspecialchars($_SESSION['email_change_data']['new_email'] ?? '') ?>) for the verification code</p>
                    
                    <button type="submit" name="verify_email_otp" class="btn-submit">Verify & Change Email</button>
                    
                    <button type="button" onclick="window.location.reload();" style="width: 100%; padding: 12px; margin-top: 10px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer;">Request New OTP</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../js/user.js"></script>

<?php include '../footer.php'; ?>