<?php

if (!defined('ABSPATH')) {
    exit;
}

function sassai_register_store_on_activation()
{
    $base_url = sassai_get_option('sassai_base_url', '');
    $domain = sassai_get_domain();
    $api_key = wp_generate_password(32, false, false);
    $language = sassai_get_option('sassai_language', 'english');

    $client = new SassAI_API_Client();
    if (empty($base_url)) {
        // If base URL not set yet, mark not connected and skip API until user configures it.
        update_option('sassai_status', 'not_connected');
        update_option('sassai_store_id', '');
        update_option('sassai_api_key', $api_key);
        return;
    }

    $response = $client->register_store($domain, $api_key, $language);

    if (is_wp_error($response)) {
        update_option('sassai_status', 'not_connected');
        return;
    }

    $store_id = $response['store_id'] ?? ($response['_id'] ?? '');
    if (empty($store_id)) {
        update_option('sassai_status', 'not_connected');
        return;
    }

    update_option('sassai_api_key', $api_key);
    update_option('sassai_store_id', $store_id);
    update_option('sassai_status', 'connected');
}

function sassai_unregister_store_on_deactivation()
{
    $domain = sassai_get_domain();
    $client = new SassAI_API_Client();
    $client->delete_store($domain);
    update_option('sassai_status', 'not_connected');
    update_option('sassai_store_id', '');
    update_option('sassai_api_key', '');
}
