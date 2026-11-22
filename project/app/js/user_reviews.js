function toggleEditForm(reviewId) {
    const form = document.getElementById('edit-form-' + reviewId);
    const btn = document.getElementById('edit-btn-' + reviewId);

    if (form.style.display === 'none') {
        form.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-times"></i> Cancel Edit';
        btn.style.backgroundColor = '#6c757d';
    } else {
        form.style.display = 'none';
        btn.innerHTML = '<i class="fas fa-edit"></i> Edit Review';
        btn.style.backgroundColor = '#28a745';
    }
}

function toggleWriteForm(productId) {
    const form = document.getElementById('write-form-' + productId);
    const btn = document.getElementById('write-btn-' + productId);

    if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-times"></i> Cancel';
        btn.style.backgroundColor = '#6c757d';
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else {
        form.style.display = 'none';
        btn.innerHTML = '<i class="fas fa-star"></i> Write Review';
        btn.style.backgroundColor = '#ffc107';
    }
}

function highlightProduct(productId) {
    const form = document.getElementById('write-form-' + productId);
    const btn = document.getElementById('write-btn-' + productId);

    if (form && btn) {
        form.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-times"></i> Cancel';
        btn.style.backgroundColor = '#6c757d';

        // Scroll to the form after a short delay
        setTimeout(function () {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 300);
    }
}
