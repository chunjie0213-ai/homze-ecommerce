<?php
require '../base.php'; 

if (!is_post()) {
    temp('error', 'Invalid request.');
    redirect('forgot_password.php');
}

$email = post('email');
if (!$email) die("Email required.");

// 1. Update Token in DB
$token = bin2hex(random_bytes(16));
$token_hash = hash("sha256", $token);
$expiry = date("Y-m-d H:i:s", time() + 60 * 15); 

$sql = "UPDATE user SET reset_token_hash = ?, reset_token_expires_at = ? WHERE email = ?";
$stmt = $_db->prepare($sql);
$stmt->execute([$token_hash, $expiry, $email]);

// 2. Check if User Exists (Row count > 0)
if ($stmt->rowCount() > 0) {
    
    // Send Email
    $subject = "Password Reset";
    $body = <<<END
    Click <a href="http://localhost:8000/user/reset_password.php?token=$token">here</a> to reset your password.
    END;
    
    $result = send_email($email, $subject, $body);

    if ($result === true) {
        temp('success', 'Message sent, please check your inbox.');
        redirect('forgot_password.php');
    } else {
        temp('error', $result);
        redirect('forgot_password.php');
    }

} else {
    // Ambiguous message for security
    temp('info', 'If an account with that email exists, a password reset link has been sent.');
    redirect('forgot_password.php');
}
?>