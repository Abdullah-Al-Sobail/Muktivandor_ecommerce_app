$(document).ready(function() {
    // Add to cart functionality
    $('.add-to-cart').click(function(e) {
        e.preventDefault();
        
        var productId = $(this).data('product-id');
        var button = $(this);
        
        // Disable button and show loading
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Adding...');
        
        $.ajax({
            url: 'ajax/add-to-cart.php',
            method: 'POST',
            data: {
                product_id: productId,
                quantity: 1
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Update cart count in navbar
                    $('.navbar .badge').text(response.cart_count);
                    
                    // Show success message
                    showNotification('Product added to cart!', 'success');
                    
                    // Reset button
                    button.prop('disabled', false).html('<i class="fas fa-cart-plus"></i> Add to Cart');
                } else {
                    showNotification(response.message || 'Error adding product to cart', 'error');
                    button.prop('disabled', false).html('<i class="fas fa-cart-plus"></i> Add to Cart');
                }
            },
            error: function() {
                showNotification('Error adding product to cart', 'error');
                button.prop('disabled', false).html('<i class="fas fa-cart-plus"></i> Add to Cart');
            }
        });
    });
    
    // Remove from cart
    $('.remove-from-cart').click(function(e) {
        e.preventDefault();
        
        var productId = $(this).data('product-id');
        
        $.ajax({
            url: 'ajax/remove-from-cart.php',
            method: 'POST',
            data: {
                product_id: productId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    showNotification(response.message || 'Error removing product', 'error');
                }
            },
            error: function() {
                showNotification('Error removing product', 'error');
            }
        });
    });
    
    // Update cart quantity
    $('.update-quantity').change(function() {
        var productId = $(this).data('product-id');
        var quantity = $(this).val();
        
        if (quantity <= 0) {
            $(this).closest('.remove-from-cart').click();
            return;
        }
        
        $.ajax({
            url: 'ajax/update-cart.php',
            method: 'POST',
            data: {
                product_id: productId,
                quantity: quantity
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Update cart total
                    $('.cart-total').text('$' + response.total.toFixed(2));
                    $('.navbar .badge').text(response.cart_count);
                } else {
                    showNotification(response.message || 'Error updating quantity', 'error');
                }
            },
            error: function() {
                showNotification('Error updating quantity', 'error');
            }
        });
    });
    
    // Form validation
    $('form').submit(function(e) {
        var form = $(this);
        var hasErrors = false;
        
        // Check required fields
        form.find('input[required], textarea[required], select[required]').each(function() {
            if (!$(this).val().trim()) {
                $(this).addClass('is-invalid');
                hasErrors = true;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        // Check email format
        form.find('input[type="email"]').each(function() {
            var email = $(this).val();
            if (email && !isValidEmail(email)) {
                $(this).addClass('is-invalid');
                hasErrors = true;
            }
        });
        
        if (hasErrors) {
            e.preventDefault();
            showNotification('Please fill in all required fields correctly', 'error');
        }
    });
    
    // Auto-hide alerts
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
});

function showNotification(message, type) {
    var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    var notification = $('<div class="alert ' + alertClass + ' alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 1050;">' +
        message +
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
        '</div>');
    
    $('body').append(notification);
    
    setTimeout(function() {
        notification.fadeOut(function() {
            $(this).remove();
        });
    }, 3000);
}

function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function formatCurrency(amount) {
    return '$' + parseFloat(amount).toFixed(2);
}