<?php
require '../base.php';

$token = $_GET["token"] ?? null;

if (!$token) {
    temp('error', 'No token provided.');
    redirect('../login.php');
}

$token_hash = hash("sha256", $token);

// Check Token
$sql = "SELECT * FROM user WHERE reset_token_hash = ?";
$stmt = $_db->prepare($sql);
$stmt->execute([$token_hash]);
$user = $stmt->fetch();

if (!$user) {
    temp('error', 'Invalid token.');
    redirect('../login.php');
}

if (strtotime($user["reset_token_expires_at"]) <= time()) {
    temp('error', 'Token expired.');
    redirect('forgot_password.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Reset Password</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="form-page-body"> 

    <div class="form-container"> 
        <h1 class="form-title">Reset Password</h1>

        <p class="form-subtitle">Please enter your new password.</p>

        <?php if (isset($_SESSION['temp'])): ?>
            
            <script>
                // Display flash message as alert
                alert(<?= json_encode($_SESSION['temp']['message']) ?>);
            </script>

            <?php unset($_SESSION['temp']); ?>
        <?php endif; ?>

        <form method="post" action="process_reset_password.php">

            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <label class="form-label">New Password</label>

            <div class="password-wrapper">
                <input type="password" id="password_new" name="password" class="input-field" placeholder="New Password" required>
                <i class="fas fa-eye" id="toggleNewPassword"></i>
            </div>

            <label class="form-label">Repeat Password</label>

            <div class="password-wrapper">
                <input type="password" id="password_repeat" name="password_confirmation" class="input-field" placeholder="Repeat Password" required>
                <i class="fas fa-eye" id="toggleRepeatPassword"></i>
            </div>

            <button type="submit" class="btn-submit">Reset Password</button>
            
        </form>
    </div>
    
    <script src="../js/app.js"></script> 
    
</body>
</html>