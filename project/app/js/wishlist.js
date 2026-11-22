/**
 * WISHLIST JAVASCRIPT
 * Handles wishlist functionality on product pages
 */

// Initialize wishlist when page loads
document.addEventListener('DOMContentLoaded', function () {
    updateWishlistCount();
    checkWishlistStatus();
});

// Use event delegation for wishlist buttons
document.addEventListener('click', function (e) {
    // Check if clicked element or its parent has the wishlist-btn class
    const btn = e.target.closest('.wishlist-btn, .wishlist-btn-inline');

    if (btn) {
        toggleWishlist(e, btn);

    }
});

// Toggle wishlist (add/remove)
function toggleWishlist(e, buttonElement) {
    e.preventDefault();
    const btn = buttonElement || e.currentTarget;
    const productId = btn.dataset.productId;
    
    // Select the icon and the text span
    const icon = btn.querySelector('i');
    const textSpan = btn.querySelector('.wishlist-text'); 
    
    const isInWishlist = icon.classList.contains('fas');
    const action = isInWishlist ? 'remove' : 'add';

    fetch('../user/wishlist_add.php?action=' + action, { 
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (isInWishlist) {
                // CASE: Removing from wishlist
                icon.classList.remove('fas');
                icon.classList.add('far');
                
                // Reset colors (remove red)
                btn.style.color = '#007bff'; 
                icon.style.color = ''; 

                // Change Text
                if (textSpan) textSpan.textContent = 'Add to Wishlist';
                
                showFeedback('Removed from wishlist');
            } else {
                // CASE: Adding to wishlist
                icon.classList.remove('far');
                icon.classList.add('fas');
                
                // Set colors (make red)
                btn.style.color = '#dc3545';
                icon.style.color = '#dc3545';

                // Change Text
                if (textSpan) textSpan.textContent = 'Remove from Wishlist';
                
                showFeedback('Added to wishlist');
            }

            updateWishlistCount();
        } else {
            alert(data.message || 'Error updating wishlist');
        }
    })
    .catch(error => {
        console.error('Wishlist error:', error);
    });
}

// Update wishlist count in header
function updateWishlistCount() {
    fetch('/user/wishlist_add.php?action=count')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const badge = document.querySelector('.icon-badge[aria-label="Wish List"] .badge');
                if (badge) {
                    badge.textContent = data.count;

                    // Add animation
                    badge.classList.add('badge-pulse');
                    setTimeout(() => {
                        badge.classList.remove('badge-pulse');
                    }, 600);
                }
            }
        });
}

// Check which products are in wishlist
function checkWishlistStatus() {
    const productIds = [];
    document.querySelectorAll('.wishlist-btn, .wishlist-btn-inline').forEach(btn => {
        productIds.push(btn.dataset.productId);
    });

    if (productIds.length === 0) return;

    fetch('/user/wishlist_add.php?action=check&product_ids=' + productIds.join(','))
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                data.items.forEach(productId => {
                    const btn = document.querySelector(`.wishlist-btn[data-product-id="${productId}"], .wishlist-btn-inline[data-product-id="${productId}"]`);
                    if (btn) {
                        const icon = btn.querySelector('i');
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                        btn.classList.add('active');
                    }
                });
            }
        });
}

// Show feedback message
function showFeedback(message) {
    const feedback = document.createElement('div');
    feedback.className = 'wishlist-feedback';
    feedback.textContent = message;
    document.body.appendChild(feedback);

    setTimeout(() => {
        feedback.classList.add('show');
    }, 10);

    setTimeout(() => {
        feedback.classList.remove('show');
        setTimeout(() => {
            feedback.remove();
        }, 300);
    }, 2000);
}
