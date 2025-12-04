<?php

if (!defined('ABSPATH')) {
    exit;
}

function sassai_buy_now_shortcode($atts)
{
    $atts = shortcode_atts(['plan' => 'monthly'], $atts, 'sassai_buy');
    $plan = sanitize_text_field($atts['plan']);

    if ('POST' === $_SERVER['REQUEST_METHOD'] && isset($_POST['sassai_buy_nonce']) && wp_verify_nonce($_POST['sassai_buy_nonce'], 'sassai_buy')) {
        $client = new SassAI_API_Client();
        $domain = sassai_get_domain();
        $response = $client->create_checkout_session([
            'action'       => 'create-session',
            'plan'         => $plan,
            'store_id'     => get_option('sassai_store_id'),
            'customer_id'  => 'wp-guest',
            'amount'       => 1999,
            'method'       => 'card',
            'success_url'  => home_url('/thank-you?session={CHECKOUT_SESSION_ID}'),
        ]);

        if (!is_wp_error($response) && !empty($response['checkout_url'])) {
            wp_safe_redirect($response['checkout_url']);
            exit;
        }
    }

    ob_start();
    ?>
    <form method="post" class="sassai-buy-form">
        <?php wp_nonce_field('sassai_buy', 'sassai_buy_nonce'); ?>
        <input type="hidden" name="plan" value="<?php echo esc_attr($plan); ?>">
        <button type="submit" style="padding:10px 16px;background:#2563eb;color:#fff;border-radius:8px;border:none;cursor:pointer;">
            <?php echo esc_html__('Buy Now', 'sassai'); ?>
        </button>
    </form>
    <?php
    return ob_get_clean();
}
