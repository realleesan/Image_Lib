$(document).ready(function() {
    // Form validation before submit for all bulk edit forms
    $('.bulk-edit-form').on('submit', function(e) {
        var isValid = true;
        var errorMessages = [];

        // Check if at least one product is selected
        if ($(this).find('input[name*="[product_ids][]"]').length === 0) {
            errorMessages.push('Không có sản phẩm nào để cập nhật');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
            alert('Lỗi:\n' + errorMessages.join('\n'));
            return false;
        }

        // Show loading state
        var submitBtn = $(this).find('button[type="submit"]');
        var originalText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Đang cập nhật...');
        
        // Re-enable button after 5 seconds as fallback
        setTimeout(function() {
            submitBtn.prop('disabled', false).html(originalText);
        }, 5000);
    });

    // Search functionality enhancement
    $('.search-form input[name="search"]').on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            $(this).closest('form').submit();
        }
    });

    // Success message auto-hide
    $('.alert-success').delay(5000).fadeOut(1000);

    // Error message auto-hide
    $('.alert-danger').delay(8000).fadeOut(1000);

    // Prevent double submission
    var submitting = false;
    $('#bulk-edit-form').on('submit', function(e) {
        if (submitting) {
            e.preventDefault();
            return false;
        }
        submitting = true;
        
        // Reset flag after 5 seconds
        setTimeout(function() {
            submitting = false;
        }, 5000);
    });
});
