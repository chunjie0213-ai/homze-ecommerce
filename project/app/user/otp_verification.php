<?php
require '../base.php';

// Security Check
if (!isset($_SESSION['registration_data'])) {
    redirect('register.php');
}

$email_to_verify = htmlspecialchars($_SESSION['registration_data']['email']);
$error_message = ""; 

if (is_post()) {
    $user_otp = trim(post('otp_code'));
    
    // Ensure we have a stored OTP to compare against
    $stored_otp = $_SESSION['registration_data']['otp'] ?? null;

    if ($stored_otp && $user_otp == $stored_otp) {
        // 1. OTP IS CORRECT
        $reg = $_SESSION['registration_data'];
        
        // Insert User
        $sql = "INSERT INTO user (username, email, password, usertype, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $_db->prepare($sql);
        
        if ($stmt->execute([$reg['username'], $reg['email'], $reg['hash'], $reg['usertype']])) {
            
            $new_user_id = $_db->lastInsertId();

            // VOUCHER LOGIC 
            try {
                $new_user_vouchers = ['WELCOME10', 'SAVE20', 'SAVE50'];
                $placeholders = str_repeat('?,', count($new_user_vouchers) - 1) . '?';
                $voucher_stmt = $_db->prepare("
                    SELECT id FROM vouchers 
                    WHERE code IN ($placeholders) 
                    AND (valid_until IS NULL OR valid_until > NOW())
                ");
                $voucher_stmt->execute($new_user_vouchers);
                $available_vouchers = $voucher_stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($available_vouchers as $voucher_id) {
                    $assign_stmt = $_db->prepare("INSERT INTO user_vouchers (user_id, voucher_id, status) VALUES (?, ?, 'active')");
                    $assign_stmt->execute([$new_user_id, $voucher_id]);
                }
            } catch (Exception $e) {
                error_log("Failed to assign vouchers: " . $e->getMessage());
            }

            $_SESSION['setup_user_id'] = $new_user_id;
            unset($_SESSION['registration_data']);
            redirect('profile_setup.php');
        } 
        else {
            $error_message = "Database Error. Please try again.";
        }

    } else {
        $error_message = "Invalid verification code. Please check and try again.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email Verification</title>
    <link rel="stylesheet" href="../css/app.css">
</head>

<body class="form-page-body"> 
    <div class="form-container"> 
        
        <h1 class="form-title">OTP Verification</h1>

        <div class="success-message">
            We've sent a verification code to your email:<br>
            <b><?= $email_to_verify ?></b>
        </div>

        <?php if($error_message): ?>
            
            <div class="error-message"><?= $error_message ?></div>
        
        <?php endif; ?>
        
        <form method="post">
            <label class="form-label">Verification Code</label>

            <input type="text" name="otp_code" class="input-field" placeholder="Enter code" required>

            <button type="submit" class="btn-submit">Submit</button>
        </form>

    </div>

    
</body>
</html>