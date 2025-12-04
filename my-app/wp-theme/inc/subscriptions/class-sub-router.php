<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

/**
 * Checkout router: validate → store → email → telegram → JSON
 */
class Router {

    /** WordPress AJAX hook target */
    public static function handle(): void {
        self::submit();
    }

    /**
     * Get next GLOBAL order number (shared across all locales/sub-sites).
     * - Uses network options when multisite is enabled.
     * - Falls back to regular options on single-site.
     * - Starts at 1150.
     * - Includes a tiny cache-based mutex to reduce race conditions.
     */
    protected static function next_global_order_number(): int {
        $key      = 'webtv_subs_next_order_global';
        $seed     = 1150;
        $lock_key = $key . '_lock';
        $got_lock = false;

        // Try to acquire a short-lived lock (if object cache is available)
        if (function_exists('wp_cache_add')) {
            $attempts = 6; // ~300ms total
            while ($attempts-- > 0) {
                if (wp_cache_add($lock_key, 1, '', 1)) { // TTL 1 second
                    $got_lock = true;
                    break;
                }
                usleep(50_000); // 50ms
            }
        }

        if (is_multisite()) {
            $next = (int) get_network_option(null, $key, $seed);
            if ($next < $seed) $next = $seed;
            $order = $next;
            update_network_option(null, $key, $next + 1);
        } else {
            $next = (int) get_option($key, $seed);
            if ($next < $seed) $next = $seed;
            $order = $next;
            update_option($key, $next + 1, false);
        }

        if ($got_lock && function_exists('wp_cache_delete')) {
            wp_cache_delete($lock_key);
        }

        return (int) $order;
    }

    public static function submit(): void {
        // Build request safely
        $get = static function (string $k, $def = '') {
            return isset($_POST[$k]) ? wp_unslash($_POST[$k]) : $def;
        };

        $data = [
            'name'           => sanitize_text_field($get('name')),
            'email'          => sanitize_email($get('email')),
            'whatsapp'       => preg_replace('/[^+\d]/', '', (string) $get('whatsapp')),
            'device'         => sanitize_text_field($get('device')),
            'notes'          => wp_kses_post($get('notes')),
            'payment_method' => sanitize_text_field($get('payment_method', 'paypal')),
            'months'         => (int) $get('months', 12),
            'devices'        => (int) $get('devices', 1),
            'plan_key'       => sanitize_text_field($get('plan_key', '12m_1')),
            'currency_code'  => sanitize_text_field($get('currency_code', 'USD')),
            'price_local'    => sanitize_text_field($get('price_local', '')),
            'locale'         => sanitize_text_field($get('locale', 'us')), // keep posted locale
        ];

        // Validate (legacy validator)
        $errors = [];
        if (!class_exists('\WebTV_Sub_Validator')) {
            $errors['internal'] = 'Validator missing';
        } else {
            $res = \WebTV_Sub_Validator::validate($data);
            if (!($res['ok'] ?? false)) $errors = (array)($res['errors'] ?? []);
        }

        if (!empty($errors)) {
            wp_send_json(['success' => false, 'errors' => $errors], 400);
        }

        // ----- ORDER NUMBER (GLOBAL across locales; starts at 1150)
        $order_id = (string) self::next_global_order_number();

        // ----- Side effects
        $results = [
            'sheet'      => false,
            'admin_mail' => false,
            'user_mail'  => false,
            'telegram'   => false,
        ];

        try { $results['sheet'] = (bool) Store::push_to_sheets($order_id, $data); }
        catch (\Throwable $e) { error_log('[Subs] Sheets error: ' . $e->getMessage()); }

        try { $results['admin_mail'] = (bool) Mailer::send_admin($order_id, $data); }
        catch (\Throwable $e) { error_log('[Subs] Admin mail error: ' . $e->getMessage()); }

        try { $results['user_mail'] = (bool) Mailer::send_user($order_id, $data); }
        catch (\Throwable $e) { error_log('[Subs] User mail error: ' . $e->getMessage()); }

        try { $results['telegram'] = (bool) Telegram::send($order_id, $data); }
        catch (\Throwable $e) { error_log('[Subs] Telegram error: ' . $e->getMessage()); } // <-- FIXED here

        // Redirect
        $redirect = '';
        try {
            // Keep Settings::thanks_url() call without extra args for compatibility
            $redirect = (string) Settings::thanks_url();
        } catch (\Throwable $e) {
            $redirect = home_url('/order-received/');
        }

        wp_send_json_success([
            'order_id' => $order_id,
            'redirect' => $redirect,
            'results'  => $results,
        ]);
    }
}
