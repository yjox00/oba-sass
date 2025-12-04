<?php
namespace WebTV\Contact;

if (!defined('ABSPATH')) exit;

/**
 * Global Support / Contact settings (multisite-aware).
 * Values are editable only on MAIN site (blog 1), read-only on subsites.
 * Reads/writes via theme_mod. Consumers should read via Trial_Settings::g(...)
 */
class Contact_Customizer {
  public static function register($wp_customize) {
    $is_main = \WebTV\Trials\Trial_Settings::is_main();
    $global_note = $is_main ? '' : __('This section is managed on the main site and shared across the network.', 'blankslate');

    $g = function(string $key, $default = '') {
      return \WebTV\Trials\Trial_Settings::g($key, $default);
    };

    // Panel
    $wp_customize->add_panel('support_panel', [
      'title'       => __('Support / Contact (Global)', 'blankslate'),
      'description' => $global_note,
      'priority'    => 31,
    ]);

    // Section
    $wp_customize->add_section('support_contacts', [
      'title' => __('Channels', 'blankslate'),
      'panel' => 'support_panel',
    ]);

    // WhatsApp (store digits only)
    $wp_customize->add_setting('support_whatsapp', [
      'default'           => (string) $g('support_whatsapp', ''),
      'sanitize_callback' => function($v){ return preg_replace('~\D+~','', (string)$v); },
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('support_whatsapp', [
      'label'           => __('WhatsApp number (global, digits only, e.g. 447723818505)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'support_contacts',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    // Email
    $wp_customize->add_setting('support_email', [
      'default'           => (string) $g('support_email', ''),
      'sanitize_callback' => 'sanitize_email',
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('support_email', [
      'label'           => __('Support email (global)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'support_contacts',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    // Telegram (store clean handle without @)
    $wp_customize->add_setting('support_telegram', [
      'default'           => (string) $g('support_telegram', ''),
      'sanitize_callback' => function($v){ return ltrim(trim((string)$v), '@/'); },
      'type'              => 'theme_mod',
    ]);
    $wp_customize->add_control('support_telegram', [
      'label'           => __('Telegram handle/channel (global, without @)', 'blankslate'),
      'type'            => 'text',
      'section'         => 'support_contacts',
      'active_callback' => function() use ($is_main){ return $is_main; },
    ]);

    // Read-only mirrors on subsites
    if (!$is_main) {
      foreach ([
        'support_whatsapp' => __('WhatsApp (global)', 'blankslate'),
        'support_email'    => __('Email (global)', 'blankslate'),
        'support_telegram' => __('Telegram (global)', 'blankslate'),
      ] as $id => $label) {
        $wp_customize->add_setting($id.'_display', [
          'default' => (string) $g($id, ''),
          'type'    => 'theme_mod',
        ]);
        $wp_customize->add_control($id.'_display', [
          'label'       => $label,
          'type'        => 'text',
          'section'     => 'support_contacts',
          'input_attrs' => ['readonly'=>'readonly','disabled'=>'disabled'],
        ]);
      }
    }
  }
}
