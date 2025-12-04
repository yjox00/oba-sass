<?php
// inc/helpers-alt-links.php
// Build “switch country” links that land on the alternate of the *current* view.
// Pages: prefer Alternate Group Key (per page), fallback to template.
// Posts: strict by Alternate Group Key (slug fallback controlled by filter in hreflang.php).
// Categories: strict by Alternate Group Key (slug fallback controlled by filter in hreflang.php).
// Else (front/archives/search/404): send to target home.

if (!defined('ABSPATH')) exit;

if (!function_exists('webtv_alt__sites_index')) {
  /**
   * Return an index of sites keyed by slug (us, es, fr...) with blog_id + base URL.
   * Uses the multisite blog PATH to derive locale (works with same-domain mapping).
   */
  function webtv_alt__sites_index(): array {
    static $idx = null;
    if ($idx !== null) return $idx;

    $flagged = ['us','uk','ca','fr','de','es','it','nl','se','no'];
    $idx = [];

    // Network home to normalize US base
    $network_home = function_exists('get_main_site_id')
      ? get_home_url(get_main_site_id(), '/')
      : network_home_url('/');

    $sites = get_sites(['archived'=>0,'deleted'=>0,'spam'=>0,'number'=>0]);

    foreach ($sites as $s) {
      $blog_id = (int) ($s->blog_id ?? 0);
      if ($blog_id <= 0) continue;

      $path = $s->path ?? '/';
      if ($path === '/' && function_exists('get_blog_details')) {
        $bd = get_blog_details($blog_id);
        if ($bd && !empty($bd->path)) $path = $bd->path;
      }

      $slug = function_exists('webtv_locale_from_path') ? strtolower((string) webtv_locale_from_path($path)) : 'us';
      $slug = function_exists('webtv_normalize_locale') ? webtv_normalize_locale($slug) : (in_array($slug, $flagged, true) ? $slug : 'us');
      if (!in_array($slug, $flagged, true)) continue;

      $site_base = trailingslashit( get_site_url($blog_id, '/') );
      $base = ($slug === 'us') ? trailingslashit($network_home) : $site_base;

      $idx[$slug] = [
        'blog_id' => $blog_id,
        'slug'    => $slug,
        'base'    => $base,
      ];
    }

    // Ensure US exists
    if (!isset($idx['us'])) {
      $idx['us'] = [
        'blog_id' => function_exists('get_main_site_id') ? (int) get_main_site_id() : (int) get_current_blog_id(),
        'slug'    => 'us',
        'base'    => trailingslashit($network_home),
      ];
    }

    return $idx;
  }
}

if (!function_exists('webtv_alt__country_base')) {
  function webtv_alt__country_base(string $slug): string {
    $sites = webtv_alt__sites_index();
    return $sites[$slug]['base'] ?? home_url('/');
  }
}

if (!function_exists('webtv_alt__blog_id_for_slug')) {
  function webtv_alt__blog_id_for_slug(string $slug): ?int {
    $sites = webtv_alt__sites_index();
    return isset($sites[$slug]) ? (int)$sites[$slug]['blog_id'] : null;
  }
}

/* ==========================================================================
 * CATEGORY alternate helper
 * ========================================================================== */
if (!function_exists('webtv_current_category_alternate_url')) {
  function webtv_current_category_alternate_url(string $target_slug): string {
    $blog_id = webtv_alt__blog_id_for_slug($target_slug);
    if (!$blog_id) return webtv_alt__country_base($target_slug);

    $term = get_queried_object();
    if (!$term instanceof WP_Term || $term->taxonomy !== 'category') {
      return webtv_alt__country_base($target_slug);
    }

    $alt_key = (string) get_term_meta($term->term_id, '_webtv_alt_key', true);
    if ($alt_key === '') return webtv_alt__country_base($target_slug);

    $slug = $term->slug;
    if (function_exists('webtv_find_matching_category_url_on_site')) {
      $url = webtv_find_matching_category_url_on_site($alt_key, $slug, $blog_id);
      if ($url) return esc_url($url);
    }
    return webtv_alt__country_base($target_slug);
  }
}

/* ==========================================================================
 * Main dispatcher
 * ========================================================================== */
if (!function_exists('webtv_current_page_alternate_url')) {
  function webtv_current_page_alternate_url(string $target_slug): string {
    $target_slug = strtolower(trim($target_slug));
    $blog_id = webtv_alt__blog_id_for_slug($target_slug);
    if (!$blog_id) return webtv_alt__country_base($target_slug);

    // PAGES — prefer per-page alternate key, then template fallback
    if (is_singular('page')) {
      $pid = get_queried_object_id();
      if ($pid) {
        $alt_key = (string) get_post_meta($pid, '_webtv_alt_key', true);
        $slug    = get_post_field('post_name', $pid);
        if ($alt_key !== '' && function_exists('webtv_find_matching_page_url_on_site')) {
          $url = webtv_find_matching_page_url_on_site($alt_key, $slug, $blog_id);
          if ($url) return esc_url($url);
        }

        // Fallback: match by template (legacy behavior)
        $tpl = get_page_template_slug($pid);
        if ($tpl && function_exists('webtv_url_by_template_on_site')) {
          $tpl_base = strtolower(basename($tpl));
          $url = webtv_url_by_template_on_site($tpl_base, $blog_id);
          if ($url) return esc_url($url);
        }
      }
      return webtv_alt__country_base($target_slug);
    }

    // POSTS — strict by Alternate Group Key (matches hreflang behavior)
    if (is_single() && get_post_type() === 'post') {
      $pid     = get_queried_object_id();
      $alt_key = $pid ? (string) get_post_meta($pid, '_webtv_alt_key', true) : '';
      if ($alt_key === '') return webtv_alt__country_base($target_slug);

      $slug = get_post_field('post_name', $pid);
      if (function_exists('webtv_find_matching_post_url_on_site')) {
        $url = webtv_find_matching_post_url_on_site($alt_key, $slug, $blog_id);
        if ($url) return esc_url($url);
      }
      return webtv_alt__country_base($target_slug);
    }

    // CATEGORIES — strict by Alternate Group Key (helper handles slug fallback)
    if (is_category()) {
      return webtv_current_category_alternate_url($target_slug);
    }

    // Archives / search / 404 → target home
    return webtv_alt__country_base($target_slug);
  }
}
