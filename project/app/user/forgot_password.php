<?php
require '../base.php';

// Get user email if logged in
$userEmail = '';
if (isset($_SESSION['user']) && isset($_SESSION['user']['email'])) {
    $userEmail = $_SESSION['user']['email'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="../css/app.css">
</head>

<body class="form-page-body"> 

    <div class="form-container"> 

        <h1 class="form-title">Forgot Password</h1>
        <p class="form-subtitle">Enter your email to receive a reset link.</p>

        <?php if (isset($_SESSION['temp'])): ?>
            <script>
                // Display flash message as alert
                alert(<?= json_encode($_SESSION['temp']['message']) ?>);
            </script>
            <?php unset($_SESSION['temp']); ?>
        <?php endif; ?>

        <form action="send_password_reset.php" method="post">
            <label class="form-label">Email Address</label>

            <input type="email" name="email" class="input-field" placeholder="Email Address" 
                   value="<?= htmlspecialchars($userEmail) ?>" required> 
            
            <button type="submit" class="btn-submit">Send Reset Link</button>

            <p class="form-link-bottom">
                Remembered your password? <a href="../login.php">Login here</a>
            </p>
            
        </form>
    </div>
</body>
</html>
