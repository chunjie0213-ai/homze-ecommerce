<?php
require_once 'base.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Location - HomeZ</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="location-container">
        <div class="location-header">
            <h1>Visit Our Store</h1>
            <p>Find us at our location - We're here to serve you!</p>
        </div>
        
        <div class="map-wrapper">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3984.146627525634!2d101.53326131475704!3d3.055405997775269!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31cc4d0922b1a13b%3A0x6c5f6e80650500!2s18%2C%20Jalan%20Anggerik%20Mokara%2031%2F59%2C%20Kota%20Kemuning%2C%2040460%20Shah%20Alam%2C%20Selangor!5e0!3m2!1sen!2smy!4v1625000000000!5m2!1sen!2smy" 
                allowfullscreen="" 
                loading="lazy" 
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
        
        <div class="location-details">
            <div class="detail-card">
                <i class="fas fa-map-marker-alt"></i>
                <h3>Address</h3>
                <p>18, Jln Anggerik Mokara 31/59<br>
                Kota Kemuning<br>
                40460 Shah Alam, Selangor<br>
                Malaysia</p>
            </div>
            
            <div class="detail-card">
                <i class="fas fa-phone"></i>
                <h3>Contact</h3>
                <p>Phone: 03 - 9212 4848<br>
                Email: webtesting399@gmail.com</p>
            </div>
            
            <div class="detail-card">
                <i class="fas fa-clock"></i>
                <h3>Opening Hours</h3>
                <p><strong>Outlet:</strong><br>
                Monday - Sunday<br>
                10:00 AM - 9:00 PM</p>
                <p style="margin-top: 10px;"><strong>Office:</strong><br>
                Monday - Friday<br>
                9:30 AM - 6:30 PM</p>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>