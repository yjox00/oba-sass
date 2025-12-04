<?php

if (!defined('ABSPATH')) {
    exit;
}

function sassai_get_option($key, $default = '')
{
    $value = get_option($key, $default);
    return is_string($value) ? $value : $default;
}

function sassai_render_notice($message, $type = 'updated')
{
    return '<div class="' . esc_attr($type) . ' notice"><p>' . esc_html($message) . '</p></div>';
}

function sassai_get_domain()
{
    // Use full home URL (host + path) for local installs like http://localhost/reyiptv
    $home = untrailingslashit(home_url());
    return $home;
}

function sassai_normalize_api_base($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $value = untrailingslashit($value);
    if (!preg_match('#/api$#i', $value)) {
        $value .= '/api';
    }
    return $value;
}

function sassai_trim_api_suffix_for_display($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    return preg_replace('#/api/?$#i', '', untrailingslashit($value));
}

function sassai_render_thank_you_page($session)
{
    $client = new SassAI_API_Client();
    $details = null;

    if (!empty($session)) {
        $response = wp_remote_get(
            $client->get_base_url() . '/checkout?session=' . rawurlencode($session),
            ['timeout' => 10]
        );
        if (!is_wp_error($response)) {
            $body = wp_remote_retrieve_body($response);
            $details = json_decode($body, true);
        }
    }

    $name = $details['customer'] ?? 'Customer';
    $plan = $details['plan'] ?? 'Subscription';
    $credentials = $details['credentials'] ?? [];
    $invoice = $details['invoice_url'] ?? '#';
    $login = home_url('/user');

    ob_start();
    ?>
    <div style="max-width:720px;margin:40px auto;padding:32px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;font-family:Inter,Arial,sans-serif;">
        <h1 style="font-size:28px;margin:0 0 12px;font-weight:800;">Thank you, <?php echo esc_html($name); ?>!</h1>
        <p style="margin:0 0 20px;color:#4b5563;">Your purchase is confirmed. Here are your IPTV details.</p>

        <div style="border:1px solid #e5e7eb;border-radius:10px;padding:16px;margin-bottom:12px;">
            <div style="font-weight:700;margin-bottom:6px;">Plan</div>
            <div><?php echo esc_html($plan); ?></div>
        </div>

        <?php if (!empty($credentials)) : ?>
            <div style="border:1px solid #e5e7eb;border-radius:10px;padding:16px;margin-bottom:12px;">
                <div style="font-weight:700;margin-bottom:6px;">IPTV Credentials</div>
                <?php foreach ($credentials as $key => $value) : ?>
                    <div><strong><?php echo esc_html(ucwords(str_replace('_', ' ', $key))); ?>:</strong> <?php echo esc_html($value); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:16px;">
            <a href="<?php echo esc_url($invoice); ?>" style="padding:10px 16px;border-radius:8px;background:#111827;color:#fff;text-decoration:none;">View Invoice</a>
            <a href="<?php echo esc_url($login); ?>" style="padding:10px 16px;border-radius:8px;background:#2563eb;color:#fff;text-decoration:none;">Go to Portal</a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
