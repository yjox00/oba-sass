<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('webtv_trials_log')) {
  function webtv_trials_log(string $line): void {
    @file_put_contents(rtrim(WP_CONTENT_DIR,'/').'/trials.log','['.date('Y-m-d H:i:s').'] '.$line.PHP_EOL, FILE_APPEND);
    @error_log('[Trials] '.$line);
  }
}

/* Load classes (Settings FIRST) */
require_once __DIR__.'/class-trial-settings.php';
require_once __DIR__.'/class-trial-i18n.php';
require_once __DIR__.'/class-trial-validator.php';
require_once __DIR__.'/class-trial-store.php';
require_once __DIR__.'/class-trial-mailer.php';
require_once __DIR__.'/class-trial-telegram.php';
require_once __DIR__.'/class-trial-router.php';
require_once __DIR__.'/class-trial-smtp.php';
require_once __DIR__.'/class-trial-customizer.php';

add_action('init', function(){ webtv_trials_log('loader boot (init)'); });

add_action('admin_init', function () {
  if (defined('DOING_AJAX') && DOING_AJAX) {
    $act = isset($_REQUEST['action']) ? (string)$_REQUEST['action'] : '';
    webtv_trials_log('admin-ajax action='.$act);
  }
});

/* Customizer & CPT */
add_action('customize_register', function($wp_customize){
  \WebTV\Trials\Trial_Customizer::register($wp_customize);
});
add_action('init', function(){
  \WebTV\Trials\Trial_Store::register_cpt();
}, 11);

/* SMTP hook */
add_action('phpmailer_init', ['\WebTV\Trials\Trial_SMTP','configure']);

/* Trial AJAX endpoints */
$cb = function(){ \WebTV\Trials\Trial_Router::handle_submit(); };
add_action('wp_ajax_trial_form_submit', $cb, 0);
add_action('wp_ajax_nopriv_trial_form_submit', $cb, 0);
/* legacy alias */
add_action('wp_ajax_reyiptv_trial_request', $cb, 0);
add_action('wp_ajax_nopriv_reyiptv_trial_request', $cb, 0);

$verify_request_cb = function(){ \WebTV\Trials\Trial_Router::handle_verification_request(); };
add_action('wp_ajax_trial_form_request_code', $verify_request_cb, 0);
add_action('wp_ajax_nopriv_trial_form_request_code', $verify_request_cb, 0);

$verify_confirm_cb = function(){ \WebTV\Trials\Trial_Router::handle_verification_confirm(); };
add_action('wp_ajax_trial_form_verify_code', $verify_confirm_cb, 0);
add_action('wp_ajax_nopriv_trial_form_verify_code', $verify_confirm_cb, 0);

/* IMPORTANT: No theme_mod_* filters here (they caused recursion). */


/* ================================
 * Contact + Newsletter modules
 * ================================ */
add_action('after_setup_theme', function () {
  // Use CHILD theme directory so we load your child’s /inc/*
  $base = get_stylesheet_directory() . '/inc';

  $files = [
    '/newsletter/class-subscriber-store.php',
    '/contact/class-contact-mailer.php',
    '/contact/class-contact-router.php',
    '/contact/class-contact-customizer.php',
  ];
  foreach ($files as $rel) {
    $path = $base . $rel;
    if (file_exists($path)) require_once $path;
  }

  if (class_exists('\\WebTV\\Newsletter\\Subscriber_Store')) {
    add_action('init', ['\\WebTV\\Newsletter\\Subscriber_Store', 'register']);
  }
  if (class_exists('\\WebTV\\Contact\\Contact_Router')) {
    add_action('init', ['\\WebTV\\Contact\\Contact_Router', 'bootstrap']);
  }
  if (class_exists('\\WebTV\\Contact\\Contact_Customizer')) {
    add_action('customize_register', ['\\WebTV\\Contact\\Contact_Customizer', 'register']);
  }
});
