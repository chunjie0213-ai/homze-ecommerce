<?php
require '../base.php'; // Include base.php for database connection and helper functions

$message_to_user = ""; 
$show_form = true;     
$secretKey = defined('RECAPTCHA_SECRET_KEY') ? RECAPTCHA_SECRET_KEY : ''; // Configured in config.php

// --- 1. Get Product Info (Compatible with GET and POST) ---
// If submitting form (POST), get from $_POST; if just clicking in (GET), get from URL
$product_id = req('product_id'); 
$prefill_message = "";
$product_name_subject = "";

if ($product_id) {
    $stm = $_db->prepare("SELECT name FROM product WHERE id = ?");
    $stm->execute([$product_id]);
    $prod = $stm->fetch();
    if ($prod) {
        // If it's a fresh page load (GET), auto-fill the enquiry template
        if (!is_post()) {
            $prefill_message = "Hi, I am interested in " . $prod['name'] . ". I would like to know...";
        }
        $product_name_subject = " [" . $prod['name'] . "]";
    }
}
// ------------------------------------------

// --- 2. Handle Form Submission ---
if (is_post()) {
    
    // 2.1 Verify reCAPTCHA
    if (isset($_POST['g-recaptcha-response']) && !empty($_POST['g-recaptcha-response'])) {
        $recaptchaResponse = $_POST['g-recaptcha-response'];
        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => $secretKey,
            'response' => $recaptchaResponse,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        ];
        $options = [
            'http' => [
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data)
            ]
        ];
        $context  = stream_context_create($options);
        $result = file_get_contents($url, false, $context);
        $responseKeys = json_decode($result, true);

        if ($responseKeys["success"]) {
            // 2.2 Get Form Data
            $name = htmlspecialchars(post('your_name'));
            $email = htmlspecialchars(post('email_address'));
            $enquiry_message = htmlspecialchars(post('enquiry_message'));
            
            try {
                // 2.3 Send Email (Using send_email from base.php)
                $subject = "New Enquiry from " . $name . $product_name_subject;
                $body = "<strong>From:</strong> $name ($email)<br><br><strong>Message:</strong><br>" . nl2br($enquiry_message);
                
                // Send to Admin
                $mail_result = send_email("webtesting399@gmail.com", $subject, $body);

                if ($mail_result === true) {
                    
                    
                    // Redirect back to product page (if ID exists) or product list
                    $redirect_url = $product_id ? "../product/product_details.php?id=$product_id" : "../product/product_list.php";
                    
                    temp('success', "Hi $name, your enquiry has been successfully sent!");
                    redirect($redirect_url);

                } else {
                    $message_to_user = "Message could not be sent. Mailer Error: " . $mail_result;
                }

            } catch (Exception $e) {
                $message_to_user = "System Error: " . $e->getMessage();
            }
        } else {
            $message_to_user = "reCAPTCHA verification failed. Please try again.";
        }
    } else {
        $message_to_user = "Please check the 'I'm not a robot' box.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enquiry Form</title>
    
    <link rel="stylesheet" href="../css/app.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    
</head>
<body class="form-page-body"> 

    <div class="form-container"> 
        
        <h1 class="form-title">Have a question?</h1>
        <p class="form-subtitle">Fill in the form below to contact us.</p>

        <?php if(!empty($message_to_user)): ?>
            <div class="error-message"><?php echo $message_to_user; ?></div>
        <?php endif; ?>

        <form action="enquiry.php" method="POST">
            
            <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id ?? '') ?>">
        
            <label for="your_name" class="form-label">Your Name</label>
            <input type="text" id="your_name" name="your_name" class="input-field" placeholder="Your Name" required
                   value="<?= isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']['username']) : '' ?>">
            
            <label for="email_address" class="form-label">E-mail Address</label>
            <input type="email" id="email_address" name="email_address" class="input-field" placeholder="E-mail Address" required
                   value="<?= isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']['email']) : '' ?>">
            
            <label for="enquiry_message" class="form-label">Enquiry</label>

            <textarea id="enquiry_message" name="enquiry_message" class="input-field" placeholder="Your enquiry message..." required><?= htmlspecialchars($prefill_message) ?></textarea>
            
            <div class="g-recaptcha-wrapper">
                <div class="g-recaptcha" 
                     data-sitekey="<?= htmlspecialchars(defined('RECAPTCHA_SITE_KEY') ? RECAPTCHA_SITE_KEY : '') ?>">
                </div>
            </div>
            
            <button type="submit" class="btn-submit">SUBMIT</button>

        </form>
    </div>

</body>
</html>