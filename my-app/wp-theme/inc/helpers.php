<?php
// Prevent direct access
if (!defined('ABSPATH')) exit;




/**
 * Return locale from site path (Multisite aware).
 * Works for /fr/, /us/, /Streaming Top/fr/
 * NOTE: This reads the blog path (network/site path), not the request URL.
 */
if (!function_exists('webtv_locale_from_path')) {
  function webtv_locale_from_path($path = null) {
    $path = $path ?? (function_exists('get_blog_details') ? (get_blog_details()->path ?? '/') : '/');
    $slug = trim((string)$path, '/');
    if ($slug === '') return 'us';
    $parts = explode('/', strtolower($slug));
    return end($parts);
  }
}

/**
 * Robust locale detector for multisite + subfolders.
 * Prefers the REQUEST_URI (e.g., /Streaming Top/fr/ => fr), then falls back to the blog path.
 * Defaults to 'us' if nothing matches.
 */
if (!function_exists('webtv_detect_locale')) {
  function webtv_detect_locale(): string {
    // Locales you support
    $known = ['us','uk','ca','fr','de','es','it','nl','se','no'];

    // 1) Try the actual request path segments first
    $req = $_SERVER['REQUEST_URI'] ?? '/';
    $segments = array_values(array_filter(explode('/', strtolower($req))));
    foreach ($segments as $seg) {
      if (in_array($seg, $known, true)) {
        return $seg;
      }
    }

    // 2) Fallback to multisite blog path (network path)
    if (function_exists('webtv_locale_from_path')) {
      $loc = strtolower(webtv_locale_from_path());
      if (in_array($loc, $known, true)) {
        return $loc;
      }
    }

    // 3) Default
    return 'us';
  }
}

/**
 * Current locale (cached per request)
 */
if (!function_exists('webtv_current_locale')) {
  function webtv_current_locale(): string {
    static $loc = null;
    if ($loc !== null) return $loc;
    $loc = webtv_detect_locale();
    return $loc;
  }
}

/**
 * Load translation array for current locale (falls back to us.json)
 */
if (!function_exists('webtv_get_translations')) {
  function webtv_get_translations() {
    $locale = webtv_current_locale(); // ✅ improved detection
    $base   = trailingslashit(get_template_directory()) . 'translations/';
    $file   = $base . ($locale ?: 'us') . '.json';
    if (!file_exists($file)) $file = $base . 'us.json';
    $json = @file_get_contents($file);
    $data = json_decode($json ?: '[]', true);
    return is_array($data) ? $data : [];
  }
}

/**
 * Helper: numeric sort for file lists like 1.webp, 2.webp, 10.webp...
 */
if (!function_exists('webtv_glob_numeric_sorted')) {
  function webtv_glob_numeric_sorted(string $pattern): array {
    $files = glob($pattern);
    if (!$files) return [];
    usort($files, function($a, $b) {
      $na = (int)preg_replace('/\D+/', '', basename($a));
      $nb = (int)preg_replace('/\D+/', '', basename($b));
      return $na <=> $nb;
    });
    return $files;
  }
}

/**
 * tx-like media resolver:
 * List locale-aware asset URIs for a bucket like 'movies' or 'series'.
 * Looks first in:  /assets/{bucket}/{locale}[/subfolder]/*.{ext}
 * Falls back to:   /assets/{bucket}/us[/subfolder]/*.{ext}  ONLY IF empty/missing
 *
 * Example:
 *   webtv_media_list('movies'); // -> assets/movies/{locale}/*.webp (URIs)
 */
if (!function_exists('webtv_media_list')) {
  function webtv_media_list(
    string $bucket,
    string $ext = 'webp',
    ?string $locale = null,
    string $subfolder = ''
  ): array {
    $locale = $locale ?: webtv_current_locale();

    $tpl_dir = trailingslashit(get_template_directory());
    $tpl_uri = trailingslashit(get_template_directory_uri());

    $build = function(string $loc) use ($bucket, $ext, $tpl_dir, $tpl_uri, $subfolder) {
      $sf  = ltrim($subfolder, '/');
      $sf  = $sf !== '' ? "/{$sf}" : '';
      $dir = "{$tpl_dir}assets/{$bucket}/{$loc}{$sf}";
      $uri = "{$tpl_uri}assets/{$bucket}/{$loc}{$sf}";

      if (!is_dir($dir)) return [];
      $files = webtv_glob_numeric_sorted($dir . '/*.' . ltrim($ext, '.'));
      if (!$files) return [];
      $out = [];
      foreach ($files as $f) $out[] = $uri . '/' . basename($f);
      return $out;
    };

    // 1) Try exact locale first
    $list = $build($locale);

    // 2) Fallback only if nothing found and not already 'us'
    if (!$list && $locale !== 'us') {
      $list = $build('us');
    }

    // Filter hook if needed
    if (function_exists('apply_filters')) {
      $list = apply_filters('webtv_media_list', $list, $bucket, $ext, $locale, $subfolder);
    }

    return $list;
  }
}

/**
 * Convenience "tx-like" media accessor:
 * Usage:
 *   $mx = webtv_media_accessor();
 *   $movies = $mx('movies');             // assets/movies/{locale}/*.webp
 *   $series = $mx('series', 40);         // limit to 40
 *   $thumbs = $mx('movies', 12, 'jpg');  // choose extension
 */
if (!function_exists('webtv_media_accessor')) {
  function webtv_media_accessor(?string $locale = null): callable {
    $loc = $locale ?: webtv_current_locale();
    return function(string $bucket, int $limit = 999, string $ext = 'webp', string $subfolder = '') use ($loc) {
      $all = webtv_media_list($bucket, $ext, $loc, $subfolder);
      return array_slice($all, 0, max(0, $limit));
    };
  }
}

/**
 * Return ordered list of channel image URLs for the given (or current) locale.
 * Backward-compatible:
 *  - Tries /assets/img/channels/{locale}/*.webp (your existing structure)
 *  - If empty, tries /assets/channels/{locale}/*.webp
 *  - Falls back to /us equivalents only if still empty
 */
if (!function_exists('webtv_get_channel_images')) {
  function webtv_get_channel_images($locale = null) {
    $locale    = $locale ?: webtv_current_locale();
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();

    $images = [];

    // 1) Legacy path: assets/img/channels/{locale}
    $dir1 = "{$theme_dir}/assets/img/channels/{$locale}";
    $uri1 = "{$theme_uri}/assets/img/channels/{$locale}";
    if (is_dir($dir1)) {
      $files = webtv_glob_numeric_sorted($dir1 . '/*.webp');
      foreach ($files as $path) $images[] = $uri1 . '/' . basename($path);
    }

    // 2) New path: assets/channels/{locale}
    if (!$images) {
      $dir2 = "{$theme_dir}/assets/channels/{$locale}";
      $uri2 = "{$theme_uri}/assets/channels/{$locale}";
      if (is_dir($dir2)) {
        $files = webtv_glob_numeric_sorted($dir2 . '/*.webp');
        foreach ($files as $path) $images[] = $uri2 . '/' . basename($path);
      }
    }

    // 3) Fallback to US if still empty and locale != us
    if (!$images && $locale !== 'us') {
      $dir_us1 = "{$theme_dir}/assets/img/channels/us";
      $uri_us1 = "{$theme_uri}/assets/img/channels/us";
      if (is_dir($dir_us1)) {
        $files = webtv_glob_numeric_sorted($dir_us1 . '/*.webp');
        foreach ($files as $path) $images[] = $uri_us1 . '/' . basename($path);
      }
      if (!$images) {
        $dir_us2 = "{$theme_dir}/assets/channels/us";
        $uri_us2 = "{$theme_uri}/assets/channels/us";
        if (is_dir($dir_us2)) {
          $files = webtv_glob_numeric_sorted($dir_us2 . '/*.webp');
          foreach ($files as $path) $images[] = $uri_us2 . '/' . basename($path);
        }
      }
    }

    return $images;
  }
}
