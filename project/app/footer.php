<footer>
    <div class="footer-main">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <a href="/index.php" class="logo-footer"><img src="/image/logo.png" alt="HomeZ"></a>
                    <p>
                        <a href="/location.php" style="color: inherit; text-decoration: none;"
                           onmouseover="this.style.textDecoration='underline'" 
                           onmouseout="this.style.textDecoration='none'">
                            18, Jln Anggerik Mokara 31/59, Kota Kemuning, 40460 Shah Alam, Selangor, M'sia.
                        </a>
                    </p>
                    <p>03 - 9212 4848</p>
                    <p>webtesting399@gmail.com</p>
                    <br>
                    <p><strong>OPENING TIME</strong><br>
                    Outlet : Monday - Sunday : 10:00AM - 9:00PM<br>
                    Office : Monday - Friday : 9:30AM - 6:30PM</p>
                </div>

                <div class="footer-col">
                    <h3>My Account</h3>
                    <ul>
                        <li><a href="/user/profile.php">My Account</a></li>
                        <li><a href="/order/history.php">Order History</a></li>
                        <li><a href="/user/wishlist.php">Wish List</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <div class="footer-payment-icons">
                <img src="/image/bankLogo.png" alt="bankLogo">
            </div>
            <div class="footer-copyright">
                Copyright © 2009 - 2025 HOMEZ Sdn Bhd
            </div>
        </div>
    </div>
</footer>

<div id="webcamModal" class="webcam-modal" style="display:none;">
    <div class="webcam-modal-content">
        <span class="webcam-close" onclick="closeWebcamModal()">&times;</span>
        
        <h3>Take Photo with Webcam</h3>
        
        <div class="webcam-container">
            <div class="webcam-preview">
                <h4>Live Preview</h4>
                <div id="my_camera"></div>
            </div>
            <div class="webcam-result">
                <h4>Captured Photo</h4>
                <div id="results">
                    <p style="color: #999;">Your captured photo will appear here...</p>
                </div>
            </div>
        
        </div>
        
        <div class="webcam-buttons">
            <button type="button" class="webcam-btn webcam-btn-capture" onclick="take_snapshot()">
                <i class="fas fa-camera"></i> Take Snapshot
            </button>
            <button type="button" class="webcam-btn webcam-btn-submit" id="submitWebcamBtn" onclick="submitWebcamPhoto()" disabled>
                <i class="fas fa-check"></i> Use This Photo
            </button>
        </div>
        
        <form id="webcamForm" method="POST" action="" style="display: none;">
            <input type="hidden" name="webcam_image" id="webcam_image_data">
        </form>
    </div>
</div>

<button id="global-chat-btn" onclick="toggleChat()">
    <i class="fas fa-comment-dots"></i>
    
    <span id="chat-badge" class="chat-notification-badge">1</span>
</button>

<div id="chat-box">
    <div class="chat-header">
        <span><i class="fas fa-headset"></i> Customer Support</span>
        
        <div class="chat-header-controls">

            <span onclick="toggleMaximize()" class="chat-header-icon" title="Maximize/Minimize">
                <i class="fas fa-expand" id="maximize-icon"></i>
            </span>

            <span onclick="toggleChat()" class="chat-header-icon" title="Close" style="font-size: 1.4em;">&times;</span>
        </div>
    </div>
    
    <div id="chat-messages"></div>
    
    <div class="chat-input-area">
        <input type="text" id="chat-input" placeholder="Type your message..." onkeypress="handleEnter(event)">
        <button onclick="sendMessage()" id="chat-send-btn"><i class="fas fa-paper-plane"></i></button>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.25/webcam.min.js"></script>
<script src="/js/app.js"></script>
<script src="/js/wishlist.js"></script>
<script src="/js/live-search.js"></script>

</body>
</html>