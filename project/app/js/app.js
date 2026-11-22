// Wait for the page to load
document.addEventListener("DOMContentLoaded", function () {

    // Get the button and the menu
    var toggleButton = document.getElementById("user-menu-toggle");
    var menuContent = document.getElementById("user-menu-content");

    // Listen for a click on the icon
    // Check if toggleButton exists before adding listener
    if (toggleButton) {
        toggleButton.addEventListener("click", function (event) {
            // Stop the link (href="#") from jumping the page
            event.preventDefault();

            // Toggle the "show" class on the menu
            menuContent.classList.toggle("show");
        });
    }

    // Close menu if user clicks outside
    window.addEventListener("click", function (event) {
        // Check if menuContent exists and if the click was *outside* the dropdown
        if (menuContent && toggleButton && !toggleButton.contains(event.target) && !menuContent.contains(event.target)) {
            menuContent.classList.remove("show");
        }
    });
});

/* --- Password Toggle Functionality --- */
document.addEventListener("DOMContentLoaded", function () {

    // Get the first password box on the login/registration page
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            // Switch input type
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // Toggle the "eye" icon (fa-eye vs fa-eye-slash)
            this.classList.toggle('fa-eye-slash');
            this.classList.toggle('fa-eye');
        });
    }

    // Get the second password box on the registration page (Confirm Password).
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const confirmPasswordInput = document.getElementById('confirm_password');

    if (toggleConfirmPassword && confirmPasswordInput) {
        toggleConfirmPassword.addEventListener('click', function () {
            // Switch input type
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);

            // Toggle the "eye" icon (fa-eye vs fa-eye-slash)
            this.classList.toggle('fa-eye-slash');
            this.classList.toggle('fa-eye');
        });
    }

    // 1. New Password Field
    const toggleNewPassword = document.getElementById('toggleNewPassword');
    const newPasswordInput = document.getElementById('password_new');

    if (toggleNewPassword && newPasswordInput) {
        toggleNewPassword.addEventListener('click', function () {
            // Switch input type
            const type = newPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            newPasswordInput.setAttribute('type', type);

            // Toggle the "eye" icon (fa-eye vs fa-eye-slash)
            this.classList.toggle('fa-eye-slash');
            this.classList.toggle('fa-eye');
        });
    }

    const toggleRepeatPassword = document.getElementById('toggleRepeatPassword');
    const RepeatPasswordInput = document.getElementById('password_repeat');

    if (toggleRepeatPassword && RepeatPasswordInput) {
        toggleRepeatPassword.addEventListener('click', function () {
            // Switch input type
            const type = RepeatPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            RepeatPasswordInput.setAttribute('type', type);

            // Toggle the "eye" icon (fa-eye vs fa-eye-slash)
            this.classList.toggle('fa-eye-slash');
            this.classList.toggle('fa-eye');
        });
    }
});
// ====================
// WEBCAM FUNCTIONALITY
// ====================
var webcamActive = false; // Webcam activation status 
var capturedImageData = null; // Store captured photo data 

// Open webcam modal and initialize camera
function openWebcamModal() {
    console.log('openWebcamModal called');
    const modal = document.getElementById('webcamModal');
    if (!modal) {
        console.error('Modal element #webcamModal not found!');
        return;
    }
    console.log('Modal found:', modal);

    // If modal content is missing (somehow stripped), inject fallback template
    if (!modal.querySelector('.webcam-container')) {
        console.warn('webcam modal content missing — injecting template fallback');
        modal.innerHTML = `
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
                        <div id="results"><p style="color:#999;">Your captured photo will appear here...</p></div>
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
                <form id="webcamForm" method="POST" action="" style="display:none;">
                    <input type="hidden" name="webcam_image" id="webcam_image_data">
                </form>
            </div>`;
    }

    // show overlay as flex so content is centered horizontally and pinned near top
    modal.style.cssText = 'display: flex !important; position: fixed; z-index: 999999; left: 0; top: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.8); align-items: flex-start; justify-content: center; padding-top: 30px; overflow-y: auto;';
    console.log('Modal display set to flex, computed style:', window.getComputedStyle(modal).display, 'visibility:', window.getComputedStyle(modal).visibility);
    document.body.style.overflow = 'hidden'; // prevent background scroll

    if (!webcamActive && typeof Webcam !== 'undefined') {
        try {
            Webcam.reset();
            Webcam.set({
                width: 490,
                height: 390,
                image_format: 'jpeg',
                jpeg_quality: 90
            });
            Webcam.attach('#my_camera');
            webcamActive = true;
        } catch (e) {
            console.error('Webcam init error:', e);
            alert('Unable to access webcam: ' + (e && e.message ? e.message : e));
        }
    }
}

// Close webcam modal and stop camera
function closeWebcamModal() {
    const modal = document.getElementById('webcamModal');
    if (modal) modal.style.display = 'none';
    document.body.style.overflow = 'auto';

    if (webcamActive && typeof Webcam !== 'undefined') {
        try { Webcam.reset(); } catch (e) { console.warn('Webcam reset failed', e); }
        webcamActive = false;
    }

    const results = document.getElementById('results');
    if (results) results.innerHTML = '<p style="color: #999;">Your captured photo will appear here...</p>';
    const submitBtn = document.getElementById('submitWebcamBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.style.backgroundColor = '#6c757d';
        submitBtn.style.cursor = 'not-allowed';
    }
    capturedImageData = null;
}

// Capture photo from webcam
function take_snapshot() {
    if (typeof Webcam === 'undefined') {
        console.error('Webcam.snap called but Webcam is undefined');
        alert('Webcam library not loaded. Please refresh the page.');
        return;
    }

    try {
        Webcam.snap(function (data_uri) {
            // Defensive: ensure results element exists
            const resultsEl = document.getElementById('results');
            if (!resultsEl) {
                console.error('No #results element found to show captured image');
                return;
            }

            // Store captured image data (base64 format)
            capturedImageData = data_uri;

            // Small sanity log (length indicates capture success)
            console.log('Captured snapshot, data length:', data_uri ? data_uri.length : 0);

            // Display captured photo on the right side
            resultsEl.innerHTML = '';
            const img = document.createElement('img');
            img.src = data_uri;
            img.alt = 'Captured Photo';
            img.style.maxWidth = '100%';
            img.style.height = 'auto';
            resultsEl.appendChild(img);

            // Enable submit button and update style
            const submitBtn = document.getElementById('submitWebcamBtn');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.style.backgroundColor = '#28a745';
                submitBtn.style.cursor = 'pointer';
            }
        });
    } catch (err) {
        console.error('Error taking snapshot:', err);
        alert('Error taking snapshot: ' + (err && err.message ? err.message : err));
    }
}

// Submit captured photo
function submitWebcamPhoto() {
    if (capturedImageData) {
        // Set image data to hidden input
        document.getElementById('webcam_image_data').value = capturedImageData;

        // Submit form to server
        document.getElementById('webcamForm').submit();
    }
}

// Close modal when clicking outside
// Close modal when clicking outside (only for modal overlay)
document.addEventListener('click', function (e) {
    const modal = document.getElementById('webcamModal');
    if (!modal || modal.style.display === 'none') return;
    if (e.target === modal) closeWebcamModal();
});

let chatInterval;
let isChatOpen = false;

document.addEventListener('DOMContentLoaded', () => {
    // Start Polling
    fetchMessages();
    chatInterval = setInterval(fetchMessages, 3000);
});

// 1. Open/Close Chat Window
function toggleChat() {
    const box = document.getElementById('chat-box');
    
    if (!isChatOpen) {
        // === Open ===
        box.style.display = 'flex';
        isChatOpen = true;
        
        // Mark read immediately on open
        markAsRead();
        
        // Scroll to bottom
        const container = document.getElementById('chat-messages');
        container.scrollTop = container.scrollHeight;
    } else {
        // === Close ===
        box.style.display = 'none';
        isChatOpen = false;
    }
}

// 2. Mark messages as read
function markAsRead() {
    const formData = new FormData();
    formData.append('action', 'mark_read');
    fetch('/user/chat_action.php', { method: 'POST', body: formData })
        .then(() => {
            // Remove badge after marking read
            const badge = document.getElementById('chat-badge');
            if(badge) badge.style.display = 'none';
        });
}

// 3. Send Message
function sendMessage() {
    const input = document.getElementById('chat-input');
    const msg = input.value.trim();
    if (!msg) return;

    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('message', msg);
    input.value = ''; 

    fetch('/user/chat_action.php', { method: 'POST', body: formData }) 
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                fetchMessages(); // Refresh list
            } else if (data.message === 'Please login first') {
                alert('Please login first');
                window.location.href = '/login.php';
            }
        });
}

// 4. Fetch Messages + Control Badge
function fetchMessages() {
    const formData = new FormData();
    formData.append('action', 'fetch');

    fetch('/user/chat_action.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const messages = data.messages || [];
                const container = document.getElementById('chat-messages');
                const badge = document.getElementById('chat-badge');
                
                // === Badge Logic ===
                // Only show badge if window is closed AND unread count > 0
                if (!isChatOpen && data.unread_count > 0) {
                    badge.style.display = 'flex';
                    badge.innerText = data.unread_count;
                } else {
                    badge.style.display = 'none';
                    // If window is open and there are unread messages, mark them read silently
                    if (isChatOpen && data.unread_count > 0) {
                        markAsRead();
                    }
                }

                // === Render Messages (Prevent Flickering) ===
                const lastMsg = messages.length > 0 ? messages[messages.length - 1] : null;
                const lastMsgSig = lastMsg ? (lastMsg.id + lastMsg.time) : 'empty';
                
                // Use data-signature to determine if DOM update is needed
                if (container.dataset.signature !== lastMsgSig || messages.length !== container.children.length) {
                    container.innerHTML = ''; 
                    messages.forEach(msg => {
                        const div = document.createElement('div');
                        div.className = 'msg ' + (msg.sender === 'user' ? 'user' : 'admin');
                        div.innerHTML = `${msg.message} <span class="msg-time">${msg.time}</span>`;
                        container.appendChild(div);
                    });
                    container.dataset.signature = lastMsgSig;
                    
                    // Auto-scroll to bottom if window is open
                    if (isChatOpen) {
                        container.scrollTop = container.scrollHeight;
                    }
                }
            }
        })
        .catch(err => console.error(err));
}

// Toggle Maximize/Minimize
function toggleMaximize() {
    const box = document.getElementById('chat-box');
    const icon = document.getElementById('maximize-icon');
    box.classList.toggle('expanded');
    if (box.classList.contains('expanded')) {
        icon.classList.remove('fa-expand');
        icon.classList.add('fa-compress');
    } else {
        icon.classList.remove('fa-compress');
        icon.classList.add('fa-expand');
    }
}

function handleEnter(e) { if (e.key === 'Enter') sendMessage(); }
