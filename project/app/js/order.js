// ==========================================
// ORDER.JS - Combined JavaScript
// Includes: Checkout page + Order details page
// ==========================================

// ==========================================
// CHECKOUT PAGE FUNCTIONS
// ==========================================

document.addEventListener('DOMContentLoaded', () => {
    // Initialize checkout if checkoutData exists
    if (window.checkoutData) {
        initCheckout(window.checkoutData);
    }
    
    // Initialize order details auto-print if on order details page
    initOrderDetailsPrint();
});

/**
 * Main entry point for checkout
 */
function initCheckout(data) {
    console.log('Checkout data:', data);

    setupPayButton(data);
    setupQuantityListeners(data);
    updateSummary(data);
}

/**
 * Handle Pay / Place Order button
 */
function setupPayButton(data) {
    const payBtn = document.getElementById('payBtn');

    if (!payBtn) return;

    payBtn.addEventListener('click', () => {
        if (!validateCheckout()) {
            alert('Please complete all required fields.');
            return;
        }

        submitOrder(data);
    });
}

/**
 * Example: quantity change handling
 */
function setupQuantityListeners(data) {
    const qtyInputs = document.querySelectorAll('.qty-input');

    qtyInputs.forEach(input => {
        input.addEventListener('change', () => {
            recalculateTotal(data);
        });
    });
}

/**
 * Update order summary UI
 */
function updateSummary(data) {
    const totalEl = document.getElementById('orderTotal');
    if (totalEl) {
        totalEl.textContent = formatCurrency(data.total);
    }
}

/**
 * Recalculate total (client-side display only)
 */
function recalculateTotal(data) {
    let total = 0;

    document.querySelectorAll('.cart-item').forEach(item => {
        const price = parseFloat(item.dataset.price);
        const qty = parseInt(item.querySelector('.qty-input').value, 10);
        total += price * qty;
    });

    data.total = total;
    updateSummary(data);
}

/**
 * Simple validation
 */
function validateCheckout() {
    const requiredFields = document.querySelectorAll('[data-required]');

    for (const field of requiredFields) {
        if (!field.value.trim()) {
            field.focus();
            return false;
        }
    }

    return true;
}

/**
 * Submit order via AJAX
 */
function submitOrder(data) {
    fetch('/order/process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            orderId: data.orderId,
            total: data.total
        })
    })
    .then(res => res.json())
    .then(response => {
        if (response.success) {
            window.location.href = '/order/success.php';
        } else {
            alert(response.message || 'Order failed.');
        }
    })
    .catch(err => {
        console.error(err);
        alert('Network error. Please try again.');
    });
}

/**
 * Utilities
 */
function formatCurrency(amount) {
    return 'RM ' + Number(amount).toFixed(2);
}


// ==========================================
// ORDER DETAILS PAGE FUNCTIONS
// ==========================================

/**
 * Auto-print order details when URL has ?print=true
 */
function initOrderDetailsPrint() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('print') === 'true') {
        window.onload = function() {
            window.print();
        };
    }
}

/**
 * Toggle address list visibility (for checkout page)
 */
function toggleAddressList() {
    const defaultDisplay = document.getElementById('defaultAddressDisplay');
    const allList = document.getElementById('allAddressesList');
    const toggleIcon = document.getElementById('addressToggleIcon');
    
    if (!allList || !defaultDisplay) return;
    
    if (allList.style.display === 'none' || allList.style.display === '') {
        // Show all addresses
        allList.style.display = 'block';
        defaultDisplay.style.display = 'none';
        if (toggleIcon) {
            toggleIcon.classList.remove('fa-chevron-down');
            toggleIcon.classList.add('fa-chevron-up');
        }
    } else {
        // Show only default
        allList.style.display = 'none';
        defaultDisplay.style.display = 'block';
        if (toggleIcon) {
            toggleIcon.classList.remove('fa-chevron-up');
            toggleIcon.classList.add('fa-chevron-down');
        }
    }
}

/**
 * Select address (for checkout page)
 */
function selectAddress(element) {
    // Remove selected class from all address cards
    document.querySelectorAll('.address-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Add selected class to clicked card
    element.classList.add('selected');
    
    // Check the radio button
    const radio = element.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
    }
}

/**
 * Update total when voucher or points are applied (for checkout page)
 */
function updateTotal() {
    // This function should be implemented based on your checkout.php logic
    // It updates the displayed total when vouchers or points are selected
    console.log('Updating total...');
    
    // Get selected voucher discount
    const voucherSelect = document.getElementById('voucherSelect');
    let voucherDiscount = 0;
    if (voucherSelect) {
        const selectedOption = voucherSelect.options[voucherSelect.selectedIndex];
        voucherDiscount = parseFloat(selectedOption.dataset.discount || 0);
    }
    
    // Get points discount
    const usePointsCheckbox = document.getElementById('usePoints');
    let pointsDiscount = 0;
    if (usePointsCheckbox && usePointsCheckbox.checked) {
        // Extract points discount from the label text
        const pointsText = document.getElementById('points-discount-text');
        if (pointsText) {
            const match = pointsText.textContent.match(/RM ([\d.]+) OFF/);
            if (match) {
                pointsDiscount = parseFloat(match[1]);
            }
        }
    }
    
    // Update display
    const displayTotal = document.getElementById('displayTotal');
    if (displayTotal && window.checkoutData) {
        const originalTotal = window.checkoutData.total;
        const finalTotal = originalTotal - voucherDiscount - pointsDiscount;
        
        let html = '';
        if (voucherDiscount > 0 || pointsDiscount > 0) {
            html += '<div style="font-size: 0.9em; color: #666; text-decoration: line-through;">RM ' + originalTotal.toFixed(2) + '</div>';
            if (voucherDiscount > 0) {
                html += '<div style="font-size: 0.85em; color: #ff9800;">Voucher: -RM ' + voucherDiscount.toFixed(2) + '</div>';
            }
            if (pointsDiscount > 0) {
                html += '<div style="font-size: 0.85em; color: #28a745;">Points: -RM ' + pointsDiscount.toFixed(2) + '</div>';
            }
            html += '<div style="font-size: 1.3em; font-weight: bold; color: #33397d;">RM ' + finalTotal.toFixed(2) + '</div>';
        } else {
            html = 'RM ' + originalTotal.toFixed(2);
        }
        
        displayTotal.innerHTML = html;
    }
}

document.addEventListener('DOMContentLoaded', function() {
        
        const minInput = document.getElementById('min_price_input');
        const maxInput = document.getElementById('max_price_input');
        const form = document.getElementById('filterForm');

        // 1. Strict Input Validation (No negatives, no letters)
        function handleInput(e) {
            // Replace any character that is NOT a number or a dot
            // This clearly removes '-' symbol effectively preventing negative numbers
            let val = e.target.value.replace(/[^0-9.]/g, '');
            
            // Prevent multiple dots (e.g. 10.5.5)
            if ((val.match(/\./g) || []).length > 1) {
                // Keep only the first dot
                const parts = val.split('.');
                val = parts.shift() + '.' + parts.join('');
            }

            if (val !== e.target.value) {
                e.target.value = val;
            }
        }

        // Attach listeners
        [minInput, maxInput].forEach(input => {
            if (input) {
                input.addEventListener('input', handleInput);
            }
        });

        // 2. Form Submission Validation
        if (form) {
            form.addEventListener('submit', function(e) {
                const minVal = parseFloat(minInput.value);
                const maxVal = parseFloat(maxInput.value);

                if (!isNaN(minVal) && !isNaN(maxVal) && minVal > maxVal) {
                    e.preventDefault(); 
                    alert('Min Price cannot be greater than Max Price.');
                }
            });
        }
    });