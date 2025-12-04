<?php
// Keep this file minimal; the Router bootstraps itself.
if (!defined('ABSPATH')) exit;

// Telegram tester
add_action('wp_ajax_subs_telegram_test',     ['WebTV\Subs\Telegram', 'test']);
add_action('wp_ajax_nopriv_subs_telegram_test', ['WebTV\Subs\Telegram', 'test']);

// Diagnostics: see which settings are actually resolved (masked token)
add_action('wp_ajax_subs_settings_diag',     ['WebTV\Subs\Settings', 'diag']);
add_action('wp_ajax_nopriv_subs_settings_diag', ['WebTV\Subs\Settings', 'diag']);
