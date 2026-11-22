<?php
require '../base.php'; 

$error_message = ""; 

if (is_post()) {
    $username = post('username');
    $email    = post('email');
    $password = post('password');
    $confirm_password = post('confirm_password');
    $usertype = 'user'; 

    // Validation
    if ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } 
    elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters.";
    } 
    elseif (!preg_match("/[a-z]/i", $password)) {
        $error_message = "Password must contain at least one letter.";
    } 
    elseif (!preg_match("/[0-9]/", $password)) {
        $error_message = "Password must contain at least one number.";
    } 
    else {
        // Check Database
        $stmt = $_db->prepare("SELECT * FROM user WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $row = $stmt->fetch();

        if ($row) {
            if ($row['username'] === $username) {
                $error_message = "Username already exists.";
            } 
            else {
                $error_message = "Email is already registered.";
            }
        } 
        else {
            // Process
            $hashed_password = sha1($password);
            $otp = rand(100000, 999999);

            $_SESSION['registration_data'] = [
                'username' => $username,
                'email'    => $email,
                'hash'     => $hashed_password,
                'usertype' => $usertype,
                'otp'      => $otp
            ];

            $subject = "Your Email Verification Code";
            $body    = "Your verification code is: <b>$otp</b>";
            
            $result = send_email($email, $subject, $body);

            if ($result === true) {
                redirect('otp_verification.php');} 
            else {
                $error_message = $result; 
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Account</title>
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="form-page-body"> 

    <div class="form-container"> 
        <h1 class="form-title">Signup Form</h1>
        
        <p class="form-subtitle">It's quick and easy.</p>

        <?php if($error_message): ?>
            
            <div class="error-message"><?= $error_message ?></div>
        
        <?php endif; ?>

        <form method="post">
            <label class="form-label">Full Name</label>

            <input type="text" name="username" class="input-field" placeholder="Full Name" required>
            
            <label class="form-label">Email Address</label>

            <input type="email" name="email" class="input-field" placeholder="Email Address" required> 

            <label class="form-label">Password</label>

            <div class="password-wrapper">
                <input type="password" id="password" name="password" class="input-field" placeholder="Password" required>
                <i class="fas fa-eye" id="togglePassword"></i>
            </div>
            
            <label class="form-label">Confirm Password</label>

            <div class="password-wrapper">
                <input type="password" id="confirm_password" name="confirm_password" class="input-field" placeholder="Confirm Password" required>
                <i class="fas fa-eye" id="toggleConfirmPassword"></i>
            </div>

            <button type="submit" class="btn-submit">Signup</button>
            
            <p class="form-link-bottom">
                Already a member? <a href="../login.php">Login here</a>
            </p>

        </form>
    </div>

    <script src="../js/app.js"></script>
    
</body>
</html>