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
// HANDLE EMAIL CHANGE - REQUEST OTP
// ===================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_email_otp'])) {
    $currentPassword = $_POST['current_password_email'];
    $newEmail = trim($_POST['new_email']);
    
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
                
                // Check both SHA1 (old) and bcrypt (new) formats
                $isPasswordCorrect = false;
                if (sha1($currentPassword) === $user['password']) {
                    $isPasswordCorrect = true;
                } elseif (password_verify($currentPassword, $user['password'])) {
                    $isPasswordCorrect = true;
                }
                
                if (!$isPasswordCorrect) {
                    $emailError = "Invalid current password.";
                } else {
                    // Generate OTP
                    $otp = rand(100000, 999999);
                    
                    // Store in session
                    $_SESSION['email_change_data'] = [
                        'user_id' => $userId,
                        'new_email' => $newEmail,
                        'otp' => $otp,
                        'timestamp' => time()
                    ];
                    
                    // Send OTP to current email (from profile)
                    $subject = "Email Change Verification Code";
                    $body = "Your verification code to change your email address to <b>$newEmail</b> is: <b>$otp</b><br><br>This code will expire in 10 minutes.";
                    
                    $result = send_email($current_user['email'], $subject, $body);
                    
                    if ($result === true) {
                        $emailInfo = "OTP has been sent to your current email (" . $current_user['email'] . "). Please check your inbox.";
                        $_SESSION['show_email_otp'] = true;
                    } else {
                        $emailError = "Failed to send OTP: " . $result;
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
            
            unset($_SESSION['email_change_data']);
            unset($_SESSION['show_email_otp']);
            
            // Redirect to profile with success message
            $_SESSION['profile_success'] = "Email address updated successfully!";
            header("Location: profile.php");
            exit();
        } catch (Exception $e) {
            $emailError = "Error updating email: " . $e->getMessage();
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
    <title>Change Email</title>
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="form-page-body">
    <div class="form-container" style="max-width: 500px;">
        <h1 class="form-title"><i class="fas fa-envelope"></i> Change Email Address</h1>
        
        <p class="form-subtitle">Update your account email</p>
        
        <div class="current-email-box">
            <strong class="current-email-label">Current Email:</strong>
            <span class="current-email-value"><?= htmlspecialchars($user['email']) ?></span>
        </div>
        
        <?php if (isset($emailError)): ?>
            <div class="error-message"><?php echo $emailError; ?></div>
        <?php endif; ?>
        
        <?php if (isset($emailInfo)): ?>
            <div class="alert-info"><?php echo $emailInfo; ?></div>
        <?php endif; ?>
        
        <?php if (!isset($_SESSION['show_email_otp'])): ?>
            <form method="POST" action="">
                <label class="form-label">Current Password</label>
                
                <div class="password-wrapper">
                    <input type="password" id="current_password_email" name="current_password_email" class="input-field" placeholder="Enter your current password" required autocomplete="current-password">
                    <i class="fas fa-eye" id="currentPasswordEmailIcon" onclick="togglePasswordVisibility('current_password_email', 'currentPasswordEmailIcon')"></i>
                </div>
                
                <label class="form-label">New Email Address</label>

                <input type="email" id="new_email" name="new_email" class="input-field" placeholder="Enter new email address" required>

                <p class="form-help-text">OTP will be sent to your current email for verification</p>
                
                <button type="submit" name="request_email_otp" class="btn-submit">Send OTP</button>
                
                <p class="form-link-bottom">
                    <a href="profile.php">Back to Profile</a>
                </p>
            </form>

        <?php else: ?>
            <form method="POST" action="">
                <label class="form-label">Enter OTP Code</label>

                <input type="text" name="email_otp" class="input-field" placeholder="Enter 6-digit code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                <p class="form-help-text">Check your current email for the verification code</p>
                
                <button type="submit" name="verify_email_otp" class="btn-submit">Verify & Change Email</button>
                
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