<?php

if (!defined('ABSPATH')) {
    exit;
}

function sassai_trial_form_shortcode()
{
    $submitted = false;
    $message = '';

    if ('POST' === $_SERVER['REQUEST_METHOD'] && isset($_POST['sassai_trial_nonce']) && wp_verify_nonce($_POST['sassai_trial_nonce'], 'sassai_trial')) {
        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $device = sanitize_text_field(wp_unslash($_POST['device'] ?? ''));
        $plan = sanitize_text_field(wp_unslash($_POST['plan'] ?? 'trial'));

        $client = new SassAI_API_Client();
        $response = $client->send_trial([
            'store_id'       => get_option('sassai_store_id'),
            'name'           => $name,
            'email'          => $email,
            'plan_requested' => $plan ?: $device,
        ]);

        if (is_wp_error($response)) {
            $message = '<div class="sassai-error">There was a problem submitting your trial. Please try again.</div>';
        } else {
            $submitted = true;
            wp_safe_redirect(home_url('/trial-success'));
            exit;
        }
    }

    ob_start();
    ?>
    <?php echo $message; ?>
    <form method="post" class="sassai-trial-form" style="max-width:420px;">
        <?php wp_nonce_field('sassai_trial', 'sassai_trial_nonce'); ?>
        <p>
            <label><?php esc_html_e('Name', 'sassai'); ?></label>
            <input type="text" name="name" required>
        </p>
        <p>
            <label><?php esc_html_e('Email', 'sassai'); ?></label>
            <input type="email" name="email" required>
        </p>
        <p>
            <label><?php esc_html_e('Device Type', 'sassai'); ?></label>
            <input type="text" name="device" required>
        </p>
        <p>
            <label><?php esc_html_e('Plan', 'sassai'); ?></label>
            <input type="text" name="plan" value="trial" required>
        </p>
        <p><button type="submit"><?php esc_html_e('Start Trial', 'sassai'); ?></button></p>
    </form>
    <?php
    return ob_get_clean();
}
