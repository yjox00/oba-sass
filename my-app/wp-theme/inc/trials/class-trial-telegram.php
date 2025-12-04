<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

class Trial_Telegram {
  public static function notify_admin(array $data, string $order_id): bool {
    $token = trim((string) Trial_Settings::g('trial_telegram_token', ''));
    $chat  = trim((string) Trial_Settings::g('trial_telegram_chat_id', ''));
    if (!$token || !$chat) return false;

    $site = home_url('/');
    $text = "📩 New Trial Request #{$order_id}\n"
          . "👤 Name: {$data['name']}\n"
          . "✉️ Email: {$data['email']}\n"
          . "📱 WhatsApp: {$data['whatsapp']}\n"
          . "💻 Device: {$data['device']}\n"
          . "📝 Notes: ".($data['notes'] ? $data['notes'] : '—')."\n"
          . "🌐 From: {$site}\n"
          . "🔖 Status: Trial";

    $r = wp_remote_post("https://api.telegram.org/bot{$token}/sendMessage", [
      'timeout'=> 10,
      'body'   => ['chat_id'=>$chat, 'text'=>$text, 'parse_mode'=>'HTML']
    ]);
    return !is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200;
  }
}
