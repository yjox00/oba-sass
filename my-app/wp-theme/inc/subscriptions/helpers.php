<?php
if (!defined('ABSPATH')) exit;

/**
 * Normalize phone number to +digits
 */
function webtv_sub_sanitize_phone_plus_digits($v){
  $v = is_string($v) ? $v : '';
  $v = preg_replace('/[^+\d]/', '', $v);
  if ($v !== '') $v = '+' . ltrim($v, '+');
  return $v;
}

/**
 * Tiny i18n layer for AJAX context
 * - Loads child-theme translations/{locale}.json
 * - Falls back to us.json, then to $fallback
 * - If your theme already provides webtv_get_translations($loc), this will defer to it
 */
if (!function_exists('webtv_sub_load_dict')) {
  function webtv_sub_load_dict(?string $locale): array {
    static $cache = [];
    $loc = strtolower((string)($locale ?: 'us'));
    if (isset($cache[$loc])) return $cache[$loc];

    // Use the theme-wide helper if available (preferred)
    if (function_exists('webtv_get_translations')) {
      try {
        $t = webtv_get_translations($loc);
        if (is_array($t)) return $cache[$loc] = $t;
      } catch (\Throwable $e) {
        try {
          $t = webtv_get_translations(); // some themes ignore the arg
          if (is_array($t)) return $cache[$loc] = $t;
        } catch (\Throwable $e2) {}
      }
    }

    // Fallback to child-theme files: /translations/{locale}.json then /translations/us.json
    $base = trailingslashit(get_stylesheet_directory()) . 'translations/';
    $file = $base . $loc . '.json';
    if (!file_exists($file)) $file = $base . 'us.json';
    $dict = [];
    if (file_exists($file)) {
      $json = @file_get_contents($file);
      $maybe = json_decode((string)$json, true);
      if (is_array($maybe)) $dict = $maybe;
    }

    return $cache[$loc] = $dict;
  }
}

/**
 * Locale-aware tx helper for the subs module.
 * Usage: webtv_tx_or('checkout_title','Complete your order', 'fr')
 * If $locale omitted, tries to infer from request path; falls back to 'us'.
 */
if (!function_exists('webtv_tx_or')) {
  function webtv_tx_or(string $key, string $fallback, ?string $locale = null): string {
    // If the theme provided tx_or(), prefer it (keeps your current behavior)
    if (function_exists('tx_or')) {
      try {
        $v = (string) tx_or($key, $fallback);
        if ($v !== '' && $v !== $key) return $v;
      } catch (\Throwable $e) {}
    }

    // Try dict in AJAX context
    if ($locale === null) {
      // Infer locale from URL segments (e.g., /fr/..., /es/...)
      $known = ['us','uk','ca','fr','de','es','it','nl','se','no'];
      $req = $_SERVER['REQUEST_URI'] ?? '/';
      $segments = array_values(array_filter(explode('/', strtolower($req))));
      foreach ($segments as $seg) { if (in_array($seg, $known, true)) { $locale = $seg; break; } }
      if (!$locale) $locale = 'us';
    }

    $dict = webtv_sub_load_dict($locale);
    if (isset($dict[$key]) && $dict[$key] !== '' && $dict[$key] !== $key) {
      return (string)$dict[$key];
    }
    return $fallback;
  }
}
