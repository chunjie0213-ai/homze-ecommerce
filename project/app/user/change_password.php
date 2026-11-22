<?php
require '../base.php';

// ===================================
// AUTHENTICATION CHECK
// ===================================
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION['user']['id'];

// ===================================
// HANDLE PASSWORD CHANGE - REQUEST OTP
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_password_otp'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validation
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
            $passwordError = "Invalid current password.";
        } else {
            // Check if new password is same as current password
            $isSamePassword = (sha1($newPassword) === $user['password']);
            
            if ($isSamePassword) {
                $passwordError = "New password cannot be the same as your current password.";
            } else {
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
                    $passwordInfo = "OTP has been sent to " . $user['email'] . ". Please check your inbox.";
                    $_SESSION['show_password_otp'] = true;
                } else {
                    $passwordError = "Failed to send OTP: " . $result;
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
                unset($_SESSION['password_change_data']);
                unset($_SESSION['show_password_otp']);
                // Redirect to profile with success message
                $_SESSION['profile_success'] = "Password changed successfully!";
                header("Location: profile.php");
                exit();
            } else {
                $passwordError = "Failed to update password in database. Please try again.";
            }
        } catch (Exception $e) {
            $passwordError = "Database error: " . $e->getMessage();
        }
    }
}

// Get user info
$stmt = $_db->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="form-page-body">
    <div class="form-container form-container-wide">
        <h1 class="form-title">Change Password</h1>
        <p class="form-subtitle">Update your account password</p>
        
        <?php if (isset($passwordError)): ?>
            <div class="error-message"><?php echo $passwordError; ?></div>
        <?php endif; ?>
        
        <?php if (isset($passwordInfo)): ?>
            <div class="alert-info"><?php echo $passwordInfo; ?></div>
        <?php endif; ?>
        
        <?php if (!isset($_SESSION['show_password_otp'])): ?>
            <form method="POST" action="">
                <label class="form-label">Current Password</label>
                <div class="password-wrapper">
                    <input type="password" id="current_password" name="current_password" class="input-field" placeholder="Enter current password" required autocomplete="current-password">
                    <i class="fas fa-eye" id="currentPasswordIcon" onclick="togglePasswordVisibility('current_password', 'currentPasswordIcon')"></i>
                </div>
                
                <label class="form-label">New Password</label>
                <div class="password-wrapper">
                    <input type="password" id="new_password" name="new_password" class="input-field" placeholder="Enter new password (min 8 characters)" minlength="8" required autocomplete="new-password">
                    <i class="fas fa-eye" id="newPasswordIcon" onclick="togglePasswordVisibility('new_password', 'newPasswordIcon')"></i>
                </div>
                <p class="form-help-text">Must contain at least one letter and one number</p>
                
                <label class="form-label">Confirm New Password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" class="input-field" placeholder="Re-enter new password" required autocomplete="new-password">
                    <i class="fas fa-eye" id="confirmPasswordIcon" onclick="togglePasswordVisibility('confirm_password', 'confirmPasswordIcon')"></i>
                </div>
                
                <button type="submit" name="request_password_otp" class="btn-submit">Send OTP</button>
                
                <p class="form-link-bottom">
                    <a href="forgot_password.php">Forgot your current password?</a>
                </p>
                
                <p class="form-link-bottom">
                    <a href="profile.php">Back to Profile</a>
                </p>
            </form>

        <?php else: ?>
            <form method="POST" action="">
                <label class="form-label">Enter OTP Code</label>
                <input type="text" name="password_otp" class="input-field" placeholder="Enter 6-digit code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                <p class="form-help-text">Check your email for the verification code</p>
                
                <button type="submit" name="verify_password_otp" class="btn-submit">Verify & Change Password</button>
                
                <button type="button" onclick="window.location.reload();" class="btn-submit btn-secondary-gray">Request New OTP</button>
                
                <p class="form-link-bottom">
                    <a href="profile.php">Back to Profile</a>
                </p>
            </form>
            
        <?php endif; ?>
    </div>
    
    <script src="../js/user.js"></script>
</body>
</html>