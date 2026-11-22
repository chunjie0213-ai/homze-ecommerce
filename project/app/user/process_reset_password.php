<?php
require '../base.php';

$token = post("token");

if (!$token) {
    temp('error', 'Invalid request.');
    redirect('../login.php');
}

$token_hash = hash("sha256", $token);

$sql = "SELECT * FROM user WHERE reset_token_hash = ?";
$stmt = $_db->prepare($sql);
$stmt->execute([$token_hash]);
$user = $stmt->fetch();

if (!$user) {
    temp('error', 'Invalid token.');
    redirect('../login.php');
}

if (strtotime($user["reset_token_expires_at"]) <= time()) {
    temp('error', 'Token has expired.');
    redirect('forgot_password.php');
}

// --- Password Validation ---
$password = post("password");
$confirm  = post("password_confirmation");

if (strlen($password) < 8) {
    temp('error', 'Password must be at least 8 characters.');
    redirect("reset_password.php?token=" . urlencode($token));
}
if (!preg_match("/[a-z]/i", $password)) {
    temp('error', 'Password must contain at least one letter.');
    redirect("reset_password.php?token=" . urlencode($token));
}
if (!preg_match("/[0-9]/", $password)) {
    temp('error', 'Password must contain at least one number.');
    redirect("reset_password.php?token=" . urlencode($token));
}
if ($password !== $confirm) {
    temp('error', 'Passwords do not match.');
    redirect("reset_password.php?token=" . urlencode($token));
}

// Check if new password is same as old password
if (SHA1($password) === $user['password']) {
    temp('error', 'New password cannot be the same as your old password.');
    redirect("reset_password.php?token=" . urlencode($token));
}

$password_hash = SHA1($password);

// --- Update DB ---
$sql = "UPDATE user SET password = ?, reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = ?";
$stmt = $_db->prepare($sql);
$stmt->execute([$password_hash, $user["id"]]);

temp('success', 'Password updated. You can now login.');
redirect('../login.php');
?>