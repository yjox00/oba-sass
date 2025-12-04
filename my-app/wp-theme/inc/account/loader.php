<?php
// inc/account/loader.php
if (!defined('ABSPATH')) exit;

// Load in a deterministic order
require_once __DIR__ . '/class-account-mailer.php';
require_once __DIR__ . '/class-account-controller.php';

// Hook AJAX + front bootstrap
add_action('init', function () {
  \WebTV\Account\Account_Controller::bootstrap();
});
