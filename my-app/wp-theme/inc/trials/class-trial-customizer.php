<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

class Trial_Customizer {
  public static function register($wp_customize) {

    $is_main = Trial_Settings::is_main();
    $global_note = $is_main ? '' : __('This section is managed on the main site and shared across the whole network.', 'blankslate');

    // shorthand global getter
    $g = function(string $key, $default = '') {
      return Trial_Settings::g($key, $default);
    };

    // ===== Panel
    $wp_customize->add_panel('trial_panel', [
      'title'       => __('Trials', 'blankslate'),
      'description' => __('IP-TV trial settings', 'blankslate'),
      'priority'    => 30,
    ]);

    // ===== Section: General (LOCAL)
    $wp_customize->add_section('trial_general', [
      'title' => __('General', 'blankslate'),
      'panel' => 'trial_panel',
    ]);

    $wp_customize->add_setting('trial_enable', [
      'default'           => (bool) get_theme_mod('trial_enable', true),
      'sanitize_callback' => 'rest_sanitize_boolean',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_enable', [
      'label'   => __('Enable Trial Form', 'blankslate'),
      'type'    => 'checkbox',
      'section' => 'trial_general',
    ]);

    // ===== Section: Google Sheet (GLOBAL)
    $wp_customize->add_section('trial_endpoints', [
      'title'       => __('Google Sheet (Global)', 'blankslate'),
      'panel'       => 'trial_panel',
      'description' => $global_note,
    ]);

    $wp_customize->add_setting('trial_apps_script_url', [
      'default'           => (string) $g('trial_apps_script_url', ''),
      'sanitize_callback' => 'esc_url_raw',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_apps_script_url', [
      'label'           => __('Apps Script Web App URL (/exec)', 'blankslate'),
      'description'     => $is_main ? '' : __('Read-only here; change on main site.', 'blankslate'),
      'type'            => 'url',
      'section'         => 'trial_endpoints',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    // Show current global value on subsites
    if (!$is_main) {
      $wp_customize->add_setting('trial_apps_script_url_display', [
        'default' => (string) $g('trial_apps_script_url', ''),
        'type'    => 'theme_mod',
      ]);
      $wp_customize->add_control('trial_apps_script_url_display', [
        'label'       => __('Current global value', 'blankslate'),
        'type'        => 'text',
        'section'     => 'trial_endpoints',
        'input_attrs' => ['readonly' => 'readonly', 'disabled'=>'disabled'],
      ]);
    }

    // ===== Section: Notifications (GLOBAL)
    $wp_customize->add_section('trial_notifications', [
      'title'       => __('Notifications (Global)', 'blankslate'),
      'panel'       => 'trial_panel',
      'description' => $global_note,
    ]);

    $wp_customize->add_setting('trial_admin_email', [
      'default'           => (string) $g('trial_admin_email', get_site_option('admin_email', get_option('admin_email'))),
      'sanitize_callback' => 'sanitize_email',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_admin_email', [
      'label'           => __('Admin Email (alerts, global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_notifications',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_telegram_token', [
      'default'           => (string) $g('trial_telegram_token', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_telegram_token', [
      'label'           => __('Telegram Bot Token (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_notifications',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_telegram_chat_id', [
      'default'           => (string) $g('trial_telegram_chat_id', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_telegram_chat_id', [
      'label'           => __('Telegram Chat ID(s), comma-separated (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_notifications',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    if (!$is_main) {
      foreach ([
        'trial_admin_email'      => __('Admin Email (global)', 'blankslate'),
        'trial_telegram_token'   => __('Telegram Bot Token (global)', 'blankslate'),
        'trial_telegram_chat_id' => __('Telegram Chat ID(s) (global)', 'blankslate'),
      ] as $id => $label) {
        $wp_customize->add_setting($id.'_display', [
          'default' => (string) $g($id, ''),
          'type'    => 'theme_mod',
        ]);
        $wp_customize->add_control($id.'_display', [
          'label'       => $label,
          'type'        => 'text',
          'section'     => 'trial_notifications',
          'input_attrs' => ['readonly'=>'readonly','disabled'=>'disabled'],
        ]);
      }
    }

    // ===== Section: Captcha (GLOBAL)
    $wp_customize->add_section('trial_captcha', [
      'title'       => __('Trial Captcha (Global reCAPTCHA v2)', 'blankslate'),
      'panel'       => 'trial_panel',
      'description' => $global_note,
    ]);

    $wp_customize->add_setting('trial_captcha_enable', [
      'default'           => (bool) $g('trial_captcha_enable', false),
      'sanitize_callback' => 'rest_sanitize_boolean',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_captcha_enable', [
      'label'           => __('Enable reCAPTCHA v2 (global)', 'blankslate'),
      'type'            => 'checkbox',
      'section'         => 'trial_captcha',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_captcha_site_key', [
      'default'           => (string) $g('trial_captcha_site_key', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_captcha_site_key', [
      'label'           => __('Site key (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_captcha',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_captcha_secret_key', [
      'default'           => (string) $g('trial_captcha_secret_key', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_captcha_secret_key', [
      'label'           => __('Secret key (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_captcha',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    if (!$is_main) {
      foreach ([
        'trial_captcha_enable'     => __('reCAPTCHA Enabled (global)', 'blankslate'),
        'trial_captcha_site_key'   => __('Site key (global)', 'blankslate'),
        'trial_captcha_secret_key' => __('Secret key (global)', 'blankslate'),
      ] as $id => $label) {
        $wp_customize->add_setting($id.'_display', [
          'default' => is_bool($g($id, '')) ? ($g($id, false) ? 'Yes' : 'No') : (string) $g($id, ''),
          'type'    => 'theme_mod',
        ]);
        $wp_customize->add_control($id.'_display', [
          'label'       => $label,
          'type'        => 'text',
          'section'     => 'trial_captcha',
          'input_attrs' => ['readonly'=>'readonly','disabled'=>'disabled'],
        ]);
      }
    }

    // ===== Section: Trial Delivery (GLOBAL)
    $wp_customize->add_section('trial_delivery', [
      'title'       => __('Trial Delivery (Global)', 'blankslate'),
      'panel'       => 'trial_panel',
      'description' => $global_note,
    ]);

    // Alternative Xtream Host 1 (URL or host)
    $wp_customize->add_setting('trial_alt_xtream_host_1', [
      'default'           => (string) $g('trial_alt_xtream_host_1', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_alt_xtream_host_1', [
      'label'           => __('Alternative Xtream Host 1 (global)', 'blankslate'),
      'description'     => $is_main
        ? __('Shown in “Trial Ready” mail. Example: https://alt1.example.com or alt1.example.com', 'blankslate')
        : __('Read-only here; change on main site.', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_delivery',
      'active_callback' => function() use ($is_main){ return $is_main; },
      'input_attrs'     => ['placeholder' => 'https://alt1.example.com'],
    ]);

    // Alternative Xtream Host 2 (optional)
    $wp_customize->add_setting('trial_alt_xtream_host_2', [
      'default'           => (string) $g('trial_alt_xtream_host_2', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_alt_xtream_host_2', [
      'label'           => __('Alternative Xtream Host 2 (global, optional)', 'blankslate'),
      'description'     => $is_main
        ? __('If provided, email will show “/ Alternative host 2”. Example: https://alt2.example.com', 'blankslate')
        : __('Read-only here; change on main site.', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_delivery',
      'active_callback' => function() use ($is_main){ return $is_main; },
      'input_attrs'     => ['placeholder' => 'https://alt2.example.com'],
    ]);

    // Read-only on subsites
    if (!$is_main) {
      foreach ([
        'trial_alt_xtream_host_1' => __('Current Alternative Host 1 (global)', 'blankslate'),
        'trial_alt_xtream_host_2' => __('Current Alternative Host 2 (global)', 'blankslate'),
      ] as $id => $label) {
        $wp_customize->add_setting($id . '_display', [
          'default' => (string) $g($id, ''),
          'type'    => 'theme_mod',
        ]);
        $wp_customize->add_control($id . '_display', [
          'label'       => $label,
          'type'        => 'text',
          'section'     => 'trial_delivery',
          'input_attrs' => ['readonly'=>'readonly','disabled'=>'disabled'],
        ]);
      }
    }

    // ===== Section: Mail (GLOBAL SMTP + LOCAL From)
    $wp_customize->add_section('trial_mail', [
      'title'       => __('Mail (Global SMTP + Local From)', 'blankslate'),
      'panel'       => 'trial_panel',
      'description' => $global_note,
    ]);

    // Global SMTP (main site editable)
    $wp_customize->add_setting('trial_smtp_enable', [
      'default'           => (bool) $g('trial_smtp_enable', false),
      'sanitize_callback' => 'rest_sanitize_boolean',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_smtp_enable', [
      'label'           => __('Use SMTP for emails (global)', 'blankslate'),
      'type'            => 'checkbox',
      'section'         => 'trial_mail',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_smtp_host', [
      'default'           => (string) $g('trial_smtp_host', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_smtp_host', [
      'label'           => __('SMTP Host (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_mail',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_smtp_encryption', [
      'default'           => (string) $g('trial_smtp_encryption', 'tls'),
      'sanitize_callback' => function($v){ return in_array($v, ['none','ssl','tls'], true) ? $v : 'tls'; },
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_smtp_encryption', [
      'label'           => __('Encryption (global)', 'blankslate'),
      'type'            => 'select',
      'choices'         => ['none'=>'None','ssl'=>'SSL','tls'=>'TLS'],
      'section'         => 'trial_mail',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_smtp_port', [
      'default'           => (int) $g('trial_smtp_port', 587),
      'sanitize_callback' => 'absint',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_smtp_port', [
      'label'           => __('Port (global) — auto 465 for SSL, 587 for TLS', 'blankslate'),
      'type'            => 'number',
      'section'         => 'trial_mail',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_smtp_username', [
      'default'           => (string) $g('trial_smtp_username', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_smtp_username', [
      'label'           => __('SMTP Username (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_mail',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    $wp_customize->add_setting('trial_smtp_password', [
      'default'           => (string) $g('trial_smtp_password', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_smtp_password', [
      'label'           => __('SMTP Password (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'trial_mail',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    // Read-only displays of the global SMTP when on subsites
    if (!$is_main) {
      foreach ([
        'trial_smtp_enable'     => __('SMTP Enabled (global)', 'blankslate'),
        'trial_smtp_host'       => __('SMTP Host (global)', 'blankslate'),
        'trial_smtp_encryption' => __('Encryption (global)', 'blankslate'),
        'trial_smtp_port'       => __('Port (global)', 'blankslate'),
        'trial_smtp_username'   => __('SMTP Username (global)', 'blankslate'),
        'trial_smtp_password'   => __('SMTP Password (global)', 'blankslate'),
      ] as $id => $label) {
        $val = $g($id, '');
        if ($id === 'trial_smtp_enable') $val = $val ? 'Yes' : 'No';
        $wp_customize->add_setting($id.'_display', [
          'default' => is_scalar($val) ? (string)$val : '',
          'type'    => 'theme_mod',
        ]);
        $wp_customize->add_control($id . '_display', [
          'label'       => $label,
          'type'        => 'text',
          'section'     => 'trial_mail',
          'input_attrs' => ['readonly'=>'readonly','disabled'=>'disabled'],
        ]);
      }
    }

    // Local From (ALWAYS visible per-site)
    $wp_customize->add_setting('trial_from_email', [
      'default'           => (string) get_theme_mod('trial_from_email', get_option('admin_email')),
      'sanitize_callback' => 'sanitize_email',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_from_email', [
      'label'   => __('From Email (local)', 'blankslate'),
      'type'    => 'text',
      'section' => 'trial_mail',
    ]);

    $wp_customize->add_setting('trial_from_name', [
      'default'           => (string) get_theme_mod('trial_from_name', get_bloginfo('name').' IP-TV'),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_from_name', [
      'label'   => __('From Name (local)', 'blankslate'),
      'type'    => 'text',
      'section' => 'trial_mail',
    ]);

    // Public contact channels for signature (optional, already used in your mailer)
    $wp_customize->add_setting('trial_public_whatsapp', [
      'default'           => (string) $g('trial_public_whatsapp', ''),
      'sanitize_callback' => 'sanitize_text_field',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_public_whatsapp', [
      'label'   => __('Public WhatsApp (for email signature)', 'blankslate'),
      'type'    => 'text',
      'section' => 'trial_mail',
    ]);

    $wp_customize->add_setting('trial_public_telegram', [
      'default'           => (string) $g('trial_public_telegram', ''),
      'sanitize_callback' => 'esc_url_raw',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('trial_public_telegram', [
      'label'   => __('Public Telegram URL (for email signature)', 'blankslate'),
      'type'    => 'url',
      'section' => 'trial_mail',
    ]);
  }
}
