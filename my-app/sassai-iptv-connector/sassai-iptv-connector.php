<?php
/*
Plugin Name: SassAI IPTV Connector
Description: Connect your IPTV WordPress store to the SassAI SaaS backend. Handles trials, purchases, and store registration.
Version: 1.0.0
Author: SassAI
*/

if (!defined('ABSPATH')) {
    exit;
}

// Load dependencies
require_once plugin_dir_path(__FILE__) . 'includes/helpers.php';
require_once plugin_dir_path(__FILE__) . 'includes/api-client.php';
require_once plugin_dir_path(__FILE__) . 'includes/register-store.php';
require_once plugin_dir_path(__FILE__) . 'admin/settings-page.php';
require_once plugin_dir_path(__FILE__) . 'public/trial-form.php';
require_once plugin_dir_path(__FILE__) . 'public/buy-now-button.php';

// Activation: auto-register store and flush rewrites for /thank-you endpoint
register_activation_hook(__FILE__, 'sassai_register_store_on_activation');
register_activation_hook(__FILE__, function () {
    add_rewrite_rule('^thank-you/?$', 'index.php?sassai_thankyou=1', 'top');
    flush_rewrite_rules();
});

// Deactivation: clean rewrite rules
register_deactivation_hook(__FILE__, function () {
    sassai_unregister_store_on_deactivation();
    flush_rewrite_rules();
});

// Uninstall: ensure cleanup if plugin is deleted directly
register_uninstall_hook(__FILE__, 'sassai_unregister_store_on_deactivation');

// Admin settings menu
add_action('admin_menu', function () {
    add_menu_page(
        __('SassAI IPTV', 'sassai'),
        __('SassAI IPTV', 'sassai'),
        'manage_options',
        'sassai-iptv-connector',
        'sassai_render_settings_page',
        'dashicons-admin-generic',
        75
    );
});

// Query var for thank-you endpoint
add_filter('query_vars', function ($vars) {
    $vars[] = 'sassai_thankyou';
    $vars[] = 'sassai_invoice_pdf';
    return $vars;
});

add_action('template_redirect', function () {
    $invoiceId = get_query_var('sassai_invoice_pdf');
    if (!$invoiceId) {
        return;
    }

    $invoiceId = sanitize_text_field($invoiceId);
    $token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
    if ($invoiceId === '' || $token === '') {
        wp_die(__('Missing invoice reference or token.', 'sassai'), __('Invoice download', 'sassai'), ['response' => 400]);
    }

    $baseOption = sassai_get_option('sassai_base_url', 'http://localhost:3000/api');
    $apiBase = sassai_normalize_api_base($baseOption);
    $endpoint = trailingslashit($apiBase) . 'invoices/' . rawurlencode($invoiceId) . '/pdf';
    $endpoint = add_query_arg(['token' => $token], $endpoint);

    $response = wp_remote_get($endpoint, [
        'timeout' => 30,
        'headers' => ['Accept' => 'application/pdf'],
    ]);

    if (is_wp_error($response)) {
        wp_die(
            sprintf(
                /* translators: %s is the error message */
                __('Unable to fetch invoice PDF: %s', 'sassai'),
                esc_html($response->get_error_message())
            ),
            __('Invoice download', 'sassai'),
            ['response' => 502]
        );
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    if ($code !== 200 || empty($body)) {
        wp_die(
            __('The invoice PDF is not available right now. Please try again later.', 'sassai'),
            __('Invoice download', 'sassai'),
            ['response' => 502]
        );
    }

    $filename = sprintf('invoice-%s.pdf', strtoupper(substr($invoiceId, -6)));

    nocache_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . sanitize_file_name($filename) . '"');
    header('Content-Length: ' . strlen($body));

    echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
});

// Template redirect for /thank-you
add_action('template_redirect', function () {
    $isThankYou = intval(get_query_var('sassai_thankyou')) === 1;
    $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($isThankYou || $path === 'thank-you') {
        // Check if theme has a custom template
        $template = locate_template(['page-order-received.php']);
        if ($template) {
            status_header(200);
            load_template($template);
            exit;
        }

        $session = isset($_GET['session']) ? sanitize_text_field(wp_unslash($_GET['session'])) : '';
        status_header(200);
        nocache_headers();
        echo sassai_render_thank_you_page($session);
        exit;
    }
});

// Shortcodes
add_shortcode('sassai_trial_form', 'sassai_trial_form_shortcode');
add_shortcode('sassai_buy', 'sassai_buy_now_shortcode');
