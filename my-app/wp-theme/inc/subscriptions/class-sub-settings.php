<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

class Settings
{
    /** Google Apps Script URL (Subs -> Trials) */
    public static function apps_script_url(): string {
        $v = trim((string) get_theme_mod('subscriptions_apps_script_url', ''));
        if ($v === '') $v = trim((string) get_theme_mod('trial_apps_script_url', ''));
        return $v;
    }

    /** Admin notification email */
    public static function admin_email(): string {
        $v = trim((string) get_theme_mod('subscriptions_admin_email', ''));
        if ($v === '') $v = trim((string) get_theme_mod('orders_admin_email', ''));
        if ($v === '') $v = trim((string) get_theme_mod('trial_admin_email', ''));
        if ($v === '') $v = (string) get_option('admin_email');
        return $v;
    }

    /** From email */
    public static function from_email(): string {
        $v = trim((string) get_theme_mod('subscriptions_from_email', ''));
        if ($v === '') $v = 'contact@streamingtop.com';
        return $v;
    }

    /** From name */
    public static function from_name(): string {
        return wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    }

    /** Email logo */
    public static function email_logo_url(): string {
        return get_stylesheet_directory_uri() . '/assets/img/logo.png';
    }

    /** Telegram */
    public static function telegram_bot_token(): string {
        $v = trim((string) get_theme_mod('subscriptions_tg_bot_token', ''));
        if ($v === '') $v = trim((string) get_theme_mod('trial_tg_bot_token', ''));
        return $v;
    }
    public static function telegram_chat_id(): string {
        $v = trim((string) get_theme_mod('subscriptions_tg_chat_id', ''));
        if ($v === '') $v = trim((string) get_theme_mod('trial_tg_chat_id', ''));
        return $v;
    }

    /** Site URL */
    public static function site_url(): string {
        return home_url('/');
    }

    /** Thanks URL (locale-aware) */
    public static function thanks_url(?string $locale = null): string {
        $explicit = trim((string) get_theme_mod('subscriptions_thanks_url', ''));
        if ($explicit !== '') return esc_url_raw($explicit);

        if (function_exists('webtv_tx_or') && $locale) {
            $slug = webtv_tx_or('checkout_thanks_slug', 'order-received', $locale);
        } elseif (function_exists('webtv_tx_or')) {
            $slug = webtv_tx_or('checkout_thanks_slug', 'order-received');
        } else {
            $slug = 'order-received';
        }

        $slug = sanitize_title_with_dashes($slug);
        return home_url('/' . ltrim($slug, '/'));
    }

    /* ---------- Payment links ---------- */

    public static function paypal_link(string $plan_key = ''): string {
        $plan_key = trim($plan_key);
        if ($plan_key !== '') {
            $v = trim((string) get_theme_mod("subs_paypal_link_{$plan_key}", ''));
            if ($v !== '') return esc_url_raw($v);
        }
        $fallback = trim((string) get_theme_mod('subs_paypal_link_default', ''));
        return $fallback !== '' ? esc_url_raw($fallback) : '';
    }

    public static function card_link(string $plan_key = ''): string {
        $plan_key = trim($plan_key);
        if ($plan_key !== '') {
            $v = trim((string) get_theme_mod("subs_card_link_{$plan_key}", ''));
            if ($v !== '') return esc_url_raw($v);
        }
        $fallback = trim((string) get_theme_mod('subs_card_link_default', ''));
        return $fallback !== '' ? esc_url_raw($fallback) : '';
    }

    public static function crypto_usdt_address(): string {
        return trim((string) get_theme_mod('subs_crypto_usdt_address', ''));
    }
    public static function crypto_btc_address(): string {
        return trim((string) get_theme_mod('subs_crypto_btc_address', ''));
    }

    /* ---------- FX & BTC price ---------- */

    /** Map like {"EUR":1.09,...} meaning 1 local unit × rate = USD */
    public static function fx_to_usd_map(): array {
        $raw = (string) get_theme_mod('subs_fx_to_usd_json', '');
        if ($raw !== '') {
            $a = json_decode($raw, true);
            if (is_array($a)) return $a;
        }
        // conservative defaults
        return [
            'USD'=>1.00, 'EUR'=>1.09, 'GBP'=>1.27, 'CAD'=>0.74, 'SEK'=>0.095, 'NOK'=>0.093
        ];
    }

    /** 1 USDT ~= 1 USD (allow override if needed) */
    public static function usd_to_usdt_rate(): float {
        return 1.0;
    }

    /** BTC price in USD (cached 5 min) */
    public static function btc_usd_price(): float {
        $cached = get_transient('webtv_subs_btc_usd');
        if ($cached !== false) return (float)$cached;

        $src = get_theme_mod('subs_btc_price_source', 'coingecko');
        $price = 0.0;

        if ($src === 'coingecko') {
            $resp = wp_remote_get('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd', ['timeout'=>12]);
            if (!is_wp_error($resp) && (int) wp_remote_retrieve_response_code($resp) === 200) {
                $j = json_decode(wp_remote_retrieve_body($resp), true);
                $price = (float) ($j['bitcoin']['usd'] ?? 0);
            }
        }

        if ($price <= 0) $price = (float) get_transient('webtv_subs_btc_usd_fallback') ?: 65000.0; // last known/fallback
        set_transient('webtv_subs_btc_usd', $price, 5 * MINUTE_IN_SECONDS);
        set_transient('webtv_subs_btc_usd_fallback', $price, 12 * HOUR_IN_SECONDS);
        return $price;
    }

    /** Convenience wrapper used by Mailer: get a payment link by method+plan_key */
    public static function payment_link(string $method, string $plan_key): string {
        $method = strtolower(trim($method));
        $plan_key = trim($plan_key);
        if ($method === 'paypal') {
            return self::paypal_link($plan_key);
        } elseif ($method === 'card') {
            return self::card_link($plan_key);
        }
        return '';
    }

    /** Convenience wrapper used by Mailer: get a crypto address by asset key */
    public static function crypto_address(string $asset): string {
        $asset = strtolower(trim($asset));
        if ($asset === 'usdt') return self::crypto_usdt_address();
        if ($asset === 'btc')  return self::crypto_btc_address();
        return '';
    }
}
