<?php

if (!defined('ABSPATH')) {
    exit;
}

class SassAI_API_Client
{
    // Default fallback is local, but can be overridden via option.
    private $default_base_url = 'http://localhost:3000/api';

    private function get_base_url()
    {
        $saved = get_option('sassai_base_url');
        $base = $saved ? sassai_normalize_api_base($saved) : $this->default_base_url;
        return trailingslashit($base ?: $this->default_base_url);
    }

    private function post_json($path, $data)
    {
        $response = wp_remote_post(
            $this->get_base_url() . ltrim($path, '/'),
            [
                'method'  => 'POST',
                'headers' => ['Content-Type' => 'application/json'],
                'timeout' => 10,
                'body'    => wp_json_encode($data),
            ]
        );
        if (is_wp_error($response)) {
            return $response;
        }
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($code >= 400) {
            return new WP_Error('sassai_api_error', 'API request failed', $body);
        }
        return $body;
    }

    public function register_store($domain, $api_key, $language = 'english')
    {
        return $this->post_json('/stores', [
            'domain'  => $domain,
            'api_key' => $api_key,
            'language' => $language,
        ]);
    }

    public function send_trial($data)
    {
        return $this->post_json('/trials', $data);
    }

    public function request_trial_verification($data)
    {
        return $this->post_json('/trials/verification/request', $data);
    }

    public function confirm_trial_verification($data)
    {
        return $this->post_json('/trials/verification/confirm', $data);
    }

    public function create_checkout_session($data)
    {
        // Hits /api/payments with action create-session in the Next app.
        return $this->post_json('/payments', $data);
    }

    public function delete_store($domain)
    {
        $response = wp_remote_request(
            $this->get_base_url() . 'stores?domain=' . rawurlencode($domain),
            [
                'method'  => 'DELETE',
                'headers' => ['Content-Type' => 'application/json'],
                'timeout' => 10,
            ]
        );
        if (is_wp_error($response)) {
            return $response;
        }
        return json_decode(wp_remote_retrieve_body($response), true);
    }
}
