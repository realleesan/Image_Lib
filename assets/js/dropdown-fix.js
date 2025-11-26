// Dropdown Fix JavaScript
$(document).ready(function() {
    // Handle dropdown toggle
    $('.dropdown-toggle').on('click', function(e) {
        e.preventDefault();
        var $dropdown = $(this).closest('.dropdown');
        var $dropdownMenu = $dropdown.find('.dropdown-menu');
        
        // Close all other dropdowns
        $('.dropdown').not($dropdown).removeClass('open');
        $('.dropdown-menu').not($dropdownMenu).hide();
        
        // Toggle current dropdown
        $dropdown.toggleClass('open');
        if ($dropdown.hasClass('open')) {
            $dropdownMenu.show();
        } else {
            $dropdownMenu.hide();
        }
    });
    
    // Close dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.dropdown').length) {
            $('.dropdown').removeClass('open');
            $('.dropdown-menu').hide();
        }
    });
    
    // Close dropdown when pressing Escape key
    $(document).on('keydown', function(e) {
        if (e.keyCode === 27) { // Escape key
            $('.dropdown').removeClass('open');
            $('.dropdown-menu').hide();
        }
    });
}); 