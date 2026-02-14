<?php
/**
 * Plugin Name: Mailchk Email Validation
 * Plugin URI: https://mailchk.io/integrations/wordpress
 * Description: Validate email addresses in real-time to prevent fake signups. Detects disposable, temporary, and invalid emails.
 * Version: 1.1.0
 * Author: Mailchk
 * Author URI: https://mailchk.io
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mailchk
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('MAILCHK_VERSION', '1.1.0');
define('MAILCHK_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MAILCHK_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MAILCHK_API_URL', 'https://api.mailchk.io/v1');

/**
 * Main Mailchk Plugin Class
 */
class Mailchk_Plugin {

    /**
     * Singleton instance
     */
    private static $instance = null;

    /**
     * API Key
     */
    private $api_key = '';

    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->api_key = get_option('mailchk_api_key', '');

        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));

        // Validation hooks
        if (!empty($this->api_key)) {
            // WordPress registration
            add_filter('registration_errors', array($this, 'validate_registration_email'), 10, 3);

            // WooCommerce checkout
            add_action('woocommerce_checkout_process', array($this, 'validate_woocommerce_email'));

            // Contact Form 7
            add_filter('wpcf7_validate_email*', array($this, 'validate_cf7_email'), 20, 2);
            add_filter('wpcf7_validate_email', array($this, 'validate_cf7_email'), 20, 2);

            // Gravity Forms
            add_filter('gform_field_validation', array($this, 'validate_gravity_forms_email'), 10, 4);

            // WPForms
            add_filter('wpforms_process_filter', array($this, 'validate_wpforms_email'), 10, 3);

            // Comment form
            if (get_option('mailchk_validate_comments', false)) {
                add_filter('preprocess_comment', array($this, 'validate_comment_email'));
            }
        }

        // AJAX handlers
        add_action('wp_ajax_mailchk_validate', array($this, 'ajax_validate'));
        add_action('wp_ajax_nopriv_mailchk_validate', array($this, 'ajax_validate'));
        add_action('wp_ajax_mailchk_test_connection', array($this, 'ajax_test_connection'));

        // Enqueue frontend scripts if needed
        if (get_option('mailchk_realtime_validation', false)) {
            add_action('wp_enqueue_scripts', array($this, 'frontend_enqueue_scripts'));
        }
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            __('Mailchk Settings', 'mailchk'),
            __('Mailchk', 'mailchk'),
            'manage_options',
            'mailchk',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('mailchk_settings', 'mailchk_api_key', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        register_setting('mailchk_settings', 'mailchk_block_disposable', array(
            'sanitize_callback' => 'absint',
            'default' => 1
        ));
        register_setting('mailchk_settings', 'mailchk_block_scam_domains', array(
            'sanitize_callback' => 'absint',
            'default' => 1
        ));
        register_setting('mailchk_settings', 'mailchk_block_high_risk', array(
            'sanitize_callback' => 'absint',
            'default' => 1
        ));
        register_setting('mailchk_settings', 'mailchk_validate_comments', array(
            'sanitize_callback' => 'absint',
            'default' => 0
        ));
        register_setting('mailchk_settings', 'mailchk_realtime_validation', array(
            'sanitize_callback' => 'absint',
            'default' => 0
        ));
        register_setting('mailchk_settings', 'mailchk_error_message', array(
            'sanitize_callback' => 'sanitize_text_field',
            'default' => __('Please use a valid email address. Disposable emails are not allowed.', 'mailchk')
        ));
    }

    /**
     * Admin scripts
     */
    public function admin_enqueue_scripts($hook) {
        if ('settings_page_mailchk' !== $hook) {
            return;
        }

        wp_enqueue_style(
            'mailchk-admin',
            MAILCHK_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            MAILCHK_VERSION
        );

        wp_enqueue_script(
            'mailchk-admin',
            MAILCHK_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            MAILCHK_VERSION,
            true
        );

        wp_localize_script('mailchk-admin', 'mailchkAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mailchk_admin_nonce'),
            'strings' => array(
                'testing' => __('Testing connection...', 'mailchk'),
                'success' => __('Connection successful!', 'mailchk'),
                'error' => __('Connection failed. Please check your API key.', 'mailchk')
            )
        ));
    }

    /**
     * Frontend scripts
     */
    public function frontend_enqueue_scripts() {
        wp_enqueue_script(
            'mailchk-frontend',
            MAILCHK_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            MAILCHK_VERSION,
            true
        );

        wp_localize_script('mailchk-frontend', 'mailchkFrontend', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mailchk_frontend_nonce'),
            'errorMessage' => get_option('mailchk_error_message', __('Please use a valid email address.', 'mailchk'))
        ));
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        include MAILCHK_PLUGIN_DIR . 'templates/settings.php';
    }

    /**
     * Validate email via API
     */
    public function validate_email($email) {
        if (empty($this->api_key)) {
            return array('valid' => true, 'error' => 'No API key configured');
        }

        $email = sanitize_email($email);
        if (empty($email)) {
            return array('valid' => false, 'error' => 'Invalid email format');
        }

        // Check cache first
        $cache_key = 'mailchk_' . md5($email);
        $cached = get_transient($cache_key);
        if (false !== $cached) {
            return $cached;
        }

        // Make API request
        $response = wp_remote_post(MAILCHK_API_URL . '/check', array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-API-Key' => $this->api_key,
                'User-Agent' => 'mailchk-wordpress/' . MAILCHK_VERSION
            ),
            'body' => wp_json_encode(array('email' => $email))
        ));

        if (is_wp_error($response)) {
            return array('valid' => true, 'error' => $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);

        if ($code !== 200 || !is_array($result) || isset($result['error'])) {
            return array('valid' => true, 'error' => $result['error'] ?? 'Unknown error');
        }

        // Cache for 24 hours
        set_transient($cache_key, $result, DAY_IN_SECONDS);

        return $result;
    }

    /**
     * Check if email should be blocked
     */
    public function should_block_email($result) {
        if (!is_array($result) || isset($result['error'])) {
            return false;
        }

        // Block invalid emails
        if (isset($result['valid']) && !$result['valid']) {
            return true;
        }

        // Block disposable emails
        if (get_option('mailchk_block_disposable', true) && !empty($result['disposable'])) {
            return true;
        }

        // Block scam domain emails
        if (get_option('mailchk_block_scam_domains', true) && !empty($result['scam_domain'])) {
            return true;
        }

        // Block high risk emails
        if (get_option('mailchk_block_high_risk', true)) {
            if (isset($result['risk_score']) && in_array($result['risk_score'], array('high', 'critical'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get error message
     */
    public function get_error_message() {
        return get_option(
            'mailchk_error_message',
            __('Please use a valid email address. Disposable emails are not allowed.', 'mailchk')
        );
    }

    /**
     * Validate WordPress registration email
     */
    public function validate_registration_email($errors, $sanitized_user_login, $user_email) {
        $result = $this->validate_email($user_email);

        if ($this->should_block_email($result)) {
            $errors->add('invalid_email', $this->get_error_message());
        }

        return $errors;
    }

    /**
     * Validate WooCommerce checkout email
     */
    public function validate_woocommerce_email() {
        if (!isset($_POST['billing_email'])) {
            return;
        }

        $email = sanitize_email($_POST['billing_email']);
        $result = $this->validate_email($email);

        if ($this->should_block_email($result)) {
            wc_add_notice($this->get_error_message(), 'error');
        }
    }

    /**
     * Validate Contact Form 7 email
     */
    public function validate_cf7_email($result, $tag) {
        $email = isset($_POST[$tag->name]) ? sanitize_email($_POST[$tag->name]) : '';

        if (empty($email)) {
            return $result;
        }

        $validation = $this->validate_email($email);

        if ($this->should_block_email($validation)) {
            $result->invalidate($tag, $this->get_error_message());
        }

        return $result;
    }

    /**
     * Validate Gravity Forms email
     */
    public function validate_gravity_forms_email($result, $value, $form, $field) {
        if ($field->type !== 'email') {
            return $result;
        }

        $email = is_array($value) ? $value[0] : $value;
        $validation = $this->validate_email($email);

        if ($this->should_block_email($validation)) {
            $result['is_valid'] = false;
            $result['message'] = $this->get_error_message();
        }

        return $result;
    }

    /**
     * Validate WPForms email
     */
    public function validate_wpforms_email($fields, $entry, $form_data) {
        foreach ($fields as $field_id => $field) {
            if ($field['type'] === 'email' && !empty($field['value'])) {
                $validation = $this->validate_email($field['value']);

                if ($this->should_block_email($validation)) {
                    wpforms()->process->errors[$form_data['id']][$field_id] = $this->get_error_message();
                }
            }
        }

        return $fields;
    }

    /**
     * Validate comment email
     */
    public function validate_comment_email($commentdata) {
        if (empty($commentdata['comment_author_email'])) {
            return $commentdata;
        }

        $result = $this->validate_email($commentdata['comment_author_email']);

        if ($this->should_block_email($result)) {
            wp_die(
                $this->get_error_message(),
                __('Email Validation Error', 'mailchk'),
                array('back_link' => true)
            );
        }

        return $commentdata;
    }

    /**
     * AJAX validate email
     */
    public function ajax_validate() {
        check_ajax_referer('mailchk_frontend_nonce', 'nonce');

        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';

        if (empty($email)) {
            wp_send_json_error(array('message' => __('Email is required', 'mailchk')));
        }

        $result = $this->validate_email($email);
        $should_block = $this->should_block_email($result);

        wp_send_json_success(array(
            'valid' => !$should_block,
            'result' => $result,
            'message' => $should_block ? $this->get_error_message() : ''
        ));
    }

    /**
     * AJAX test connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('mailchk_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized', 'mailchk')));
        }

        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';

        if (empty($api_key)) {
            wp_send_json_error(array('message' => __('API key is required', 'mailchk')));
        }

        // Test the API connection
        $response = wp_remote_post(MAILCHK_API_URL . '/check', array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-API-Key' => $api_key,
                'User-Agent' => 'mailchk-wordpress/' . MAILCHK_VERSION
            ),
            'body' => wp_json_encode(array('email' => 'test@example.com'))
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code === 401) {
            wp_send_json_error(array('message' => __('Invalid API key', 'mailchk')));
        }

        if ($code !== 200 || !is_array($data) || isset($data['error'])) {
            wp_send_json_error(array('message' => $data['error'] ?? __('Unknown error', 'mailchk')));
        }

        wp_send_json_success(array('message' => __('Connection successful!', 'mailchk')));
    }

    /**
     * Plugin activation
     */
    public static function activate() {
        // Set default options
        add_option('mailchk_block_disposable', 1);
        add_option('mailchk_block_scam_domains', 1);
        add_option('mailchk_block_high_risk', 1);
        add_option('mailchk_validate_comments', 0);
        add_option('mailchk_realtime_validation', 0);
        add_option('mailchk_error_message', __('Please use a valid email address. Disposable emails are not allowed.', 'mailchk'));
    }

    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        // Clean up transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_mailchk_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_mailchk_%'");
    }
}

// Activation/Deactivation hooks
register_activation_hook(__FILE__, array('Mailchk_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('Mailchk_Plugin', 'deactivate'));

// Initialize plugin
add_action('plugins_loaded', array('Mailchk_Plugin', 'get_instance'));
