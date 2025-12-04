<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

class Telegram
{
    public static function send(string $order_id, array $order): bool
    {
        $token = trim((string) Settings::telegram_bot_token());
        $chat  = trim((string) Settings::telegram_chat_id());
        if ($token === '' || $chat === '') {
            error_log('[Subs/Telegram] Missing token or chat id — token set? chat id set? (Customizer → Subscriptions)');
            return false;
        }

        $site = Settings::site_url();

        // Defensive clean (avoid odd markdown characters breaking the message)
        $name = isset($order['name']) ? sanitize_text_field((string)$order['name']) : '';

        // === First line changed as requested ===
        $msg  = 'Streaming TOP Order ' . $order_id . ' From ' . $name . "\n";
        // =======================================

        $msg .= "━━━━━━━━━━━━━━\n";
        $msg .= "🆔 Order: #{$order_id}\n";
        $msg .= "👤 Name: " . $name . "\n";
        $msg .= "✉️ Email: " . ((string)($order['email'] ?? '')) . "\n";
        if (!empty($order['whatsapp'])) $msg .= "📱 WhatsApp: " . ((string)$order['whatsapp']) . "\n";
        if (!empty($order['device']))   $msg .= "💻 Device: " . ((string)$order['device']) . "\n";
        $msg .= "🗓 Plan: " . ((string)($order['months'] ?? '12')) . " months — x" . ((string)($order['devices'] ?? '1')) . " devices\n";
        if (!empty($order['price_local']) && !empty($order['currency_code'])) {
            $msg .= "💰 Total: " . ((string)$order['currency_code']) . " " . ((string)$order['price_local']) . "\n";
        }
        $msg .= "💳 Payment: " . ((string)($order['payment_method'] ?? 'paypal')) . "\n";
        if (!empty($order['notes'])) $msg .= "📝 Notes: " . trim((string)$order['notes']) . "\n";
        $msg .= "━━━━━━━━━━━━━━\n";
        $msg .= "🌐 Site: {$site}\n";
        $msg .= "🌍 Locale: " . ((string)($order['locale'] ?? 'us')) . "\n";

        $resp = wp_remote_post("https://api.telegram.org/bot{$token}/sendMessage", [
            'timeout' => 15,
            'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
            // We’re not relying on Markdown formatting here anymore, but leaving it is harmless.
            'body'    => wp_json_encode(['chat_id'=>$chat,'text'=>$msg,'parse_mode'=>'Markdown']),
        ]);

        if (is_wp_error($resp)) {
            error_log('[Subs/Telegram] WP_Error: ' . $resp->get_error_message());
            return false;
        }

        $code = (int) wp_remote_retrieve_response_code($resp);
        if ($code !== 200) {
            error_log('[Subs/Telegram] HTTP ' . $code . ' — Body: ' . substr((string) wp_remote_retrieve_body($resp), 0, 800));
            return false;
        }

        return true;
    }

    public static function test(): void
    {
        @header('Content-Type: application/json; charset=utf-8');
        $ok = self::send((string) (int) (time()%100000), [
            'name'=>'Tester','email'=>get_option('admin_email'),
            'months'=>12,'devices'=>1,'locale'=>'us','payment_method'=>'paypal'
        ]);
        echo wp_json_encode(['ok'=>$ok]); wp_die();
    }
}
