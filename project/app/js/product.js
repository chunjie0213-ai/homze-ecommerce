// Product Details Page JavaScript

/**
 * Change the main product image when thumbnail is clicked
 */
function changeImage(src, thumbnail) {
    document.getElementById('mainImage').src = src;
    document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
    thumbnail.classList.add('active');
}

/**
 * Start a chat about a specific product
 */
function startProductChat(productName) {
    // 1. Get chat box elements
    const chatBox = document.getElementById('chat-box');
    const chatInput = document.getElementById('chat-input');

    // 2. If chat box is not open, open it
    if (chatBox.style.display === 'none' || chatBox.style.display === '') {
        toggleChat(); // Call your existing toggleChat function
    }

    // 3. Auto-fill the inquiry message
    if (chatInput) {
        chatInput.value = "Hi, I have a question about: " + productName;
        chatInput.focus(); // Focus on the input field
    }
}


// ==========================================
// PRODUCT LIST PAGE JAVASCRIPT
// ==========================================

// Product List Page JavaScript

/**
 * Handle category checkbox - select/deselect all types under it
 */
function toggleCategory(categoryCheckbox) {
    const categoryId = categoryCheckbox.dataset.categoryId;
    const typeCheckboxes = document.querySelectorAll(`.type-checkbox[data-category-id="${categoryId}"]`);
    
    typeCheckboxes.forEach(checkbox => {
        checkbox.checked = categoryCheckbox.checked;
    });
    
    document.getElementById('filterForm').submit();
}

/**
 * Handle type checkbox - update parent category state
 */
function handleTypeChange(typeCheckbox) {
    const categoryId = typeCheckbox.dataset.categoryId;
    const categoryCheckbox = document.querySelector(`.category-checkbox[data-category-id="${categoryId}"]`);
    const typeCheckboxes = document.querySelectorAll(`.type-checkbox[data-category-id="${categoryId}"]`);
    
    // Check if all types are selected
    const allChecked = Array.from(typeCheckboxes).every(cb => cb.checked);
    const anyChecked = Array.from(typeCheckboxes).some(cb => cb.checked);
    
    if (categoryCheckbox) {
        categoryCheckbox.checked = allChecked;
        categoryCheckbox.indeterminate = anyChecked && !allChecked;
    }
    
    document.getElementById('filterForm').submit();
}

/**
 * Change sort option and submit form
 */
function changeSort(value) {
    document.getElementById('sortInput').value = value;
    document.getElementById('filterForm').submit();
}

/**
 * Initialize page on DOM load
 */
document.addEventListener('DOMContentLoaded', function() {
    // Prevent negative values in price inputs
    const priceInputs = document.querySelectorAll('input[name="min_price"], input[name="max_price"]');
    priceInputs.forEach(input => {
        input.addEventListener('input', function() {
            if (this.value < 0) {
                this.value = 0;
            }
        });
    });
    
    // Initialize category checkboxes state on page load
    document.querySelectorAll('.category-checkbox').forEach(categoryCheckbox => {
        const categoryId = categoryCheckbox.dataset.categoryId;
        const typeCheckboxes = document.querySelectorAll(`.type-checkbox[data-category-id="${categoryId}"]`);
        const checkedTypes = Array.from(typeCheckboxes).filter(cb => cb.checked);
        
        if (checkedTypes.length === typeCheckboxes.length && typeCheckboxes.length > 0) {
            categoryCheckbox.checked = true;
        } else if (checkedTypes.length > 0) {
            categoryCheckbox.indeterminate = true;
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.wishlist-link').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault(); // SAME role as old version

            const productId = this.dataset.productId;

            fetch('../user/wishlist_add.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'product_id=' + encodeURIComponent(productId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // identical UX to old version
                }
            });
        });
    });
});
