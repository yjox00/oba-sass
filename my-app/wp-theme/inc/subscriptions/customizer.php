<?php
if (!defined('ABSPATH')) exit;

/** Subscriptions (Checkout) settings */
add_action('customize_register', function($wp){
  $section = 'webtv_subscriptions';
  $wp->add_section($section, [
    'title'       => __('Subscriptions (Checkout)', 'webtv'),
    'priority'    => 41,
    'description' => __('All fields are optional — empty values fall back to Trials settings.', 'webtv'),
  ]);

  // ===== Core (existing) =====
  $wp->add_setting('subscriptions_apps_script_url', ['type'=>'theme_mod','sanitize_callback'=>'esc_url_raw']);
  $wp->add_control('subscriptions_apps_script_url', [
    'label' => __('Google Apps Script URL', 'webtv'), 'section'=>$section, 'type'=>'url',
    'description'=>__('If empty, uses the Trials URL (trial_apps_script_url).','webtv')
  ]);

  $wp->add_setting('subscriptions_admin_email', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_email']);
  $wp->add_control('subscriptions_admin_email', [
    'label'=>__('Admin notification email','webtv'),'section'=>$section,'type'=>'text',
    'description'=>__('If empty → orders_admin_email → trial_admin_email → WP admin email.','webtv')
  ]);

  $wp->add_setting('subscriptions_tg_bot_token', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_text_field']);
  $wp->add_control('subscriptions_tg_bot_token', [
    'label'=>__('Telegram Bot Token','webtv'),'section'=>$section,'type'=>'text',
    'description'=>__('If empty, falls back to Trials token.','webtv')
  ]);

  $wp->add_setting('subscriptions_tg_chat_id', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_text_field']);
  $wp->add_control('subscriptions_tg_chat_id', [
    'label'=>__('Telegram Chat ID(s), comma-separated','webtv'),'section'=>$section,'type'=>'text',
    'description'=>__('If empty, falls back to Trials chat id.','webtv')
  ]);

  // ===== Email "From" (fixed domain) =====
  $wp->add_setting('subscriptions_from_email', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_email', 'default'=>'contact@streamingtop.com']);
  $wp->add_control('subscriptions_from_email', [
    'label'=>__('From email (outgoing mails)', 'webtv'),
    'section'=>$section, 'type'=>'text',
    'description'=>__('Default: contact@streamingtop.com','webtv'),
  ]);

  // ===== Generic (fallback) purchase links =====
  $wp->add_setting('subs_paypal_link_default', ['type'=>'theme_mod','sanitize_callback'=>'esc_url_raw']);
  $wp->add_control('subs_paypal_link_default', [
    'label'=>__('PayPal link — default (fallback)', 'webtv'),
    'section'=>$section, 'type'=>'url'
  ]);

  $wp->add_setting('subs_card_link_default', ['type'=>'theme_mod','sanitize_callback'=>'esc_url_raw']);
  $wp->add_control('subs_card_link_default', [
    'label'=>__('Credit card link — default (fallback)', 'webtv'),
    'section'=>$section, 'type'=>'url'
  ]);

  // ===== Per-plan links (plans you currently sell) =====
  $plans = [
    '3m_1'  => __('3 months, x1', 'webtv'),
    '6m_1'  => __('6 months, x1', 'webtv'),
    '12m_1' => __('12 months, x1', 'webtv'),
    '12m_2' => __('12 months, x2', 'webtv'),
  ];
  foreach ($plans as $key => $label) {
    $wp->add_setting("subs_paypal_link_{$key}", ['type'=>'theme_mod','sanitize_callback'=>'esc_url_raw']);
    $wp->add_control("subs_paypal_link_{$key}", [
      'label'=> sprintf(__('PayPal link — %s', 'webtv'), $label),
      'section'=>$section, 'type'=>'url'
    ]);

    $wp->add_setting("subs_card_link_{$key}", ['type'=>'theme_mod','sanitize_callback'=>'esc_url_raw']);
    $wp->add_control("subs_card_link_{$key}", [
      'label'=> sprintf(__('Credit card link — %s', 'webtv'), $label),
      'section'=>$section, 'type'=>'url'
    ]);
  }

  // ===== Crypto addresses =====
  $wp->add_setting('subs_crypto_usdt_address', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_text_field']);
  $wp->add_control('subs_crypto_usdt_address', [
    'label'=>__('USDT (TRC20 / ERC20) address', 'webtv'),
    'section'=>$section, 'type'=>'text'
  ]);

  $wp->add_setting('subs_crypto_btc_address', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_text_field']);
  $wp->add_control('subs_crypto_btc_address', [
    'label'=>__('BTC address', 'webtv'),
    'section'=>$section, 'type'=>'text'
  ]);

  // ===== FX & price sources for crypto conversions =====
  $wp->add_setting('subs_fx_to_usd_json', ['type'=>'theme_mod','sanitize_callback'=>function($v){
    $a = json_decode((string)$v, true); return $a ? wp_json_encode($a) : '';
  }]);
  $wp->add_control('subs_fx_to_usd_json', [
    'label'=>__('FX → USD map (JSON)', 'webtv'),
    'section'=>$section, 'type'=>'textarea',
    'description'=>__('Example: {"EUR":1.09,"GBP":1.28,"CAD":0.74,"SEK":0.095,"NOK":0.093}', 'webtv')
  ]);

  $wp->add_setting('subs_btc_price_source', ['type'=>'theme_mod','sanitize_callback'=>'sanitize_text_field','default'=>'coingecko']);
  $wp->add_control('subs_btc_price_source', [
    'label'=>__('BTC price source', 'webtv'),
    'section'=>$section, 'type'=>'select',
    'choices'=> ['coingecko'=>'CoinGecko']
  ]);
});
