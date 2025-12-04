<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

/**
 * Server-side persistence (Google Sheets via Apps Script).
 */
class Store
{
    public static function push_to_sheets(string $order_id, array $d): bool
    {
        $url = trim((string) Settings::apps_script_url());
        if ($url === '') {
            error_log('[Subs/Store] Apps Script URL missing (subscriptions_apps_script_url / trial_apps_script_url are empty).');
            return false;
        }

        $payload = [
            'action'         => 'addSubscription',
            'target'         => 'Subscriptions',
            'order_id'       => $order_id,
            'nombre'         => (string)($d['name'] ?? ''),
            'email'          => (string)($d['email'] ?? ''),
            'whatsapp'       => (string)($d['whatsapp'] ?? ''),
            'device'         => (string)($d['device'] ?? ''),
            'notas'          => (string)($d['notes'] ?? ''),
            'status'         => 'Pending',
            'months'         => (string)($d['months'] ?? ''),
            'devices'        => (string)($d['devices'] ?? ''),
            'plan_key'       => (string)($d['plan_key'] ?? ''),
            'payment_method' => (string)($d['payment_method'] ?? 'paypal'),
            'currency_code'  => (string)($d['currency_code'] ?? ''),
            'price_local'    => (string)($d['price_local'] ?? ''),
            'site'           => home_url('/'),
            'locale'         => (string)($d['locale'] ?? 'us'),
        ];

        $resp = wp_remote_post($url, [
            'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
            'timeout' => 20,
            'body'    => wp_json_encode($payload),
        ]);

        if (is_wp_error($resp)) {
            error_log('[Subs/Store] WP_Error posting to Apps Script: ' . $resp->get_error_message());
            return false;
        }

        $code = (int) wp_remote_retrieve_response_code($resp);
        $body = (string) wp_remote_retrieve_body($resp);

        if ($code !== 200) {
            error_log('[Subs/Store] Apps Script HTTP ' . $code . ' — Body: ' . substr($body, 0, 800));
            return false;
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            error_log('[Subs/Store] Apps Script returned non-JSON: ' . substr($body, 0, 800));
            return false;
        }

        $ok = (string)($json['result'] ?? '') === 'added';
        if (!$ok) {
            error_log('[Subs/Store] Apps Script JSON but result != "added": ' . substr($body, 0, 800));
        }
        return $ok;
    }
}
