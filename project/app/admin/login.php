<?php 
require '../base.php'; 

//  Admin Secret URL Access
// =================================================================
// Required URL: http://localhost:8000/admin/login.php?secret=123456
// =================================================================

$secret_key = "123456"; 

// Demo admin accounts are seeded in database/homez.sql

if (!isset($_GET['secret']) || $_GET['secret'] !== $secret_key) {
    header('Location: ../login.php');
    exit;
}

if (current_user()) {
    $admin_roles = ['super_admin', 'admin', 'product_admin'];
    if (in_array($_SESSION['usertype'] ?? '', $admin_roles)) {
        if ($_SESSION['usertype'] === 'product_admin') {
            redirect('admin_product_dashboard.php');
        } else {
            redirect('admin_dashboard.php');
        }
    }
}

$global_error = "";

if (is_post()) {
    $email = post('email');
    $password = post('password');

    $stmt = $_db->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && sha1($password) === $user['password']) {
        $admin_roles = ['super_admin', 'admin', 'product_admin'];
        
        if (in_array($user['usertype'], $admin_roles)) {
            login_user($user);

            if (post('remember_me')) {
                setcookie('saved_email', $email, time() + (86400 * 30), "/");
                setcookie('remember_admin_id', $user['id'], time() + (86400 * 30), "/");
            } else {
                if (isset($_COOKIE['saved_email'])) {
                    setcookie('saved_email', '', time() - 3600, '/');
                }
                if (isset($_COOKIE['remember_admin_id'])) {
                    setcookie('remember_admin_id', '', time() - 3600, '/');
                }
            }

            if ($user['usertype'] === 'product_admin') {
                redirect('admin_product_dashboard.php');
            } else {
                redirect('admin_dashboard.php');
            }
            
        } else {
            $global_error = "Access Denied. You are not authorized to access admin panel.";
        }
    } else {
        $global_error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - HomeZ</title>
    <link rel="stylesheet" href="../css/app.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="login-page-body"> 

    <div class="form-container login-form-container"> 
        <div class="admin-secret-notice">
            <i class="fas fa-shield-alt"></i> Admin Access Only - Secret URL Required
        </div>
        
        <h1 class="form-title">Admin Portal</h1>
        <p class="form-subtitle">Restricted Access - HomeZ Administration</p>

        <?php if($global_error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= $global_error ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="email" name="email" class="input-field" placeholder="Admin Email" 
                   value="<?= isset($_COOKIE['saved_email']) ? htmlspecialchars($_COOKIE['saved_email']) : '' ?>" required>

            <div class="password-wrapper">
                <input type="password" id="password" name="password" class="input-field" placeholder="Password" required>
                <i class="fas fa-eye" id="togglePassword"></i>
            </div>

            <div style="text-align: left; margin-bottom: 20px;">
                <input type="checkbox" name="remember_me" id="remember_me" <?= isset($_COOKIE['saved_email']) ? 'checked' : '' ?>>
                <label for="remember_me" style="cursor: pointer;">Remember Me (30 days)</label>
            </div>

            <button type="submit" class="btn-submit" style="width: 100%; justify-content: center;">
                <i class="fas fa-sign-in-alt"></i> Admin Login
            </button>
            
            <p class="form-link-bottom">
                <a href="../index.php"><i class="fas fa-home"></i> Back to Home</a> | 
                <a href="../login.php"><i class="fas fa-user"></i> User Login</a>
            </p>
        </form>
    </div>
    
    <script src="../js/admin.js"></script>
</body>
</html>
