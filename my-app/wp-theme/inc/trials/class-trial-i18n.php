<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

class Trial_I18n {
  // Your supported locales list (kept for Customizer fields)
  public const LOCALES = ['us','uk','ca','fr','de','es','it','nl','se','no'];

  public static function detect_locale_code(): string {
    return function_exists('webtv_current_locale') ? webtv_current_locale() : 'us';
  }

  // Very small helper: read “brand/support email” for current locale OR fallback
  public static function brand(): string {
    $loc = self::detect_locale_code();
    $b = (string) get_theme_mod("trial_brand_{$loc}", '');
    if (!$b) $b = (string) get_theme_mod('trial_brand_us', '');
    return $b ?: get_bloginfo('name');
  }
  public static function support_email(): string {
    $loc = self::detect_locale_code();
    $e = sanitize_email(get_theme_mod("trial_support_email_{$loc}", ''));
    if (!$e) $e = sanitize_email(get_theme_mod('trial_support_email_us',''));
    return $e ?: get_option('admin_email');
  }

  // tiny translation fallback used in validator only
  public static function tx_or(string $key, string $fallback): string {
    if (function_exists('tx_or')) return (string) tx_or($key, $fallback);
    return $fallback;
  }
}
