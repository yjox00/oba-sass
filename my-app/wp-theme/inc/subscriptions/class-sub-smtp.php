<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

/**
 * Placeholder in case you want module-level SMTP adjustments.
 * If you already configure SMTP globally (plugin), nothing is required here.
 */
class SMTP {
  public static function init(): void {
    // Example: add_action('phpmailer_init', function($phpmailer){ ... });
  }
}
