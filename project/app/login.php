<?php 
require 'base.php'; 

// 1. If already logged in as User, redirect to Home
if (current_user() && $_SESSION['usertype'] == 'user') {
    redirect('index.php');
}

// Configuration for Lockout
$max_attempts = 3; 
$lockout_time = 300; // 5 minutes in seconds
$global_error = ""; 
$email_value = ""; // To repopulate form on error

if (is_post()) {
    $email = post('email');
    $password = post('password');
    $email_value = $email; // Keep email in input field

    // 2. Fetch User
    $stmt = $_db->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // --- LOCKOUT LOGIC START ---
        $failed_attempts = $user['failed_attempts'];
        $last_failed = $user['last_failed_attempt'];
        $current_time = time();

        if ($failed_attempts >= $max_attempts && $last_failed !== NULL) {
            $time_since_last_fail = $current_time - $last_failed;
            
            if ($time_since_last_fail < $lockout_time) {
                // Still Locked
                $remaining = $lockout_time - $time_since_last_fail;
                $minutes = floor($remaining / 60);
                $seconds = $remaining % 60;
                $global_error = "Account locked. Please try again in $minutes minutes and $seconds seconds.";
            } else {
                // Time passed -> Auto Unlock
                $stmt = $_db->prepare("UPDATE user SET failed_attempts = 0, last_failed_attempt = NULL WHERE email = ?");
                $stmt->execute([$email]);
                
                // Update local variables to allow login check immediately
                $failed_attempts = 0;
            }
        }
        // --- LOCKOUT LOGIC END ---

        // 3. Password Verification (Only if not locked)
        if (empty($global_error)) {
            
            if (sha1($password) === $user['password']) { 
                
                // Check Role
                if ($user['usertype'] == 'user') {
                    
                    // A. Reset Failure Counter (Success!)
                    $stmt = $_db->prepare("UPDATE user SET failed_attempts = 0, last_failed_attempt = NULL WHERE id = ?");
                    $stmt->execute([$user['id']]);

                    // B. Login User (Set Session)
                    login_user($user);

                    // C. Remember Me Logic
                    if (post('remember_me')) {
                        setcookie('saved_email', $email, time() + (86400 * 30), "/");
                        setcookie('remember_user_id', $user['id'], time() + (86400 * 30), "/");
                    } else {
                        // Clear cookies if unchecked
                        if (isset($_COOKIE['saved_email'])) setcookie('saved_email', '', time() - 3600, '/');
                        if (isset($_COOKIE['remember_user_id'])) setcookie('remember_user_id', '', time() - 3600, '/');
                    }

                    // D. Cart Merging Logic
                    // Check if they are a "Member" vs standard User
                    $stm = $_db->prepare("SELECT id FROM members WHERE user_id = ?");
                    $stm->execute([$user['id']]);
                    $is_member = $stm->fetch();

                    try {
                        $_db->beginTransaction();

                        // If NOT a member, clear existing DB cart 
                        if (!$is_member) {
                            $clear_stm = $_db->prepare("DELETE FROM cart WHERE user_id = ?");
                            $clear_stm->execute([$user['id']]);
                        }

                        // Move Session Cart to Database
                        if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
                            $insert_stm = $_db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?");
                            foreach ($_SESSION['cart'] as $pid => $qty) {
                                $insert_stm->execute([$user['id'], $pid, $qty, $qty]);
                            }
                            unset($_SESSION['cart']); // Clear session cart
                        }
                        $_db->commit();
                    } catch (Exception $e) {
                        $_db->rollBack();
                    }

                    // E. Redirect
                    redirect('index.php');

                } else {
                    $global_error = "This is an Admin account. Please use the Admin Login page.";
                }
            } else {
                // --- WRONG PASSWORD ---
                $new_attempts = $failed_attempts + 1;
                $stmt = $_db->prepare("UPDATE user SET failed_attempts = ?, last_failed_attempt = ? WHERE id = ?");
                $stmt->execute([$new_attempts, $current_time, $user['id']]);

                if ($new_attempts >= $max_attempts) {
                     $global_error = "Account locked. Please try again in 5 minutes.";
                } else {
                     $global_error = "Invalid email or password. Attempts left: " . ($max_attempts - $new_attempts);
                }
            }
        }
    } else {
        // --- USER NOT FOUND ---
        $global_error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Login</title>
    <link rel="stylesheet" href="css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="form-page-body"> 

    <div class="form-container"> 

        <h1 class="form-title">User Login</h1>
        
        <p class="form-subtitle">Welcome back!</p>

        <?php if($global_error): ?>
            <div class="error-message"><?= $global_error ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <label class="form-label">Email Address</label>
            
            <input type="email" name="email" class="input-field" placeholder="Email Address" 
                   value="<?= isset($_COOKIE['saved_email']) ? htmlspecialchars($_COOKIE['saved_email']) : '' ?>" 
                   autocomplete="<?= isset($_COOKIE['saved_email']) ? 'email' : 'off' ?>" required>
            <label class="form-label">Password</label>

            <div class="password-wrapper">
                <input type="password" id="password" name="password" class="input-field" placeholder="Password" 
                       autocomplete="<?= isset($_COOKIE['saved_email']) ? 'current-password' : 'off' ?>" required>
                <i class="fas fa-eye" id="togglePassword"></i>
            </div>

            <div class="remember_me-form">
                <input type="checkbox" name="remember_me" id="remember_me" <?= isset($_COOKIE['saved_email']) ? 'checked' : '' ?>>
                <label for="remember_me">Remember me on this device for 30 days</label>
            </div>

            <a href="user/forgot_password.php" class="form-link-right">Forgot password?</a>
            
            <button type="submit" class="btn-submit">Login</button>
            
            <p class="form-link-bottom">Not a member? <a href="user/register.php">Signup now</a></p>
        </form>
    </div>

    <script src="js/app.js"></script>

</body>
</html>