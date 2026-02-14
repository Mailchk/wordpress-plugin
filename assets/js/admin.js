/**
 * Mailchk Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Toggle API key visibility
        $('#mailchk-toggle-key').on('click', function() {
            var $input = $('#mailchk_api_key');
            var $button = $(this);

            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $button.text(mailchkAdmin.strings.hide || 'Hide');
            } else {
                $input.attr('type', 'password');
                $button.text(mailchkAdmin.strings.show || 'Show');
            }
        });

        // Test API connection
        $('#mailchk-test-connection').on('click', function() {
            var $button = $(this);
            var $status = $('#mailchk-connection-status');
            var apiKey = $('#mailchk_api_key').val();

            if (!apiKey) {
                $status
                    .removeClass('success loading')
                    .addClass('error')
                    .text('Please enter an API key');
                return;
            }

            $button.prop('disabled', true);
            $status
                .removeClass('success error')
                .addClass('loading')
                .text(mailchkAdmin.strings.testing);

            $.ajax({
                url: mailchkAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'mailchk_test_connection',
                    nonce: mailchkAdmin.nonce,
                    api_key: apiKey
                },
                success: function(response) {
                    if (response.success) {
                        $status
                            .removeClass('loading error')
                            .addClass('success')
                            .text(mailchkAdmin.strings.success);
                    } else {
                        $status
                            .removeClass('loading success')
                            .addClass('error')
                            .text(response.data.message || mailchkAdmin.strings.error);
                    }
                },
                error: function() {
                    $status
                        .removeClass('loading success')
                        .addClass('error')
                        .text(mailchkAdmin.strings.error);
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });

        // Load usage stats
        function loadUsageStats() {
            var $container = $('#mailchk-usage-stats');

            if (!$container.length) {
                return;
            }

            $.ajax({
                url: mailchkAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'mailchk_get_usage',
                    nonce: mailchkAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        var data = response.data;
                        var percentage = Math.round((data.used / data.limit) * 100);

                        $container.html(
                            '<div class="mailchk-usage-bar-container">' +
                            '<div class="mailchk-usage-bar" style="width: ' + percentage + '%"></div>' +
                            '</div>' +
                            '<p><strong>' + data.used + '</strong> / ' + data.limit + ' validations used</p>' +
                            '<p class="description">Resets ' + data.resetDate + '</p>'
                        );
                    }
                }
            });
        }

        loadUsageStats();
    });
})(jQuery);
