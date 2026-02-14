<?php
/**
 * Mailchk Settings Page Template
 */

if (!defined('ABSPATH')) {
    exit;
}

$api_key = get_option('mailchk_api_key', '');
$has_api_key = !empty($api_key);
?>

<div class="wrap mailchk-settings">
    <h1>
        <img src="<?php echo esc_url(MAILCHK_PLUGIN_URL . 'assets/images/logo.png'); ?>" alt="Mailchk" class="mailchk-logo" style="height: 32px; vertical-align: middle; margin-right: 10px;">
        <?php echo esc_html(get_admin_page_title()); ?>
    </h1>

    <?php settings_errors(); ?>

    <div class="mailchk-settings-container">
        <div class="mailchk-settings-main">
            <form method="post" action="options.php">
                <?php settings_fields('mailchk_settings'); ?>

                <!-- API Key Section -->
                <div class="mailchk-card">
                    <h2><?php esc_html_e('API Configuration', 'mailchk'); ?></h2>
                    <p class="description">
                        <?php
                        printf(
                            esc_html__('Enter your Mailchk API key. Don\'t have one? %sGet your free API key%s', 'mailchk'),
                            '<a href="https://mailchk.io/signup" target="_blank">',
                            '</a>'
                        );
                        ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="mailchk_api_key"><?php esc_html_e('API Key', 'mailchk'); ?></label>
                            </th>
                            <td>
                                <input type="password"
                                       id="mailchk_api_key"
                                       name="mailchk_api_key"
                                       value="<?php echo esc_attr($api_key); ?>"
                                       class="regular-text"
                                       autocomplete="off">
                                <button type="button" id="mailchk-toggle-key" class="button">
                                    <?php esc_html_e('Show', 'mailchk'); ?>
                                </button>
                                <button type="button" id="mailchk-test-connection" class="button button-secondary">
                                    <?php esc_html_e('Test Connection', 'mailchk'); ?>
                                </button>
                                <span id="mailchk-connection-status"></span>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Validation Settings -->
                <div class="mailchk-card">
                    <h2><?php esc_html_e('Validation Settings', 'mailchk'); ?></h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e('Block Disposable Emails', 'mailchk'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="mailchk_block_disposable"
                                           value="1"
                                           <?php checked(get_option('mailchk_block_disposable', true)); ?>>
                                    <?php esc_html_e('Block temporary and disposable email addresses (e.g., tempmail.com, guerrillamail.com)', 'mailchk'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Block Scam Domains', 'mailchk'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="mailchk_block_scam_domains"
                                           value="1"
                                           <?php checked(get_option('mailchk_block_scam_domains', true)); ?>>
                                    <?php esc_html_e('Block emails from known scam and fraud domains', 'mailchk'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Block High Risk Emails', 'mailchk'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="mailchk_block_high_risk"
                                           value="1"
                                           <?php checked(get_option('mailchk_block_high_risk', true)); ?>>
                                    <?php esc_html_e('Block emails with high or critical risk scores', 'mailchk'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Validate Comment Emails', 'mailchk'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="mailchk_validate_comments"
                                           value="1"
                                           <?php checked(get_option('mailchk_validate_comments', false)); ?>>
                                    <?php esc_html_e('Validate email addresses in blog comments', 'mailchk'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Real-time Validation', 'mailchk'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="mailchk_realtime_validation"
                                           value="1"
                                           <?php checked(get_option('mailchk_realtime_validation', false)); ?>>
                                    <?php esc_html_e('Validate emails in real-time as users type (uses more API calls)', 'mailchk'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="mailchk_error_message"><?php esc_html_e('Error Message', 'mailchk'); ?></label>
                            </th>
                            <td>
                                <input type="text"
                                       id="mailchk_error_message"
                                       name="mailchk_error_message"
                                       value="<?php echo esc_attr(get_option('mailchk_error_message', __('Please use a valid email address. Disposable emails are not allowed.', 'mailchk'))); ?>"
                                       class="large-text">
                                <p class="description">
                                    <?php esc_html_e('The error message shown when an email is blocked.', 'mailchk'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Supported Integrations -->
                <div class="mailchk-card">
                    <h2><?php esc_html_e('Supported Integrations', 'mailchk'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Mailchk automatically validates emails in the following:', 'mailchk'); ?>
                    </p>
                    <ul class="mailchk-integrations-list">
                        <li>
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('WordPress Registration', 'mailchk'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('WooCommerce Checkout', 'mailchk'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('Contact Form 7', 'mailchk'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('Gravity Forms', 'mailchk'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('WPForms', 'mailchk'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php esc_html_e('Blog Comments (optional)', 'mailchk'); ?>
                        </li>
                    </ul>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>

        <div class="mailchk-settings-sidebar">
            <!-- Usage Stats -->
            <?php if ($has_api_key): ?>
            <div class="mailchk-card">
                <h3><?php esc_html_e('API Usage', 'mailchk'); ?></h3>
                <div id="mailchk-usage-stats">
                    <p><?php esc_html_e('Loading...', 'mailchk'); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Help & Support -->
            <div class="mailchk-card">
                <h3><?php esc_html_e('Help & Support', 'mailchk'); ?></h3>
                <ul>
                    <li>
                        <a href="https://mailchk.io/docs" target="_blank">
                            <?php esc_html_e('Documentation', 'mailchk'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="https://mailchk.io/docs/wordpress" target="_blank">
                            <?php esc_html_e('WordPress Guide', 'mailchk'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="https://mailchk.io/contact" target="_blank">
                            <?php esc_html_e('Contact Support', 'mailchk'); ?>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Pro Features -->
            <div class="mailchk-card mailchk-pro-card">
                <h3><?php esc_html_e('Upgrade to Pro', 'mailchk'); ?></h3>
                <ul>
                    <li><?php esc_html_e('10,000+ validations/month', 'mailchk'); ?></li>
                    <li><?php esc_html_e('Bulk validation support', 'mailchk'); ?></li>
                    <li><?php esc_html_e('Webhook notifications', 'mailchk'); ?></li>
                    <li><?php esc_html_e('Priority support', 'mailchk'); ?></li>
                </ul>
                <a href="https://mailchk.io/pricing" target="_blank" class="button button-primary">
                    <?php esc_html_e('Upgrade Now', 'mailchk'); ?>
                </a>
            </div>
        </div>
    </div>
</div>
