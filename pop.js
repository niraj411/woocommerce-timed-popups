jQuery(document).ready(function($) {
    function showPopup() {
        $('#wtc-timed-popup').fadeIn(300);
        
        // Close on overlay click
        $('.wtc-popup-overlay').on('click', function() {
            dismissPopup();
        });
        
        // Close on X button click
        $('.wtc-popup-close').on('click', function() {
            dismissPopup();
        });
        
        // Close on ESC key
        $(document).on('keyup', function(e) {
            if (e.keyCode === 27) {
                dismissPopup();
            }
        });
    }
    
    function dismissPopup() {
        $('#wtc-timed-popup').fadeOut(300);
        
        // Set cookie via AJAX
        $.post(wtc_popup_params.ajax_url, {
            action: 'wtc_dismiss_popup',
            nonce: wtc_popup_params.nonce
        });
        
        // Remove event handlers
        $('.wtc-popup-overlay').off('click');
        $('.wtc-popup-close').off('click');
        $(document).off('keyup');
    }
    
    // Show popup after delay
    setTimeout(showPopup, wtc_popup_params.delay);
});