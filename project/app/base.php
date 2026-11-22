<?php
// Function to start a secure session based on user role/path
function start_secure_session() {
    // If a session is already active, close it to switch contexts safely
    if (session_status() !== PHP_SESSION_NONE) {
        session_write_close();
    }

    $current_path = $_SERVER['SCRIPT_NAME'];
    
    // Default Logic: Check if the script is inside the /admin/ folder
    $is_admin_path = strpos($current_path, '/admin/') !== false;
    
    // Explicit Session Source Override
    // Allows admin scripts located in user folders (like /user/) to force admin session context
    if (isset($_GET['session_source']) && $_GET['session_source'] === 'admin') {
        $is_admin_path = true;
    }

    // Set distinctive session names to prevent session bleeding between roles
    if ($is_admin_path) {
        session_name('HOMEZ_ADMIN_SESS');
    } else {
        session_name('HOMEZ_USER_SESS');
    }

    session_start();
}

// Start the session immediately
start_secure_session();

// System Setups & Timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Double check session status (redundancy for safety)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/lib/vendor/autoload.php';

// Include Configuration File
require_once __DIR__ . '/config.php';

// Database Connection (PDO)
$host = DB_HOST;
$user = DB_USER;
$password = DB_PASS;
$dbname = DB_NAME;

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $_db = new PDO($dsn, $user, $password, $options);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Mail Helper (PHPMailer Wrapper)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_email($to, $subject, $message, $from_name = 'HomeZ Online') {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->SMTPAuth   = true;
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $mail->Username   = defined('SMTP_USER') ? SMTP_USER : '';
        $mail->Password   = defined('SMTP_PASS') ? SMTP_PASS : '';

        $from_email = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : $mail->Username;
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return "Email Error: {$mail->ErrorInfo}";
    }
}

// ============================================
// AUTHENTICATION HELPERS
// ============================================

function current_user() {
    return $_SESSION['user'] ?? null;
}

function login_user($user_row) {
    global $_db;
    
    // Set basic user session data
    $_SESSION['user'] = $user_row; 
    $_SESSION['username'] = $user_row['username'];
    $_SESSION['email'] = $user_row['email'];       
    $_SESSION['usertype'] = $user_row['usertype'];
    
    // Check if user is a member AND NOT DELETED (Active)
    if ($user_row['usertype'] == 'user' && empty($user_row['deleted_at'])) {
        $stmt = $_db->prepare("SELECT id, points, tier FROM members WHERE user_id = ?");
        $stmt->execute([$user_row['id']]);
        $member = $stmt->fetch();
        
        if ($member) {
            // User is a member - set member session flags
            $_SESSION['is_member'] = true;
            $_SESSION['member_id'] = $member['id'];
            $_SESSION['member_points'] = $member['points'];
            $_SESSION['member_tier'] = $member['tier'];
            
            // Sync session cart to database for members
            sync_cart_on_login($user_row['id']);
        } else {
            // User is NOT a member
            $_SESSION['is_member'] = false;
            
            // Clear any existing cart in database for non-members
            try {
                $stmt = $_db->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user_row['id']]);
            } catch (Exception $e) {
                // Silent fail
            }
        }
    }
}

function logout_user() {
    global $_db;
    
    // Clear cart for non-members before logout
    if (current_user() && !is_member()) {
        try {
            $stmt = $_db->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([current_user()['id']]);
        } catch (Exception $e) {
            // Silent fail
        }
    }
    
    // Clear session
    session_unset();
    session_destroy();
    
    // Clear remember me cookies
    if (isset($_COOKIE['remember_user_id'])) {
        setcookie('remember_user_id', '', time() - 3600, '/');
    }
    if (isset($_COOKIE['remember_admin_id'])) {
        setcookie('remember_admin_id', '', time() - 3600, '/');
    }
}

function attempt_auto_login() {
    global $_db;
    
    if (current_user()) return;

    // Try user remember me cookie
    if (isset($_COOKIE['remember_user_id'])) {
        $id = $_COOKIE['remember_user_id'];
        $stmt = $_db->prepare("SELECT * FROM user WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user && $user['usertype'] == 'user') {
            login_user($user);
        }
    }
    
    // Try admin remember me cookie
    if (isset($_COOKIE['remember_admin_id'])) {
        $id = $_COOKIE['remember_admin_id'];
        $stmt = $_db->prepare("SELECT * FROM user WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user && $user['usertype'] == 'admin') {
            login_user($user);
        }
    }
}

attempt_auto_login();

// --- SYNC SESSION WITH DATABASE (Handles immediate deactivate/reactivate) ---
if (current_user()) {
    $uid = current_user()['id'];
    
    // 1. Get fresh user data from DB
    $u_stmt = $_db->prepare("SELECT * FROM user WHERE id = ?");
    $u_stmt->execute([$uid]);
    $fresh_user = $u_stmt->fetch();

    if ($fresh_user) {
        // Update user session (in case role/email/status changed)
        $_SESSION['user'] = $fresh_user; 
        
        // 2. Check if they are still a valid member (User type + NOT deleted)
        $is_valid_member = ($fresh_user['usertype'] == 'user' && empty($fresh_user['deleted_at']));
        
        // 3. Get fresh member details
        $m_stmt = $_db->prepare("SELECT id, points, tier FROM members WHERE user_id = ?");
        $m_stmt->execute([$uid]);
        $fresh_member = $m_stmt->fetch();

        // 4. Update Member Session Flags
        if ($is_valid_member && $fresh_member) {
            $_SESSION['is_member'] = true;
            $_SESSION['member_id'] = $fresh_member['id'];
            $_SESSION['member_points'] = $fresh_member['points'];
            $_SESSION['member_tier'] = $fresh_member['tier'];
        } else {
            // If deactivated or deleted, strip member status immediately
            $_SESSION['is_member'] = false;
            unset($_SESSION['member_id']);
            unset($_SESSION['member_points']);
            unset($_SESSION['member_tier']);
        }
    } else {
        // User no longer exists in DB
        logout_user();
    }
}

// ============================================
// MEMBER CHECK FUNCTION
// ============================================
function is_member() {
    // First check session flag (faster)
    if (isset($_SESSION['is_member'])) {
        return $_SESSION['is_member'];
    }
    
    // If not in session, check database
    $user = current_user();
    
    // If user is missing, not a user type, OR IS DELETED/TRASHED, return false
    if (!$user || $user['usertype'] !== 'user' || !empty($user['deleted_at'])) {
        return false;
    }
    
    global $_db;
    $stmt = $_db->prepare("SELECT id FROM members WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $member = $stmt->fetch();
    
    $isMember = $member ? true : false;
    $_SESSION['is_member'] = $isMember;
    
    return $isMember;
}

// ============================================
// REWARD POINTS FUNCTIONS
// ============================================

// Award points to a member
function award_points($user_id, $points, $reason = 'Purchase') {
    global $_db;
    
    try {
        // Check if user is a member
        $stmt = $_db->prepare("SELECT id, points, tier FROM members WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $member = $stmt->fetch();
        
        if (!$member) {
            return false;
        }
        
        // Update points
        $new_points = $member['points'] + $points;
        $stmt = $_db->prepare("UPDATE members SET points = ? WHERE user_id = ?");
        $stmt->execute([$new_points, $user_id]);
        
        // Update tier based on points
        update_member_tier($user_id, $new_points);
        
        // Update session if current user
        if (current_user() && current_user()['id'] == $user_id) {
            $_SESSION['member_points'] = $new_points;
        }
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Deduct points from a member
function deduct_points($user_id, $points) {
    global $_db;
    
    try {
        $stmt = $_db->prepare("SELECT points FROM members WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $member = $stmt->fetch();
        
        if (!$member || $member['points'] < $points) {
            return false;
        }
        
        $new_points = $member['points'] - $points;
        $stmt = $_db->prepare("UPDATE members SET points = ? WHERE user_id = ?");
        $stmt->execute([$new_points, $user_id]);
        
        update_member_tier($user_id, $new_points);
        
        if (current_user() && current_user()['id'] == $user_id) {
            $_SESSION['member_points'] = $new_points;
        }
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Update member tier based on points
function update_member_tier($user_id, $points) {
    global $_db;
    
    $tier = 'Bronze';
    if ($points >= 10000) {
        $tier = 'Platinum';
    } elseif ($points >= 5000) {
        $tier = 'Gold';
    } elseif ($points >= 2000) {
        $tier = 'Silver';
    }
    
    $stmt = $_db->prepare("UPDATE members SET tier = ? WHERE user_id = ?");
    $stmt->execute([$tier, $user_id]);
    
    if (current_user() && current_user()['id'] == $user_id) {
        $_SESSION['member_tier'] = $tier;
    }
}

// Get member info
function get_member_info($user_id) {
    global $_db;
    
    $stmt = $_db->prepare("SELECT * FROM members WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

// ================================================
// CART FUNCTIONS - PERMANENT CART FOR MEMBERS ONLY
// ================================================

// Get cart count for header badge
function get_cart_count() {
    global $_db;
    
    if (!current_user()) {
        // For non-logged in users, check session cart (count unique products)
        return isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
    }
    
    // For all logged in users (both members and non-members), check database
    $stm = $_db->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stm->execute([current_user()['id']]);
    return $stm->fetchColumn() ?: 0;
}

// Sync session cart to database on login (MEMBERS ONLY)
function sync_cart_on_login($user_id) {
    global $_db;
    
    // Only sync if user is a member
    if (!is_member()) {
        return;
    }
    
    // Merge session cart with database cart
    if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
        try {
            $_db->beginTransaction();
            
            $stmt = $_db->prepare("
                INSERT INTO cart (user_id, product_id, quantity) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
            ");
            
            foreach ($_SESSION['cart'] as $product_id => $quantity) {
                $stmt->execute([$user_id, $product_id, $quantity]);
            }
            
            $_db->commit();
            unset($_SESSION['cart']);
        } catch (Exception $e) {
            $_db->rollBack();
        }
    }
}

// ============================================
// GENERAL HELPERS
// ============================================

function is_post() { 
    return $_SERVER['REQUEST_METHOD'] == 'POST'; 
}

function post($key, $value = null) {
    $value = $_POST[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

function get($key, $default = '') {
    $value = $_GET[$key] ?? $default;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

function req($key, $value = null) {
    $value = $_REQUEST[$key] ?? $value;

    if (is_array($value)) {
        array_walk_recursive($value, function(&$item) {
            if (is_string($item)) {
                $item = trim($item);
            }
        });
        return $value;
    }

    return trim((string)$value);
}

function redirect($url = null) {
    $url ??= $_SERVER['REQUEST_URI'];
    header("Location: $url");
    exit();
}

function encode($value) { 
    return htmlentities($value); 
}

function require_login() {
    if (!current_user()) {
        redirect('/login.php');
    }
}

// ============================================
// SIMPLIFIED ADMIN SYSTEM
// ============================================

// Admin role constants
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_PRODUCT_ADMIN', 'product_admin');
define('ROLE_ADMIN', 'admin'); // For backward compatibility

// Check for any type of admin
function require_admin() {
    $user = current_user();
    
    if (basename($_SERVER['PHP_SELF']) === 'login.php') {
        return;
    }
    
    if (!$user || !is_admin()) {
        redirect('/login.php?secret=123456');
    }
}

// Check specific admin role
function require_specific_admin($allowed_roles = []) {
    require_admin(); // First ensure user is an admin
    
    $user = current_user();
    $current_role = $user['usertype'];
    
    // Super admin has access to everything
    if ($current_role === ROLE_SUPER_ADMIN || $current_role === ROLE_ADMIN) {
        return;
    }
    
    // Check if user's role is in allowed roles
    if (!in_array($current_role, $allowed_roles)) {
        // Redirect to appropriate dashboard based on role
        redirect_to_role_dashboard($current_role);
    }
}

// Redirect to appropriate dashboard based on role
function redirect_to_role_dashboard($usertype) {
    // Use path_to_root to handle different directory depths
    $p = isset($GLOBALS['path_to_root']) ? $GLOBALS['path_to_root'] : '.';
    
    // Ensure $p doesn't end with a slash unless it's just a slash
    $p = rtrim($p, '/');

    if ($usertype === ROLE_PRODUCT_ADMIN) {
        redirect("$p/product/admin_p.php");
    } else {
        redirect("$p/admin_dashboard.php");
    }
}

// Check if user is any type of admin
function is_admin() {
    $user = current_user();
    if (!$user) return false;
    
    $admin_roles = [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_PRODUCT_ADMIN];
    return in_array($user['usertype'], $admin_roles);
}

// Check if user is super admin
function is_super_admin() {
    $user = current_user();
    if (!$user) return false;
    
    return $user['usertype'] === ROLE_SUPER_ADMIN || $user['usertype'] === ROLE_ADMIN;
}

// Check if user is product admin
function is_product_admin() {
    $user = current_user();
    if (!$user) return false;
    
    return $user['usertype'] === ROLE_PRODUCT_ADMIN;
}

// Get admin role display name
function get_admin_role_display($usertype) {
    $roles = [
        ROLE_SUPER_ADMIN => 'Super Admin',
        ROLE_PRODUCT_ADMIN => 'Product Manager',
        'user' => 'Customer',
    ];
    
    return $roles[$usertype] ?? 'Unknown';
}

function get_file($key) {
    $f = $_FILES[$key] ?? null;
    
    if ($f && $f['error'] == 0) {
        return (object)$f;
    }

    return null;
}

function save_photo($f, $folder, $width = 200, $height = 200) {
    $photo = uniqid() . '.jpg';
    
    require_once __DIR__ . '/lib/SimpleImage.php';
    $img = new SimpleImage();
    $img->fromFile($f->tmp_name)
        ->thumbnail($width, $height)
        ->toFile("$folder/$photo", 'image/jpeg');

    return $photo;
}

function html_file($key, $accept = '', $attr = '') {
    echo "<input type='file' id='$key' name='$key' accept='$accept' $attr>";
}

function is_money($value) {
    return preg_match('/^\-?\d+(\.\d{1,2})?$/', $value);
}

function html_search($key, $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<input type='search' id='$key' name='$key' value='$value' $attr>";
}

function html_select($key, $items, $default = '- Select One -', $attr = '') {
    $value = encode($GLOBALS[$key] ?? '');
    echo "<select id='$key' name='$key' $attr>";
    if ($default !== null) {
        echo "<option value=''>$default</option>";
    }
    foreach ($items as $id => $text) {
        $state = $id == $value ? 'selected' : '';
        $echo_val = htmlspecialchars($text);
        echo "<option value='$id' $state>$echo_val</option>";
    }
    echo '</select>';
}

function temp($type, $message) {
    $_SESSION['temp'] = [
        'type' => $type,
        'message' => $message
    ];
}

// ============================================
// LOAD CATEGORIES AND TYPES
// ============================================
$temp_cats = $_db->query('SELECT id, name FROM category')->fetchAll(PDO::FETCH_ASSOC);
$_categories = [];
if ($temp_cats) {
    $_categories = array_column($temp_cats, 'name', 'id');
}

$_types = $_db->query('SELECT id, name FROM type')->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// ORDER STATUS HELPER FUNCTIONS
// ============================================
require_once __DIR__ . '/lib/order_status_helper.php';

// Auto-confirm pending orders (runs every 30 seconds per session)
if (session_status() === PHP_SESSION_ACTIVE) {
    if (!isset($_SESSION['last_auto_confirm']) || time() - $_SESSION['last_auto_confirm'] > 30) {
        autoConfirmPendingOrders();
        $_SESSION['last_auto_confirm'] = time();
    }
}
?>