/**
 * Mailchk Frontend JavaScript
 * Real-time email validation for forms
 */

(function($) {
    'use strict';

    var validationCache = {};
    var validationTimeout = null;

    /**
     * Validate email via AJAX
     */
    function validateEmail($input) {
        var email = $input.val().trim();

        if (!email || !isValidEmailFormat(email)) {
            clearValidationState($input);
            return;
        }

        // Check cache
        if (validationCache[email] !== undefined) {
            showValidationResult($input, validationCache[email]);
            return;
        }

        // Show loading state
        showLoadingState($input);

        $.ajax({
            url: mailchkFrontend.ajaxUrl,
            type: 'POST',
            data: {
                action: 'mailchk_validate',
                nonce: mailchkFrontend.nonce,
                email: email
            },
            success: function(response) {
                if (response.success) {
                    validationCache[email] = response.data;
                    showValidationResult($input, response.data);
                }
            },
            error: function() {
                clearValidationState($input);
            }
        });
    }

    /**
     * Basic email format check
     */
    function isValidEmailFormat(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    /**
     * Show loading state
     */
    function showLoadingState($input) {
        $input.removeClass('mailchk-valid mailchk-invalid');
        $input.addClass('mailchk-loading');
        removeValidationMessage($input);
    }

    /**
     * Show validation result
     */
    function showValidationResult($input, data) {
        $input.removeClass('mailchk-loading');

        if (data.valid) {
            $input.removeClass('mailchk-invalid').addClass('mailchk-valid');
            removeValidationMessage($input);
        } else {
            $input.removeClass('mailchk-valid').addClass('mailchk-invalid');
            showValidationMessage($input, data.message || mailchkFrontend.errorMessage);
        }
    }

    /**
     * Clear validation state
     */
    function clearValidationState($input) {
        $input.removeClass('mailchk-loading mailchk-valid mailchk-invalid');
        removeValidationMessage($input);
    }

    /**
     * Show validation message
     */
    function showValidationMessage($input, message) {
        removeValidationMessage($input);

        var $message = $('<span class="mailchk-error-message"></span>').text(message);
        $input.after($message);
    }

    /**
     * Remove validation message
     */
    function removeValidationMessage($input) {
        $input.siblings('.mailchk-error-message').remove();
    }

    /**
     * Initialize validation on email inputs
     */
    function init() {
        // Add styles
        var styles = [
            '.mailchk-loading { background-image: url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'20\' height=\'20\' viewBox=\'0 0 50 50\'%3E%3Cpath fill=\'%23999\' d=\'M25,5A20.14,20.14,0,0,1,45,22.88a2.51,2.51,0,0,0,2.49,2.26h0A2.52,2.52,0,0,0,50,22.33a25.14,25.14,0,0,0-50,0,2.52,2.52,0,0,0,2.5,2.81h0A2.51,2.51,0,0,0,5,22.88,20.14,20.14,0,0,1,25,5Z\'%3E%3CanimateTransform attributeName=\'transform\' type=\'rotate\' from=\'0 25 25\' to=\'360 25 25\' dur=\'0.5s\' repeatCount=\'indefinite\'/%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 10px center; background-size: 20px; }',
            '.mailchk-valid { border-color: #00a32a !important; background-color: #f0fff0 !important; }',
            '.mailchk-invalid { border-color: #dc3545 !important; background-color: #fff0f0 !important; }',
            '.mailchk-error-message { display: block; color: #dc3545; font-size: 12px; margin-top: 5px; }'
        ].join('\n');

        $('<style type="text/css">' + styles + '</style>').appendTo('head');

        // Bind to email inputs
        $(document).on('blur', 'input[type="email"]', function() {
            validateEmail($(this));
        });

        $(document).on('keyup', 'input[type="email"]', function() {
            var $input = $(this);

            clearTimeout(validationTimeout);
            validationTimeout = setTimeout(function() {
                validateEmail($input);
            }, 500);
        });
    }

    // Initialize on document ready
    $(document).ready(init);

})(jQuery);
