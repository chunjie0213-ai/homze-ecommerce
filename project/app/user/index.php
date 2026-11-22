<?php
// /user/index.php
// Redirect to profile or login page
require_once '../base.php';

if (isset($_SESSION['user'])) {
    redirect('profile.php');
} else {
    redirect('../login.php');
}
