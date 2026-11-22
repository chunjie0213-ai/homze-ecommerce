<?php
// Copy this file to config.php and fill in your local credentials.
// Never commit config.php with real secrets.

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'homez');

// Stripe Configuration (Test Keys)
define('STRIPE_SECRET_KEY', 'sk_test_your_stripe_secret_key_here');
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_your_stripe_publishable_key_here');

// SMTP Mail Configuration (e.g., Gmail App Password)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@example.com');
define('SMTP_PASS', 'your_smtp_app_password_here');
define('SMTP_FROM_EMAIL', 'your_email@example.com');

// Google reCAPTCHA v2 Configuration
define('RECAPTCHA_SITE_KEY', 'your_recaptcha_site_key_here');
define('RECAPTCHA_SECRET_KEY', 'your_recaptcha_secret_key_here');
