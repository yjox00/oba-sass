<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

/**
 * Multisite-wide settings helper (NO filters; reads raw theme_mods on blog 1).
 */
class Trial_Settings {

  /** Return TRUE if we’re on the main site (blog 1) or single-site WP. */
  public static function is_main(): bool {
    if (function_exists('is_multisite') && is_multisite()) {
      return (int) get_current_blog_id() === 1;
    }
    return true;
  }

  /** Read a theme_mod from the CURRENT site (no filters). */
  private static function theme_mod_raw_current(string $key, $default=null) {
    $stylesheet = get_option('stylesheet');
    $mods = get_option('theme_mods_' . $stylesheet);
    if (is_array($mods) && array_key_exists($key, $mods)) return $mods[$key];
    return $default;
  }

  /** Read a theme_mod from the MAIN site (blog 1), raw (no filters). */
  private static function theme_mod_raw_main(string $key, $default=null) {
    if (!function_exists('switch_to_blog') || self::is_main()) {
      return self::theme_mod_raw_current($key, $default);
    }
    $cur = get_current_blog_id();
    switch_to_blog(1);
    $val = self::theme_mod_raw_current($key, $default);
    restore_current_blog();
    return $val;
  }

  /**
   * Get a shared/global value from MAIN site.
   * If empty on main, fall back to $default.
   */
  public static function g(string $key, $default=null) {
    $val = self::theme_mod_raw_main($key, null);
    return ($val === null || $val === '' || $val === []) ? $default : $val;
  }
}
