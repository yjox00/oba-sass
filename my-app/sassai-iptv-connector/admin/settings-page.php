<?php

if (!defined('ABSPATH')) {
    exit;
}

function sassai_render_settings_page()
{
    $domain = sassai_get_domain();
    $saved_key = sassai_get_option('sassai_api_key');
    $status = sassai_get_option('sassai_status', 'not_connected');
    $store_id = sassai_get_option('sassai_store_id');
    $base_url_option = sassai_get_option('sassai_base_url', '');
    $display_base_url = sassai_trim_api_suffix_for_display($base_url_option);
    $language = sassai_get_option('sassai_language', 'english');
    $language_options = [
        'english' => 'English',
        'french' => 'Français',
        'spanish' => 'Español',
        'deutschland' => 'Deutsch',
        'italian' => 'Italiano',
        'swedish' => 'Svenska',
        'norway' => 'Norsk',
    ];
    $message = '';
    $status_badge = $status === 'connected'
        ? '<span style="display:inline-block;padding:4px 10px;border-radius:999px;background:#e0f6ed;color:#0f5132;font-weight:600;">Connected</span>'
        : '<span style="display:inline-block;padding:4px 10px;border-radius:999px;background:#fbeaea;color:#842029;font-weight:600;">Not connected</span>';

    if (isset($_POST['sassai_settings_nonce']) && wp_verify_nonce($_POST['sassai_settings_nonce'], 'sassai_save_settings')) {
        $new_key = sanitize_text_field(wp_unslash($_POST['sassai_api_key'] ?? ''));
        $new_base_url = esc_url_raw(wp_unslash($_POST['sassai_base_url'] ?? ''));
        $new_language = isset($_POST['sassai_language']) ? sanitize_text_field(wp_unslash($_POST['sassai_language'])) : 'english';
        if (!empty($new_key)) {
            update_option('sassai_api_key', $new_key);
            $saved_key = $new_key;
            $message = sassai_render_notice(__('API Key updated.', 'sassai'));
        }
        $normalized_base = sassai_normalize_api_base($new_base_url);
        update_option('sassai_base_url', $normalized_base);
        update_option('sassai_language', $new_language);
        $display_base_url = sassai_trim_api_suffix_for_display($normalized_base ?: $new_base_url);
        $language = $new_language;
    }

    // Test connection
    $test_message = '';
    if (isset($_POST['sassai_test_connection'])) {
        $client = new SassAI_API_Client();
        $response = $client->register_store($domain, $saved_key ?: wp_generate_password(32, false, false), $language);
        if (is_wp_error($response)) {
            $test_message = sassai_render_notice(__('Connection failed.', 'sassai'), 'error');
        } else {
            $test_message = sassai_render_notice(__('Connection successful.', 'sassai'));
        }
    }

    // Connect action
    if (isset($_POST['sassai_connect'])) {
        $client = new SassAI_API_Client();
        $key_to_use = $saved_key ?: wp_generate_password(32, false, false);
        $resp = $client->register_store($domain, $key_to_use, $language);
        if (is_wp_error($resp)) {
            $message = sassai_render_notice(__('Connection failed. Check API Base URL and server reachability.', 'sassai'), 'error');
            update_option('sassai_status', 'not_connected');
        } else {
            update_option('sassai_api_key', $key_to_use);
            update_option('sassai_store_id', $resp['store_id'] ?? ($resp['_id'] ?? ''));
            update_option('sassai_status', 'connected');
            $saved_key = $key_to_use;
            $store_id = get_option('sassai_store_id');
            $status = 'connected';
            $status_badge = '<span style="display:inline-block;padding:4px 10px;border-radius:999px;background:#e0f6ed;color:#0f5132;font-weight:600;">Connected</span>';
            $message = sassai_render_notice(__('Connected and synced.', 'sassai'));
        }
    }

    // Disconnect action
    if (isset($_POST['sassai_disconnect'])) {
        $client = new SassAI_API_Client();
        $client->delete_store($domain);
        update_option('sassai_status', 'not_connected');
        update_option('sassai_store_id', '');
        update_option('sassai_api_key', '');
        $saved_key = '';
        $store_id = '';
        $status = 'not_connected';
        $status_badge = '<span style="display:inline-block;padding:4px 10px;border-radius:999px;background:#fbeaea;color:#842029;font-weight:600;">Not connected</span>';
        $message = sassai_render_notice(__('Disconnected and removed from SaaS.', 'sassai'));
    }
    $base_url_option = sassai_get_option('sassai_base_url', '');
    $display_base_url = sassai_trim_api_suffix_for_display($base_url_option);
    ?>
    <div class="wrap" style="max-width:960px;">
        <h1 style="display:flex;align-items:center;gap:12px;"><?php esc_html_e('SassAI IPTV Connector', 'sassai'); ?> <?php echo $status_badge; ?></h1>
        <?php echo $message; ?>
        <?php echo $test_message; ?>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,0.04);margin-top:16px;">
            <form method="post" style="display:grid;grid-template-columns:1fr 1fr;gap:16px 24px;">
                <?php wp_nonce_field('sassai_save_settings', 'sassai_settings_nonce'); ?>
                <div style="grid-column:span 2;">
                    <label for="sassai_base_url" style="font-weight:600;"><?php esc_html_e('SassAI API Base URL', 'sassai'); ?></label><br>
                    <input name="sassai_base_url" id="sassai_base_url" type="text" value="<?php echo esc_attr($display_base_url); ?>" class="regular-text" placeholder="https://your-next-app.com" style="width:100%;">
                </div>
                <div>
                    <label for="sassai_api_key" style="font-weight:600;"><?php esc_html_e('SassAI API Key', 'sassai'); ?></label><br>
                    <input name="sassai_api_key" id="sassai_api_key" type="text" value="<?php echo esc_attr($saved_key); ?>" class="regular-text" style="width:100%;">
                </div>
                <div>
                    <label style="font-weight:600;"><?php esc_html_e('Store Domain', 'sassai'); ?></label><br>
                    <input type="text" value="<?php echo esc_attr($domain); ?>" class="regular-text" style="width:100%;" disabled>
                </div>
                <div>
                    <label for="sassai_language" style="font-weight:600;"><?php esc_html_e('Store Language', 'sassai'); ?></label><br>
                    <select name="sassai_language" id="sassai_language" style="width:100%;">
                        <?php foreach ($language_options as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($language, $value); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="font-weight:600;"><?php esc_html_e('Store ID', 'sassai'); ?></label><br>
                    <input type="text" value="<?php echo esc_attr($store_id); ?>" class="regular-text" style="width:100%;" disabled>
                </div>
                <div>
                    <label style="font-weight:600;"><?php esc_html_e('Status', 'sassai'); ?></label><br>
                    <?php echo $status_badge; ?>
                </div>
                <div style="grid-column:span 2;display:flex;gap:10px;align-items:center;">
                    <button type="submit" class="button button-primary"><?php esc_html_e('Save Changes', 'sassai'); ?></button>
                    <button type="submit" name="sassai_connect" value="1" class="button button-primary" style="background:#2563eb;border-color:#2563eb;"><?php esc_html_e('Connect / Sync', 'sassai'); ?></button>
                    <button type="submit" name="sassai_disconnect" value="1" class="button" style="background:#fef2f2;border-color:#dc2626;color:#b91c1c;"><?php esc_html_e('Disconnect', 'sassai'); ?></button>
                    <button type="submit" name="sassai_test_connection" value="1" class="button"><?php esc_html_e('Test Connection', 'sassai'); ?></button>
                    <span style="color:#6b7280;font-size:12px;"><?php esc_html_e('Save your API base URL first, then Connect/Sync.', 'sassai'); ?></span>
                </div>
            </form>
        </div>
    </div>
    <?php
}
