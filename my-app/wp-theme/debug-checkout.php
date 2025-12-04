<?php
/**
 * Debug script to check bouquets and pricing
 * Access at: http://localhost/01webtv/wp-content/themes/your-theme/debug-checkout.php
 */

// Get WordPress base URL
$sassai_base_url = get_option('sassai_base_url', 'http://localhost:3000/api');

echo "<h1>Checkout Debug Info</h1>";

echo "<h2>1. SassAI Base URL</h2>";
echo "<p><strong>Current setting:</strong> " . esc_html($sassai_base_url) . "</p>";
echo "<p><strong>Should be:</strong> http://localhost:3000/api</p>";

echo "<h2>2. Bouquets API Test</h2>";
$bouquet_endpoint = trailingslashit($sassai_base_url) . 'bouquets';
echo "<p><strong>Endpoint:</strong> " . esc_html($bouquet_endpoint) . "</p>";

$response = wp_remote_get($bouquet_endpoint, ['timeout' => 8]);
if (is_wp_error($response)) {
    echo "<p style='color:red'><strong>ERROR:</strong> " . $response->get_error_message() . "</p>";
} else {
    $body = wp_remote_retrieve_body($response);
    echo "<p><strong>Response:</strong></p>";
    echo "<pre>" . esc_html($body) . "</pre>";
    
    $data = json_decode($body, true);
    if (isset($data['bouquets'])) {
        echo "<p style='color:green'><strong>✓ Found " . count($data['bouquets']) . " bouquets</strong></p>";
        foreach ($data['bouquets'] as $b) {
            echo "<li>" . esc_html($b['name']) . " (ID: " . esc_html($b['id']) . ")</li>";
        }
    } else {
        echo "<p style='color:red'><strong>✗ No bouquets in response</strong></p>";
    }
}

echo "<h2>3. Pricing API Test</h2>";
$pricing_endpoint = trailingslashit($sassai_base_url) . 'pricing';
echo "<p><strong>Endpoint:</strong> " . esc_html($pricing_endpoint) . "</p>";

$response = wp_remote_get($pricing_endpoint, ['timeout' => 8]);
if (is_wp_error($response)) {
    echo "<p style='color:red'><strong>ERROR:</strong> " . $response->get_error_message() . "</p>";
} else {
    $body = wp_remote_retrieve_body($response);
    echo "<p><strong>Response:</strong></p>";
    echo "<pre>" . esc_html($body) . "</pre>";
    
    $data = json_decode($body, true);
    if (isset($data['pricing'])) {
        echo "<p style='color:green'><strong>✓ Found " . count($data['pricing']) . " pricing plans</strong></p>";
        echo "<ul>";
        foreach ($data['pricing'] as $p) {
            echo "<li>" . esc_html($p['tier']) . " (" . esc_html($p['cycle']) . "): $" . esc_html($p['price']) . " " . esc_html($p['currency']) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:red'><strong>✗ No pricing in response</strong></p>";
    }
}

echo "<h2>4. How to Fix</h2>";
echo "<p>If bouquets or pricing are empty:</p>";
echo "<ol>";
echo "<li>Go to WordPress Admin → Settings → Look for 'SassAI Base URL'</li>";
echo "<li>Set it to: <code>http://localhost:3000/api</code></li>";
echo "<li>Go to Next.js admin: <a href='http://localhost:3000/admin/iptv' target='_blank'>http://localhost:3000/admin/iptv</a></li>";
echo "<li>Make sure you have a panel configured with API key and set as default</li>";
echo "<li>Go to: <a href='http://localhost:3000/admin/payments' target='_blank'>http://localhost:3000/admin/payments</a></li>";
echo "<li>Make sure you have pricing plans configured</li>";
echo "</ol>";
