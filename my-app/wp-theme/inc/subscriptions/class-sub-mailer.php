<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

class Mailer
{
    /* =========================
     * i18n: locale + dictionary cache
     * ========================= */
    protected static string $LOCALE = 'us';
    protected static array  $DICT_CACHE = [];

    /** Set the active locale for this email (e.g. 'fr', 'de', 'es', 'us') */
    public static function set_locale(?string $locale): void {
        $loc = strtolower((string)$locale);
        if (!preg_match('/^[a-z]{2}$/', $loc)) $loc = 'us';
        self::$LOCALE = $loc;
    }

    /** Load dictionary for current locale (from helper or /i18n/{locale}.json) */
    protected static function load_dict(string $locale): array {
        if (isset(self::$DICT_CACHE[$locale])) return self::$DICT_CACHE[$locale];

        $dict = [];

        if (function_exists('webtv_get_translations')) {
            try {
                $maybe = webtv_get_translations($locale);
                if (is_array($maybe)) $dict = $maybe;
            } catch (\Throwable $e) {
                try {
                    $maybe = webtv_get_translations();
                    if (is_array($maybe)) $dict = $maybe;
                } catch (\Throwable $e2) {}
            }
        }

        if (empty($dict)) {
            $path = trailingslashit(get_stylesheet_directory()) . 'i18n/' . $locale . '.json';
            if (file_exists($path)) {
                $json = @file_get_contents($path);
                $maybe = json_decode((string)$json, true);
                if (is_array($maybe)) $dict = $maybe;
            }
        }

        self::$DICT_CACHE[$locale] = $dict;
        return $dict;
    }

    /** i18n helper */
    protected static function t(string $key, string $fallback): string {
        $loc = self::$LOCALE;

        if (function_exists('webtv_tx_or')) {
            try {
                $val = (string) webtv_tx_or($key, $fallback, $loc);
                if ($val !== '' && $val !== $key) return $val;
            } catch (\Throwable $e) {
                try {
                    $val = (string) webtv_tx_or($key, $fallback);
                    if ($val !== '' && $val !== $key) return $val;
                } catch (\Throwable $e2) {}
            }
        }

        if (function_exists('tx_or')) {
            try {
                $val = (string) tx_or($key, $fallback);
                if ($val !== '' && $val !== $key) return $val;
            } catch (\Throwable $e) {}
        }

        $dict = self::load_dict($loc);
        if (!empty($dict[$key])) {
            $val = (string) $dict[$key];
            if ($val !== '' && $val !== $key) return $val;
        }

        return $fallback;
    }

    /* =========================
     * Utilities
     * ========================= */

    /** Absolute URL to the logo — use the same apex URL as Trial mails */
    protected static function logo_url(): string {
        return 'https://streamingtop.com/email-logo.png';
    }

    /** From headers (hard-code contact@streamingtop.com) */
    protected static function headers(): array
    {
        $from_email = 'contact@streamingtop.com';
        $from_name  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);

        return [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
        ];
    }

    /** Money display helper */
    protected static function money(string $ccy, string $amt): string {
        return trim($ccy.' '.$amt);
    }

    protected static function to_usd(float $amount_local, string $currency_code): float {
        $code = strtoupper(trim($currency_code ?: 'USD'));
        if ($code === 'USD') return $amount_local;

        $fx_map = [
            'USD'=>1.00, 'EUR'=>0.92, 'GBP'=>0.78, 'CAD'=>1.36, 'SEK'=>10.50, 'NOK'=>10.80
        ];
        $json = (string) get_theme_mod('pricing_fx_rates_json', '');
        if ($json) {
            $maybe = json_decode($json, true);
            if (is_array($maybe)) $fx_map = array_merge($fx_map, $maybe);
        }

        $rate_local_to_usd = 1.0;
        if (isset($fx_map[$code]) && $fx_map[$code] > 0) {
            $rate_local_to_usd = 1.0 / (float)$fx_map[$code];
        }
        return $amount_local * $rate_local_to_usd;
    }

    /** Crypto amounts (USDT & BTC) */
    protected static function crypto_amounts(float $amount_local, string $currency_code): array {
        $usd = self::to_usd($amount_local, $currency_code);
        $usdt = $usd;

        $btc_price_usd = 60000.0; // fallback
        $resp = wp_remote_get('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd', ['timeout' => 8]);
        if (!is_wp_error($resp) && (int)wp_remote_retrieve_response_code($resp) === 200) {
            $json = json_decode(wp_remote_retrieve_body($resp), true);
            if (isset($json['bitcoin']['usd']) && (float)$json['bitcoin']['usd'] > 0) {
                $btc_price_usd = (float)$json['bitcoin']['usd'];
            }
        }

        $btc = $btc_price_usd > 0 ? ($usd / $btc_price_usd) : 0.0;

        return [
            'usdt' => number_format($usdt, 2, '.', ''),
            'btc'  => number_format($btc, 8, '.', ''),
        ];
    }

    protected static function plan_label(array $p): string {
        $m  = max(1, (int)($p['months']  ?? 12));
        $d  = max(1, (int)($p['devices'] ?? 1));
        $mw = self::t('months_word', 'months');
        return sprintf('%d %s, x%d %s', $m, $mw, $d, self::t('devices_word','devices'));
    }

    protected static function method_label(string $method): string {
        $method = strtolower($method);
        if ($method === 'paypal') return self::t('pay_paypal','PayPal');
        if ($method === 'card')   return self::t('pay_card','Credit Card');
        if ($method === 'crypto') return self::t('pay_crypto','Crypto');
        return ucfirst($method);
    }

    /** Email shell — same logo treatment as trials (left, height:26) */
    protected static function shell(string $title, string $content_html, string $footer_html): string
    {
        $brand = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $logo  = self::logo_url();

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>'.esc_html($title).'</title>
</head>
<body style="margin:0;padding:0;background:#0b0d12;color:#e9ecf6;font-family:Poppins,Arial,Helvetica,sans-serif;line-height:1.55">
  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#0b0d12">
    <tr>
      <td align="center" style="padding:56px 20px">
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:720px">
          <tr>
            <td style="background:linear-gradient(180deg,rgba(255,255,255,.10),rgba(255,255,255,.06));border:1px solid rgba(255,255,255,.18);border-radius:18px;padding:26px 28px 28px;color:#e9ecf6;">
              <div style="text-align:left;margin:0 0 16px">
                <img src="'.esc_url($logo).'" alt="'.esc_attr($brand).'" height="26" style="height:26px;width:auto;display:inline-block;border:0;outline:none;text-decoration:none">
              </div>
              '.$content_html.'
              <div style="height:18px;line-height:18px">&nbsp;</div>
              <div style="text-align:center;color:#cdd3f0;font-size:13px">'.$footer_html.'</div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
    }

    /* =========================
     * Admin
     * ========================= */

    public static function send_admin(string $order_id, array $p): bool
    {
        self::set_locale($p['locale'] ?? 'us');

        $to = trim((string) Settings::admin_email());
        if ($to === '' || !is_email($to)) {
            error_log('[Subs/Mailer] Admin email is empty or invalid.');
            return false;
        }

        $subject  = sprintf('[%s %s] #%s',
            wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
            self::t('order_word','Order'),
            $order_id
        );

        $label  = 'style="color:#cdd3f0;font-weight:700"';
        $value  = 'style="color:#e9ecf6"';

        $content  = '<h2 style="margin:.2rem 0 1rem;color:#e9ecf6">'.esc_html(self::t('subs_new_order','New Subscription Order')).'</h2>';
        $content .= '<p><span '.$label.'>'.esc_html(self::t('order_id_word','Order ID')).':</span> <span '.$value.'>#'.esc_html($order_id).'</span></p>';
        $content .= '<p><span '.$label.'>'.esc_html(self::t('form_name','Name')).':</span> <span '.$value.'>'.esc_html($p['name'] ?? '').'</span></p>';
        $content .= '<p><span '.$label.'>'.esc_html(self::t('form_email','Email')).':</span> <span '.$value.'>'.esc_html($p['email'] ?? '').'</span></p>';
        if (!empty($p['whatsapp'])) $content .= '<p><span '.$label.'>WhatsApp:</span> <span '.$value.'>'.esc_html($p['whatsapp']).'</span></p>';
        if (!empty($p['device']))   $content .= '<p><span '.$label.'>'.esc_html(self::t('form_device','Device')).':</span> <span '.$value.'>'.esc_html($p['device']).'</span></p>';

        $content .= '<p><span '.$label.'>'.esc_html(self::t('plan_word','Plan')).':</span> <span '.$value.'>'.esc_html(self::plan_label($p)).'</span></p>';
        $content .= '<p><span '.$label.'>'.esc_html(self::t('payment_word','Payment')).':</span> <span '.$value.'>'.esc_html(self::method_label($p['payment_method'] ?? '')).'</span></p>';

        if (!empty($p['price_local']) && !empty($p['currency_code'])) {
            $content .= '<p><span '.$label.'>'.esc_html(self::t('total_word','Total')).':</span> <span '.$value.'>'
                      . esc_html(self::money((string)$p['currency_code'], (string)$p['price_local'])) . '</span></p>';
        }
        if (!empty($p['notes'])) {
            $content .= '<p><span '.$label.'>'.esc_html(self::t('form_notes','Notes')).':</span><br><span '.$value.'>'.nl2br(esc_html($p['notes'])).'</span></p>';
        }
        $content .= '<hr><p style="opacity:.85;font-size:12px"><small>Site: '.esc_html(Settings::site_url())
                 .' • Locale: '.esc_html($p['locale'] ?? 'us').'</small></p>';

        $html = self::shell($subject, $content, esc_html(Settings::site_url()));

        add_action('wp_mail_failed', function($wp_error){
            error_log('subs_admin_mail_failed: ' . print_r($wp_error->get_error_message(), true));
        });

        $sent = wp_mail($to, $subject, $html, self::headers());
        if (!$sent) error_log('[Subs/Mailer] wp_mail(to admin) returned false.');
        return (bool) $sent;
    }

    /* =========================
     * User
     * ========================= */

    public static function send_user(string $order_id, array $p): bool
    {
        self::set_locale($p['locale'] ?? 'us');

        $to = sanitize_email($p['email'] ?? '');
        if (!$to || !is_email($to)) return false;

        $brand   = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $subject = sprintf('%s — %s #%s', $brand, self::t('order_id_word','Order ID'), $order_id);

        $method   = strtolower(trim($p['payment_method'] ?? 'paypal'));
        $plan_key = (string)($p['plan_key'] ?? '12m_1');

        $ccy  = (string)($p['currency_code'] ?? 'USD');
        $amtL = (float)  ($p['price_local']  ?? 0);
        $amtS = number_format($amtL, 2, '.', '');

        $dear  = sprintf('%s %s,', self::t('email_dear','Dear'), esc_html($p['name'] ?? ''));
        $hdr   = '<p style="margin:.3rem 0 1rem;font-weight:600">'.esc_html(self::t('payment_instructions','Payment instructions')).'</p>';

        $instructions = '';
        if ($method === 'paypal' || $method === 'card') {
            $link = '';
            if (method_exists(Settings::class, 'payment_link')) {
                $link = (string) Settings::payment_link($method, $plan_key);
            }
            $methodLabel = $method === 'paypal'
                ? self::t('pay_paypal','PayPal')
                : self::t('pay_card','Credit Card');

            $instructions .= '<p style="margin:0 0 10px">'.esc_html(
                sprintf(self::t('pay_cc_text','To complete payment using %s, make the purchase in the following link:'), $methodLabel)
            ).'</p>';

            if ($link) {
                $instructions .= '<p style="margin:0 0 14px"><a href="'.esc_url($link).'" target="_blank" style="color:#aeb8ff;text-decoration:underline">'.esc_html($link).'</a></p>';
            } else {
                $instructions .= '<p style="margin:0 0 14px;color:#f1b0b7">'.esc_html(self::t('pay_link_missing','Payment link not set. Our team will contact you to complete the payment.')).'</p>';
            }
        } else {
            $amts  = self::crypto_amounts($amtL, $ccy);
            $usdtA = $amts['usdt'];
            $btcA  = $amts['btc'];

            $usdtAddr = method_exists(Settings::class, 'crypto_address') ? (string) Settings::crypto_address('usdt') : '';
            $btcAddr  = method_exists(Settings::class, 'crypto_address') ? (string) Settings::crypto_address('btc')  : '';

            if ($usdtAddr) {
                $instructions .= '<p style="margin:0 0 8px">'.sprintf(
                    '%s <strong>%s USDT</strong> %s',
                    esc_html(self::t('pay_send','Send')),
                    esc_html($usdtA),
                    esc_html(self::t('to_this_address','to this address:'))
                ).'</p>';
                $instructions .= '<div style="background:#101424;border:1px solid rgba(255,255,255,.14);border-radius:10px;padding:10px 12px;margin:6px 0 14px;color:#dfe3ff">'.esc_html($usdtAddr).'</div>';
            }

            if ($btcAddr) {
                $instructions .= '<p style="margin:0 0 8px">'.sprintf(
                    '%s <strong>%s BTC</strong> %s',
                    esc_html(self::t('or_send','Or send')),
                    esc_html($btcA),
                    esc_html(self::t('to_btc_wallet','to the following Bitcoin wallet address:'))
                ).'</p>';
                $instructions .= '<div style="background:#101424;border:1px solid rgba(255,255,255,.14);border-radius:10px;padding:10px 12px;margin:6px 0 14px;color:#dfe3ff">'.esc_html($btcAddr).'</div>';
            }
        }

        $after = '<p style="margin:0 0 18px">'.esc_html(self::t('after_pay_reply','After paying, reply to this email with your proof for fast delivery.')).'</p>';

        // Summary
        $sum_title = sprintf('%s — %s: #%s', $brand, self::t('order_id_word','Order ID'), $order_id);
        $plan_text = self::plan_label($p);
        $pay_text  = self::method_label($method);
        $total_txt = self::money($ccy, $amtS);

        $summary = '
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:8px 0 16px;border-collapse:separate;border-spacing:0">
          <tr>
            <td colspan="2" style="background:#121728;border:1px solid rgba(255,255,255,.14);border-bottom:0;border-radius:12px 12px 0 0;padding:12px 14px;font-weight:700">'.esc_html($sum_title).'</td>
          </tr>
          <tr>
            <td style="background:#0f1424;border-left:1px solid rgba(255,255,255,.14);padding:10px 14px;color:#cdd3f0">'.esc_html(self::t('plan_word','Plan')).'</td>
            <td style="background:#0f1424;border-right:1px solid rgba(255,255,255,.14);padding:10px 14px;text-align:right;font-weight:700">'.esc_html($plan_text).'</td>
          </tr>
          <tr>
            <td style="background:#0f1424;border-left:1px solid rgba(255,255,255,.14);padding:10px 14px;color:#cdd3f0">'.esc_html(self::t('payment_word','Payment')).'</td>
            <td style="background:#0f1424;border-right:1px solid rgba(255,255,255,.14);padding:10px 14px;text-align:right;font-weight:700">'.esc_html($pay_text).'</td>
          </tr>
          <tr>
            <td style="background:#0f1424;border-left:1px solid rgba(255,255,255,.14);padding:10px 14px;color:#cdd3f0;border-radius:0 0 0 12px">'.esc_html(self::t('total_word','Total')).'</td>
            <td style="background:#0f1424;border-right:1px solid rgba(255,255,255,.14);padding:10px 14px;text-align:right;font-weight:700;border-radius:0 0 12px 0">'.esc_html($total_txt).'</td>
          </tr>
        </table>';

        // Support WhatsApp (NOT the buyer’s)
        $wa_public = '';
        if (method_exists(Settings::class, 'support_whatsapp')) {
            $wa_public = (string) Settings::support_whatsapp();
        }
        if ($wa_public === '') {
            $wa_public = (string) get_theme_mod('trial_public_whatsapp', '');
        }
        $wa_digits = preg_replace('/\D+/', '', $wa_public);
        $wa_href   = $wa_digits ? 'https://wa.me/'.$wa_digits : '';

        $footer = 'Email: <a href="mailto:contact@streamingtop.com" style="color:#aeb8ff;text-decoration:underline">contact@streamingtop.com</a>';
        if ($wa_href) {
            $footer .= '<br>WhatsApp: <a href="'.esc_url($wa_href).'" style="color:#aeb8ff;text-decoration:underline">+'.esc_html($wa_digits).'</a>';
        }
        $footer .= '<br><a href="'.esc_url(Settings::site_url()).'" style="color:#aeb8ff;text-decoration:underline">'.esc_html(Settings::site_url()).'</a>';

        $content = '<p style="margin:0 0 10px">'. $dear .'</p>'
                 . $hdr
                 . $instructions
                 . $after
                 . $summary
                 . '
        <p style="margin:14px 0 6px;font-weight:700">'.esc_html(self::t('what_next','What happens next')).'</p>
        <ol style="margin:0 0 0 18px;padding:0;color:#d7dbff">
          <li>'.esc_html(self::t('next_verify','We verify your payment and prepare your activation details.')).'</li>
          <li>'.esc_html(self::t('next_email','You’ll receive your IP-TV credentials by email (and WhatsApp if provided).')).'</li>
          <li>'.esc_html(self::t('next_login','Follow the instructions to log in on your device of choice.')).'</li>
        </ol>';

        $html = self::shell($subject, $content, $footer);

        add_action('wp_mail_failed', function($wp_error){
            error_log('subs_user_mail_failed: ' . print_r($wp_error->get_error_message(), true));
        });

        $sent = wp_mail($to, $subject, $html, self::headers());
        if (!$sent) error_log('[Subs/Mailer] wp_mail(to user) returned false.');
        return (bool) $sent;
    }
}
