document.addEventListener('DOMContentLoaded', function () {
    initializeAdminFeatures();
    initializeLoginPage();
    initializeChatPage();
    initializePolling();
    initializeImageHandling();
    initializeVoucherValidation();
    initializeCharts();
    initializeAdminUsers();
});

function initializeAdminFeatures() {
    initializeStockButtons();
    initializeImagePreviews(); 
    initializeFormValidation();
    initializeCategoryValidation();
}

function initializeStockButtons() {
    document.querySelectorAll('.stock-btn.plus').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    document.querySelectorAll('.stock-btn.minus').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const form = this.closest('form');
            if (form) {
                form.submit();
            }
        });
    });
}

// Generic Image Preview 
function initializeImagePreviews() {
    const fileInputs = document.querySelectorAll('input[type="file"][accept*="image"]');

    // Only apply this generic listener if it's NOT the product create/edit page which has specific logic
    if (!document.getElementById('imageUpload')) {
        fileInputs.forEach(input => {
            input.addEventListener('change', function (e) {
                const files = e.target.files;
                const previewContainer = this.parentNode.querySelector('.image-preview-container');

                if (!previewContainer) return;

                previewContainer.innerHTML = '';

                Array.from(files).forEach(file => {
                    if (!file.type.match('image.*')) {
                        alert('Please select only image files.');
                        return;
                    }

                    if (file.size > 1 * 1024 * 1024) {
                        alert('Image size must be less than 1MB.');
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        const preview = document.createElement('div');
                        preview.className = 'upload-preview';
                        preview.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" class="remove-preview" onclick="this.parentElement.remove()">×</button>
                        `;
                        previewContainer.appendChild(preview);
                    }
                    reader.readAsDataURL(file);
                });
            });
        });
    }
}

function initializeFormValidation() {
    const priceInputs = document.querySelectorAll('input[name="price"]');

    priceInputs.forEach(input => {
        input.addEventListener('blur', function () {
            validatePriceInput(this);
        });

        input.addEventListener('input', function () {
            validatePriceInput(this);
        });
    });

    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        // Skip if form has specific validation like voucher form
        if (form.id === 'createVoucherForm') return;

        form.addEventListener('submit', function (e) {
            // Check if this is a form that requires generic validation
            if (this.querySelector('input[name="price"]')) {
                if (!validateForm(this)) {
                    e.preventDefault();
                    alert('Please fix the validation errors before submitting.');
                }
            }
        });
    });
}

function validatePriceInput(input) {
    const value = input.value.trim();

    if (value === '') {
        hideValidationError(input);
        return;
    }

    const priceRegex = /^\d+(\.\d{1,2})?$/;

    if (!priceRegex.test(value)) {
        showValidationError(input, 'Invalid price format. Use numbers and up to 2 decimal places (e.g., 10.99)');
        return false;
    }

    const numValue = parseFloat(value);
    if (numValue < 0.01 || numValue > 999999.99) {
        showValidationError(input, 'Price must be between 0.01 and 999999.99');
        return false;
    }

    hideValidationError(input);
    return true;
}

function validateForm(form) {
    let isValid = true;

    const priceInputs = form.querySelectorAll('input[name="price"]');
    priceInputs.forEach(input => {
        if (!validatePriceInput(input)) {
            isValid = false;
        }
    });

    const requiredInputs = form.querySelectorAll('[required]');
    requiredInputs.forEach(input => {
        if (!input.value.trim()) {
            isValid = false;
            showValidationError(input, 'This field is required');
        }
    });

    return isValid;
}

function showValidationError(input, message) {
    hideValidationError(input);

    const error = document.createElement('div');
    error.className = 'validation-error';
    error.textContent = message;

    input.parentNode.appendChild(error);
}

function hideValidationError(input) {
    const existingError = input.parentNode.querySelector('.validation-error');
    if (existingError) {
        existingError.remove();
    }
}

// Quick stock adjustment
function quickStockAdjust(productId, action) {
    const quantity = prompt(`Enter quantity to ${action === 'add' ? 'add' : 'subtract'}:`, '1');

    if (quantity && quantity > 0) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';

        const actionInput = document.createElement('input');
        actionInput.name = 'action';
        actionInput.value = 'adjust_stock';
        form.appendChild(actionInput);

        const productInput = document.createElement('input');
        productInput.name = 'product_id';
        productInput.value = productId;
        form.appendChild(productInput);

        const adjustmentInput = document.createElement('input');
        adjustmentInput.name = 'adjustment';
        adjustmentInput.value = action;
        form.appendChild(adjustmentInput);

        const quantityInput = document.createElement('input');
        quantityInput.name = 'quantity';
        quantityInput.value = quantity;
        form.appendChild(quantityInput);

        document.body.appendChild(form);
        form.submit();
    }
}

// ==========
// Login Page
// ==========
function initializeLoginPage() {
    const togglePass = document.getElementById('togglePassword');
    if (togglePass) {
        togglePass.addEventListener('click', function () {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    }

    const emailField = document.querySelector('input[name="email"]');
    if (emailField && !emailField.value && document.querySelector('.form-page-body')) {
        emailField.focus();
    }
}

// ==========
// Admin Chat
// ==========
let currentUserId = null;
let adminInterval;
let localUnreadCount = 0;

// 1. Load user list 
function loadUsers() {
    const formData = new FormData();
    formData.append('action', 'get_users');
    formData.append('is_admin', 1);

    fetch('/user/chat_action.php?session_source=admin', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            const listContent = document.getElementById('user-list-content');

            // Safety Check: If element doesn't exist (e.g. on other pages), stop here.
            if (!listContent) return;

            listContent.innerHTML = '';
            localUnreadCount = 0;

            if (data.users && data.users.length > 0) {
                data.users.forEach(u => {
                    // Total unread readings
                    if (u.id != currentUserId) {
                        localUnreadCount += parseInt(u.unread_count || 0);
                    }

                    const div = document.createElement('div');
                    div.className = 'user-item' + (u.id == currentUserId ? ' active' : '');

                    let html = `<i class="fas fa-user-circle fa-2x"></i> 
                                <div style="flex:1;">
                                    <strong>${u.username}</strong>`;

                    html += `</div>`;

                    // Unread notifications are marked with a red dot
                    if (u.unread_count > 0 && u.id != currentUserId) {
                        html += `<div style="background:red; color:white; border-radius:10px; padding:2px 8px; font-size:11px; font-weight:bold; margin-left:auto;">${u.unread_count}</div>`;
                    }

                    div.innerHTML = html;
                    div.onclick = () => selectUser(u.id, u.username);
                    listContent.appendChild(div);
                });

                // Update the red dot in the global header
                const headerBadge = document.getElementById('global-nav-badge');
                if (headerBadge) {
                    headerBadge.style.display = localUnreadCount > 0 ? 'block' : 'none';
                    headerBadge.innerText = localUnreadCount;
                }

            } else {
                listContent.innerHTML = '<div style="padding:20px; color:#999; text-align:center;">No users found</div>';
            }
        })
        .catch(err => console.error('Error loading users:', err));
}

// 2. Select user
function selectUser(userId, username) {
    currentUserId = userId;

    // When a user is clicked, immediately send a "Mark as read" request
    const markFd = new FormData();
    markFd.append('action', 'mark_read');
    markFd.append('is_admin', 1);
    markFd.append('target_user_id', userId);
    fetch('/user/chat_action.php?session_source=admin', { method: 'POST', body: markFd })
        .then(() => {

            loadUsers();
        });

    // UI updates
    document.getElementById('target-user-id').value = userId;
    document.getElementById('chat-title').innerText = "Chatting with: " + username;
    document.getElementById('input-area').style.display = 'flex';

    // Load chat history
    loadChat(userId);
    if (adminInterval) clearInterval(adminInterval);
    adminInterval = setInterval(() => loadChat(userId), 3000);
}

// 3. Load specific messages
function loadChat(userId) {
    if (!userId) return;
    const formData = new FormData();
    formData.append('action', 'fetch');
    formData.append('is_admin', 1);
    formData.append('target_user_id', userId);

    fetch('/user/chat_action.php?session_source=admin', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('admin-messages');
            container.innerHTML = '';
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    const div = document.createElement('div');
                    div.className = 'msg ' + msg.sender;

                    // If the message was sent by Admin, it will show a "read/unread" status
                    let statusHtml = "";
                    if (msg.sender === 'admin') {
                        if (msg.is_read == 1) {
                            statusHtml = '<span style="color: #4CAF50; margin-right: 5px;">● Read</span>';
                        } else {
                            statusHtml = '<span style="color: #bbb; margin-right: 5px;">○ Unread</span>';
                        }
                    }

                    div.innerHTML = `${msg.message} 
                                    <div class="msg-time">
                                        ${statusHtml} ${msg.time}
                                    </div>`;
                    container.appendChild(div);
                });
                container.scrollTop = container.scrollHeight;
            } else {
                container.innerHTML = '<div style="color: #999; text-align: center; margin-top: 50px;">No messages yet</div>';
            }
        });
}

let isChatSending = false;

// 4. Send message
function sendAdminMessage() {
    const input = document.getElementById('admin-input');
    const msg = input.value.trim();
    const targetId = document.getElementById('target-user-id').value;
    const sendBtn = document.querySelector('#input-area button');

    if (isChatSending) return;
    if (!msg || !targetId) return;

    isChatSending = true;
    if(sendBtn) sendBtn.disabled = true;
    input.value = '';

    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('is_admin', 1);
    formData.append('target_user_id', targetId);
    formData.append('message', msg);

    fetch('/user/chat_action.php?session_source=admin', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    loadChat(targetId);
                } else {
                    // Sending failed
                    input.value = msg; 
                    alert('Failed to send message');
                }
            })
            .catch(err => {
                console.error(err);
                input.value = msg;
            })
            .finally(() => {
                // Unlock regardless of success or failure
                isChatSending = false;
                if(sendBtn) sendBtn.disabled = false;
                input.focus();
            });
}

function handleAdminEnter(e) { if (e.key === 'Enter') sendAdminMessage(); }

// initialization
function initializeChatPage() {
    if (!document.getElementById('user-list-content')) return;

    loadUsers();
    // The list refreshes every 5 seconds
    setInterval(loadUsers, 5000);

    // Attach Enter key listener for admin input if it exists
    const adminInput = document.getElementById('admin-input');
    if (adminInput) {
        adminInput.addEventListener('keypress', handleAdminEnter);
    }
}

// ============
// Admin Header 
// ============
function initializePolling() {
    // Global Unread Message Detection Script

    function checkGlobalMessages() {
        if (window.location.href.indexOf('admin_chat.php') > -1) return;

        const formData = new FormData();
        formData.append('action', 'get_users');
        formData.append('is_admin', 1);

        fetch('/user/chat_action.php?session_source=admin', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.users) {
                    let totalUnread = 0;

                    data.users.forEach(u => {
                        totalUnread += parseInt(u.unread_count || 0);
                    });

                    const badge = document.getElementById('global-nav-badge');
                    if (badge) {
                        if (totalUnread > 0) {
                            badge.style.display = 'block';
                            badge.innerText = totalUnread > 99 ? '99+' : totalUnread;
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                }
            })
            .catch(e => console.error("Global check error:", e));
    }

    // Check every 5 seconds
    setInterval(checkGlobalMessages, 5000);
    // Check once after page loads
    checkGlobalMessages();
}

// ==============
// Admin Vouchers
// ==============
function initializeVoucherValidation() {
    console.log("Checking for voucher form..."); // Debug Log
    const voucherCodeInput = document.getElementById('voucherCode');
    // Only run if we are on the page with the voucher form
    if (voucherCodeInput) {
        console.log("Voucher form found! Initializing validation..."); // Debug Log

        // Fix: Remove existing warning if present to avoid duplicates
        const existingWarning = document.getElementById('codeWarning');
        if (existingWarning) existingWarning.remove();

        const codeWarningDiv = document.createElement('div');
        codeWarningDiv.id = 'codeWarning';
        codeWarningDiv.style.cssText = 'display:none; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-top: 10px; color: #721c24;';
        codeWarningDiv.innerHTML = '❌ <strong>Error:</strong> <span id="codeWarningText"></span>';
        voucherCodeInput.parentElement.appendChild(codeWarningDiv);

        let codeValid = true;
        let discountValid = true;
        let dateValid = true;

        const validateVoucherCode = function (e) {
            // Auto-uppercase only on BLUR to prevent cursor jumping while typing
            if (e && e.type === 'blur') {
                voucherCodeInput.value = voucherCodeInput.value.toUpperCase();
            }

            // For validation, we just check the uppercase version of the current value
            const code = voucherCodeInput.value.toUpperCase();
            const codeWarningText = document.getElementById('codeWarningText');
            let error = '';

            // Regex: At least one letter, at least one number, only A-Z0-9
            const alphanumericRegex = /^(?=.*[A-Z])(?=.*\d)[A-Z0-9]+$/;

            // Check for spaces
            if (code.includes(' ')) {
                error = 'Spaces are not allowed.';
            }
            // Strict check
            else if (!alphanumericRegex.test(code) && code.length > 0) {
                error = 'Code must contain BOTH letters and numbers (e.g., SAVE50), no symbols!';
            }

            if (error) {
                codeWarningDiv.style.display = 'block';
                codeWarningText.textContent = error;
                voucherCodeInput.style.borderColor = '#dc3545';
                codeValid = false;
            }
            else {
                codeWarningDiv.style.display = 'none';
                voucherCodeInput.style.borderColor = '#28a745';
                codeValid = true;
            }
            updateSubmitButton();
        }

        const discountInput = document.querySelector('input[name="discount_amount"]');
        const minSpendInput = document.querySelector('input[name="min_spend"]');
        const warningDiv = document.getElementById('discountWarning');
        const warningText = document.getElementById('warningText');
        const submitBtn = document.getElementById('submitBtn');

        const validateDiscount = function () {
            const discount = parseFloat(discountInput.value) || 0;
            const minSpend = parseFloat(minSpendInput.value) || 0;
            const maxAllowed = minSpend * 0.2;

            let errorMsg = '';

            // 1. Integer Check
            if (!Number.isInteger(discount) || !Number.isInteger(minSpend)) {
                errorMsg = 'Amounts must be whole numbers (No decimals).';
            }
            // 2. Min Value Check
            else if (minSpend < 50) {
                errorMsg = 'Minimum Spend must be at least RM 50.';
            }
            else if (discount < 1) {
                errorMsg = 'Discount must be at least RM 1.';
            }
            // 3. Ratio Check (20%)
            else if (discount > maxAllowed) {
                errorMsg = `Discount (RM${discount}) cannot exceed 20% of Min Spend (RM${minSpend}). Max: RM${maxAllowed.toFixed(0)}`;
            }

            if (errorMsg) {
                warningDiv.style.display = 'block';
                warningText.textContent = errorMsg;
                discountValid = false;
            } else {
                warningDiv.style.display = 'none';
                discountValid = true;
            }
            updateSubmitButton();
        }



        // Date Logic
        const validFromInput = document.querySelector('input[name="valid_from"]');
        const validUntilInput = document.querySelector('input[name="valid_until"]');

        // Create Date Warning Box if it doesn't exist
        let dateWarningDiv = document.getElementById('dateWarning');
        if (!dateWarningDiv && validUntilInput) {
            dateWarningDiv = document.createElement('div');
            dateWarningDiv.id = 'dateWarning';
            dateWarningDiv.style.cssText = 'display:none; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-top: 10px; color: #721c24;';
            dateWarningDiv.innerHTML = '❌ <strong>Error:</strong> Valid Until date must be later than Valid From date!';
            validUntilInput.parentElement.appendChild(dateWarningDiv);
        }

        const validateDates = function () {
            if (validFromInput.value && validUntilInput.value) {
                const d1 = new Date(validFromInput.value);
                const d2 = new Date(validUntilInput.value);
                if (d2 <= d1) {
                    dateValid = false;
                    if (dateWarningDiv) dateWarningDiv.style.display = 'block';
                    validFromInput.style.borderColor = '#dc3545';
                    validUntilInput.style.borderColor = '#dc3545';
                } else {
                    dateValid = true;
                    if (dateWarningDiv) dateWarningDiv.style.display = 'none';
                    validFromInput.style.borderColor = '';
                    validUntilInput.style.borderColor = '';
                }
            } else {
                // If not both filled, we assume valid for now
                dateValid = true;
                if (dateWarningDiv) dateWarningDiv.style.display = 'none';
                validFromInput.style.borderColor = '';
                validUntilInput.style.borderColor = '';
            }
            updateSubmitButton();
        }

        if (validFromInput && validUntilInput) {
            validFromInput.addEventListener('change', function () {
                if (this.value) {
                    let date = new Date(this.value);
                    date.setMonth(date.getMonth() + 3); // Add 3 months

                    // Adjust for local timezone to keep the correct time string
                    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
                    validUntilInput.value = date.toISOString().slice(0, 16);
                }
                validateDates();
            });
            validUntilInput.addEventListener('change', validateDates);
        }

        const updateSubmitButton = function () {
            if (!codeValid || !discountValid || !dateValid) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
            } else {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
            }
        }

        voucherCodeInput.addEventListener('input', validateVoucherCode);
        voucherCodeInput.addEventListener('blur', validateVoucherCode);

        // Use 'input' for real-time validation (no alert)
        discountInput.addEventListener('input', validateDiscount);
        minSpendInput.addEventListener('input', validateDiscount);

        // Use 'blur' for validation 
        discountInput.addEventListener('blur', validateDiscount);
        minSpendInput.addEventListener('blur', validateDiscount);

        document.getElementById('createVoucherForm').addEventListener('submit', function (e) {
            validateVoucherCode();
            validateDiscount();
            validateDates();

            // Explicit Date Alert
            if (!dateValid) {
                // Warning is already shown on screen
                e.preventDefault();
                return false;
            }

            if (!codeValid || !discountValid) {
                e.preventDefault();
                alert('Please fix the validation errors before submitting!');
                return false;
            }
        });
    }
}

// ====================================
// Product Create/Edit (Image Handling)
// ====================================
function initializeImageHandling() {
    const imageUpload = document.getElementById('imageUpload');
    if (!imageUpload) return;

    // Logic from admin_product_edit.php
    if (document.getElementById('imagePreviewsContainer')) {
        const previewsContainer = document.getElementById('imagePreviewsContainer');
        imageUpload.addEventListener('change', function (event) {
            const files = event.target.files;
            previewsContainer.innerHTML = '';

            if (files.length > 0) {
                const countInfo = document.createElement('div');
                countInfo.style.cssText = 'width: 100%; margin-bottom: 15px; padding: 10px; background: #e3f2fd; border-radius: 4px; color: #1565c0; font-weight: 600;';
                countInfo.innerHTML = `<i class="fas fa-info-circle"></i> ${files.length} image(s) selected for upload`;
                previewsContainer.appendChild(countInfo);

                if (files.length > 1) {
                    const replaceInput = document.getElementById('replaceImageId');
                    if (replaceInput) {
                        replaceInput.remove();
                    }
                    document.querySelectorAll('.image-item img').forEach(img => {
                        img.style.border = '';
                    });
                }

                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    if (file && file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        const previewDiv = document.createElement('div');
                        previewDiv.style.cssText = 'position: relative; width: 120px; height: 140px;';

                        reader.onload = function (e) {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.cssText = 'width: 100%; height: 100px; object-fit: cover; border-radius: 4px; border: 2px solid #ddd;';

                            const fileNameDiv = document.createElement('div');
                            fileNameDiv.textContent = file.name.length > 15 ? file.name.substring(0, 15) + '...' : file.name;
                            fileNameDiv.style.cssText = 'font-size: 11px; margin-top: 5px; text-align: center; color: #666; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;';

                            const fileSizeDiv = document.createElement('div');
                            fileSizeDiv.textContent = formatFileSize(file.size);
                            fileSizeDiv.style.cssText = 'font-size: 10px; margin-top: 2px; text-align: center; color: #999;';

                            previewDiv.appendChild(img);
                            previewDiv.appendChild(fileNameDiv);
                            previewDiv.appendChild(fileSizeDiv);
                            previewsContainer.appendChild(previewDiv);
                        };
                        reader.readAsDataURL(file);
                    }
                }
            }
        });

        window.setReplaceImage = function (imageId) {
            let replaceInput = document.getElementById('replaceImageId');
            if (!replaceInput) {
                replaceInput = document.createElement('input');
                replaceInput.type = 'hidden';
                replaceInput.name = 'replace_image_id';
                replaceInput.id = 'replaceImageId';
                document.getElementById('productForm').appendChild(replaceInput);
            }
            replaceInput.value = imageId;

            document.querySelectorAll('.image-item img').forEach(img => {
                img.style.border = '';
                img.parentElement.style.boxShadow = '';
            });

            const selectedImg = document.querySelector(`.image-item img[data-image-id="${imageId}"]`);
            if (selectedImg) {
                selectedImg.style.border = '3px solid #3498db';
                selectedImg.parentElement.style.boxShadow = '0 0 10px rgba(52, 152, 219, 0.3)';
            }

            const existingInfo = document.querySelector('.replace-info');
            if (existingInfo) existingInfo.remove();

            const infoDiv = document.createElement('div');
            infoDiv.className = 'replace-info';
            infoDiv.style.cssText = 'margin-top: 15px; padding: 10px; background: #e3f2fd; border-radius: 4px; color: #1565c0; font-weight: 600;';
            infoDiv.innerHTML = `<i class="fas fa-exchange-alt"></i> Image ${imageId} selected for replacement. Now select new image(s) above.`;

            const uploadSection = document.querySelector('h3 i.fa-cloud-upload-alt').closest('div');
            uploadSection.querySelector('.form-group').appendChild(infoDiv);

            imageUpload.click();
        };

        const prodForm = document.getElementById('productForm');
        if (prodForm) {
            prodForm.addEventListener('submit', function (e) {
                const replaceInput = document.getElementById('replaceImageId');
                const fileInput = document.getElementById('imageUpload');

                if (replaceInput && fileInput.files.length === 0) {
                    if (!confirm('You have selected an image to replace but haven\'t selected any new images. Continue without replacing?')) {
                        e.preventDefault();
                        return false;
                    }
                    replaceInput.remove();
                }
            });
        }
    }

    // Logic from admin_product_create.php (if elements exist)
    const imagePreview = document.getElementById('imagePreview');
    const uploadPlaceholder = document.getElementById('uploadPlaceholder');
    const imageInfo = document.getElementById('imageInfo');
    const multiplePreviews = document.getElementById('multiplePreviews');

    if (imagePreview && uploadPlaceholder) {
        const defaultSrc = imagePreview.src;
        const fileName = document.getElementById('fileName');

        imageUpload.addEventListener('change', function (event) {
            const files = event.target.files;
            multiplePreviews.innerHTML = '';

            if (files.length > 0) {
                uploadPlaceholder.style.display = 'none';
                imagePreview.style.display = 'block';

                const firstFile = files[0];
                if (firstFile.type.startsWith('image/')) {
                    imagePreview.src = URL.createObjectURL(firstFile);
                }

                fileName.textContent = files.length + ' file(s) selected';
                imageInfo.style.display = 'block';

                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function (e) {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.cssText = 'width: 70px; height: 70px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);';
                            multiplePreviews.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    }
                }
            } else {
                uploadPlaceholder.style.display = 'block';
                imagePreview.style.display = 'none';
                imagePreview.src = defaultSrc;
                imageInfo.style.display = 'none';
            }
        });
    }
}

// ==========================
// Category & Type Validation
// ==========================
function validateCategoryForm(form) {
    const nameInput = form.querySelector('input[name="name"]');
    const name = nameInput.value.trim();
    
    // Validate English letters and numbers only
   const englishRegex = /^[A-Za-z\s\-]+$/;
    if (!englishRegex.test(name)) {
        alert('Category name can only contain English letters.');
        nameInput.focus();
        return false;
    }
    
    // Validate length
    if (name.length > 100) {
        alert('Category name is too long (maximum 100 characters).');
        nameInput.focus();
        return false;
    }
    
    return true;
}

function validateTypeForm(form) {
    const typeNameInput = form.querySelector('input[name="type_name"]');
    const typeName = typeNameInput.value.trim();
    
    // Validate English letters only
    const englishRegex = /^[A-Za-z\s\-]+$/;
    if (!englishRegex.test(typeName)) {
        alert('Type name can only contain English letters.');
        typeNameInput.focus();
        return false;
    }
    
    // Validate length
    if (typeName.length > 100) {
        alert('Type name is too long (maximum 100 characters).');
        typeNameInput.focus();
        return false;
    }
    
    // Validate category selected
    if (!categorySelect.value) {
        alert('Please select a category.');
        categorySelect.focus();
        return false;
    }
    
    return true;
}

// Initialize category validation
function initializeCategoryValidation() {
    // Real-time validation for inputs
    document.querySelectorAll('input[name="name"], input[name="type_name"]').forEach(input => {
        // Skip voucher form (custom validation handles it)
        if (input.closest('#createVoucherForm')) return;

        input.addEventListener('input', function() {
            const value = this.value;
            const englishRegex = /^[A-Za-z\s\-]*$/; 
            const errorDiv = this.parentNode.querySelector('.validation-error');
            
            if (value && !englishRegex.test(value)) {
                if (!errorDiv) {
                    const div = document.createElement('div');
                    div.className = 'validation-error';
                    div.textContent = 'Only English letters allowed';
                    this.parentNode.appendChild(div);
                }
                this.style.borderColor = '#dc3545';
            } else {
                if (errorDiv) {
                    errorDiv.remove();
                }
                this.style.borderColor = value ? '#28a745' : '#ced4da';
            }
        });
    });
}

// Helper for file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Modal Logic
window.previewImage = function (imgElement) {
    const modal = document.getElementById('imagePreviewModal');
    const previewImg = document.getElementById('previewedImage');
    if (modal && previewImg) {
        previewImg.src = imgElement.src;
        modal.style.display = 'flex';
    }
};

window.closePreview = function () {
    const modal = document.getElementById('imagePreviewModal');
    if (modal) modal.style.display = 'none';
};

const previewModal = document.getElementById('imagePreviewModal');
if (previewModal) {
    previewModal.addEventListener('click', function (e) {
        if (e.target === this) closePreview();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closePreview();
    });
}

// ============================================
// Sorting Functions (Renamed to avoid conflict)
// ============================================

// For Reviews
function sortReviewsTable(n) {
    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
    table = document.querySelector(".admin-table");
    switching = true;
    dir = "asc";

    var headers = table.querySelectorAll("th");
    headers.forEach(h => {
        h.innerHTML = h.innerHTML.replace(' ▴', '').replace(' ▾', '');
    });

    while (switching) {
        switching = false;
        rows = table.rows;

        for (i = 1; i < (rows.length - 1); i++) {
            shouldSwitch = false;
            x = rows[i].getElementsByTagName("TD")[n];
            y = rows[i + 1].getElementsByTagName("TD")[n];

            var xContent = x.getAttribute('data-sort') ? x.getAttribute('data-sort').toLowerCase() : x.textContent.toLowerCase();
            var yContent = y.getAttribute('data-sort') ? y.getAttribute('data-sort').toLowerCase() : y.textContent.toLowerCase();

            var xNum = parseFloat(xContent);
            var yNum = parseFloat(yContent);
            var isNumeric = !isNaN(xNum) && !isNaN(yNum);

            if (dir == "asc") {
                if (isNumeric) {
                    if (xNum > yNum) { shouldSwitch = true; break; }
                } else {
                    if (xContent > yContent) { shouldSwitch = true; break; }
                }
            } else if (dir == "desc") {
                if (isNumeric) {
                    if (xNum < yNum) { shouldSwitch = true; break; }
                } else {
                    if (xContent < yContent) { shouldSwitch = true; break; }
                }
            }
        }

        if (shouldSwitch) {
            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
            switching = true;
            switchcount++;
        } else {
            if (switchcount == 0 && dir == "asc") {
                dir = "desc";
                switching = true;
            }
        }
    }

    var currentHeader = headers[n];
    if (dir === "asc") currentHeader.innerHTML += ' ▴';
    else currentHeader.innerHTML += ' ▾';
}

// For Members
function sortMembersTable(n) {
    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
    table = document.querySelector(".admin-table");
    switching = true;
    dir = "asc";

    var headers = table.querySelectorAll("th");
    headers.forEach(h => {
        h.innerHTML = h.innerHTML.replace(' ▴', '').replace(' ▾', '');
    });

    while (switching) {
        switching = false;
        rows = table.rows;

        for (i = 1; i < (rows.length - 1); i++) {
            shouldSwitch = false;
            x = rows[i].getElementsByTagName("TD")[n];
            y = rows[i + 1].getElementsByTagName("TD")[n];

            var xContent = x.getAttribute('data-sort') ? x.getAttribute('data-sort').toLowerCase() : x.textContent.toLowerCase();
            var yContent = y.getAttribute('data-sort') ? y.getAttribute('data-sort').toLowerCase() : y.textContent.toLowerCase();

            var xNum = parseFloat(xContent);
            var yNum = parseFloat(yContent);
            var isNumeric = !isNaN(xNum) && !isNaN(yNum);

            if (dir == "asc") {
                if (isNumeric) { if (xNum > yNum) { shouldSwitch = true; break; } }
                else { if (xContent > yContent) { shouldSwitch = true; break; } }
            } else if (dir == "desc") {
                if (isNumeric) { if (xNum < yNum) { shouldSwitch = true; break; } }
                else { if (xContent < yContent) { shouldSwitch = true; break; } }
            }
        }

        if (shouldSwitch) {
            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
            switching = true;
            switchcount++;
        } else {
            if (switchcount == 0 && dir == "asc") {
                dir = "desc";
                switching = true;
            }
        }
    }

    var currentHeader = headers[n];
    if (dir === "asc") currentHeader.innerHTML += ' ▴';
    else currentHeader.innerHTML += ' ▾';
}

// Checkbox Logic for Members
const selectAll = document.getElementById('selectAll');
if (selectAll) {
    selectAll.addEventListener('change', function (e) {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = e.target.checked);
    });
}

// ================
// Reports (Charts)
// ================
function initializeCharts() {
    if (!document.getElementById('topProductsChart')) return;
    if (!window.salesReportData) return;

    console.log('Page loaded, creating charts...');

    // 1. Top Products Pie Chart
    const topProductsCtx = document.getElementById('topProductsChart');
    const topData = window.salesReportData.topProducts;

    if (topData && topData.length > 0) {
        console.log('Creating pie chart with data:', topData);

        const topProductLabels = topData.map(p => {
            let name = p.name;
            if (name.length > 20) {
                name = name.substring(0, 20) + '...';
            }
            return name;
        });

        const topProductValues = topData.map(p => p.total_sold);

        try {
            new Chart(topProductsCtx, {
                type: 'pie',
                data: {
                    labels: topProductLabels,
                    datasets: [{
                        data: topProductValues,
                        backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });
            console.log('Pie chart created successfully');
        } catch (error) {
            console.error('Error creating pie chart:', error);
        }
    }

    // 2. Monthly Orders Line Chart
    const monthlyOrdersCtx = document.getElementById('monthlyOrdersChart');
    let monthlyData = window.salesReportData.monthlyOrders;

    if (monthlyData && monthlyData.length > 0) {
        console.log('Creating line chart with data:', monthlyData);

        // Reverse to show oldest to newest for the chart (PHP sent newest first)
        let reversedMonths = [...monthlyData].reverse();

        const monthLabels = reversedMonths.map(m => m.month);
        const monthValues = reversedMonths.map(m => m.order_count);

        try {
            new Chart(monthlyOrdersCtx, {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Orders',
                        data: monthValues,
                        borderColor: '#e74c3c',
                        backgroundColor: 'rgba(231, 76, 60, 0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            console.log('Line chart created successfully');
        } catch (error) {
            console.error('Error creating line chart:', error);
        }
    }
}

// ======================
// Admin Users Validation
// ======================

function validateAdminForm() {
    console.log("Validating admin form...");
    
    // Get form values
    const username = document.querySelector('input[name="username"]').value.trim();
    const email = document.querySelector('input[name="email"]').value.trim();
    const password = document.querySelector('input[name="password"]').value;
    const role = document.querySelector('select[name="role"]').value;
    const isEdit = document.querySelector('input[name="admin_id"]') !== null;
    
    console.log("Form values:", { username, email, password, role, isEdit });
    
    // Clear previous errors
    document.querySelectorAll('.error-message').forEach(el => el.remove());
    document.querySelectorAll('input').forEach(el => el.classList.remove('error'));
    const existingError = document.querySelector('.form-error');
    if (existingError) existingError.remove();
    
    let errors = [];
    
    // 1. Check username
    if (!username) {
        errors.push("Please enter username");
        document.querySelector('input[name="username"]').classList.add('error');
    }
    
    // 2. Check email
    if (!email) {
        errors.push("Please enter email");
        document.querySelector('input[name="email"]').classList.add('error');
    } else if (!email.includes('@') || !email.includes('.')) {
        errors.push("Please enter valid email");
        document.querySelector('input[name="email"]').classList.add('error');
    }
    
    // 3. Check password (only for new admin)
    if (!isEdit && !password) {
        errors.push("Please enter password");
        document.querySelector('input[name="password"]').classList.add('error');
    }
    
    // 4. Check role
    if (!role) {
        errors.push("Please select role");
        document.querySelector('select[name="role"]').classList.add('error');
    }
    
    // If there are errors, show them and stop form submission
    if (errors.length > 0) {
        console.log("Errors found:", errors);
        
        // Create error container
        const errorDiv = document.createElement('div');
        errorDiv.className = 'form-error';
        errorDiv.innerHTML = '<strong>Please fix these errors:</strong><br>' + errors.join('<br>');
        
        // Insert error message above the form
        const form = document.querySelector('form');
        form.parentNode.insertBefore(errorDiv, form);
        
        // Focus on first error field
        const firstErrorField = document.querySelector('.error');
        if (firstErrorField) firstErrorField.focus();
        
        return false;
    }
    
    console.log("Form validation passed");
    return true;
}

// Add event listener when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log("Admin users page loaded");
    
    // Find the admin form
    const adminForm = document.querySelector('form[method="post"]');
    if (adminForm && adminForm.querySelector('input[name="action"]')) {
        console.log("Admin form found, adding validation");
        
        // Add submit event listener
        adminForm.addEventListener('submit', function(e) {
            console.log("Form submitted, validating...");
            if (!validateAdminForm()) {
                e.preventDefault();
                console.log("Form validation failed, submission stopped");
            }
        });
    }
});

// ============
//  Admin Users 
// ============

function initializeAdminUsers() {
    const roleSelect = document.getElementById('roleSelect');
    const superAdminPasswordField = document.getElementById('superAdminPasswordField');
    
    if (roleSelect && superAdminPasswordField) {
        // Show/hide super admin password field
        function toggleSuperAdminPassword() {
            if (roleSelect.value === 'super_admin') {
                superAdminPasswordField.style.display = 'block';
            } else {
                superAdminPasswordField.style.display = 'none';
            }
        }
        
        roleSelect.addEventListener('change', toggleSuperAdminPassword);
        toggleSuperAdminPassword(); // Initial check
    }
}
