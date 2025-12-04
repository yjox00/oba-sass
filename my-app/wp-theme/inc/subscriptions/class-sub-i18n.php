<?php
namespace WebTV\Subs;

defined('ABSPATH') || exit;

/**
 * Minimal i18n helper so classes can localize like the Trial module.
 */
class I18n {
  public static function t(string $key, string $fallback): string {
    if (function_exists('tx_or')) {
      return \tx_or($key, $fallback);
    }
    return $fallback;
  }
}
