document.addEventListener('DOMContentLoaded', function() {
    const qtyInputs = document.querySelectorAll('.qty-input');
    const timeouts = {};
    
    qtyInputs.forEach(input => {
        const cartId = input.dataset.cartId;
        const originalValue = input.dataset.original;
        const form = document.getElementById('form-' + cartId);
        
        input.addEventListener('input', function() {
            const newValue = this.value;
            
            if (timeouts[cartId]) {
                clearTimeout(timeouts[cartId]);
            }
            
            timeouts[cartId] = setTimeout(() => {
                if (newValue !== originalValue && newValue !== '') {
                    const min = parseInt(this.min);
                    const max = parseInt(this.max);
                    const value = parseInt(newValue);
                    
                    if (!isNaN(value) && value >= min && value <= max) {
                        form.submit();
                    }
                }
            }, 1500); 
        });
    });
});