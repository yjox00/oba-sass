<?php
// inc/hreflang.php
// Multisite hreflang for Pages (by Alternate Group Key first, else by template),
// Posts (by Alternate Group Key), and Categories (by Alternate Group Key).
// Supports “dot” category base (no /category/ in URLs).
//
// Requires helper(s) from inc/helpers.php (webtv_locale_from_path).

if (!defined('ABSPATH')) exit;

/* ==========================================================================
 * Locale utilities
 * ========================================================================== */

/** Normalize to our supported short locales; unknown => 'us' */
if (!function_exists('webtv_normalize_locale')) {
  function webtv_normalize_locale(string $loc): string {
    $loc = strtolower(trim($loc));
    $known = ['us','uk','ca','fr','de','es','it','nl','se','no'];
    return in_array($loc, $known, true) ? $loc : 'us';
  }
}

/** Map short locale -> hreflang */
if (!function_exists('webtv_hreflang_code')) {
  function webtv_hreflang_code(string $loc): string {
    switch (strtolower($loc)) {
      case 'us': return 'en-US';
      case 'uk': return 'en-GB';
      case 'ca': return 'en-CA';
      case 'fr': return 'fr-FR';
      case 'de': return 'de-DE';
      case 'it': return 'it-IT';
      case 'es': return 'es-ES';
      case 'se': return 'sv-SE';
      case 'no': return 'nb-NO';
      case 'nl': return 'nl-NL';
      default:   return $loc;
    }
  }
}

/* ==========================================================================
 * Build site map from the multisite network
 * blog_id => ['locale' => 'us', 'hreflang' => 'en-US']
 * ========================================================================== */
if (!function_exists('webtv_sites_hreflang_map')) {
  function webtv_sites_hreflang_map(): array {
    static $cache = null;
    if ($cache !== null) return $cache;

    $cache = [];
    if (!function_exists('get_sites')) return $cache;

    $sites = get_sites([
      'archived' => 0,
      'deleted'  => 0,
      'spam'     => 0,
      'number'   => 0,
    ]);

    foreach ($sites as $s) {
      $path = $s->path ?? '/';
      $raw  = function_exists('webtv_locale_from_path') ? webtv_locale_from_path($path) : 'us';
      $loc  = webtv_normalize_locale($raw);
      $hre  = webtv_hreflang_code($loc);
      $cache[(int)$s->blog_id] = ['locale' => $loc, 'hreflang' => $hre];
    }
    return $cache;
  }
}

/* ==========================================================================
 * Shared key for alternates (used for POSTS, PAGES and CATEGORIES)
 * ========================================================================== */
if (!defined('WEBTV_ALT_META')) {
  define('WEBTV_ALT_META', '_webtv_alt_key');
}

/* ==========================================================================
 * Admin meta box (for 'post' and 'page')
 * ========================================================================== */
if (!function_exists('webtv_add_alt_key_metabox')) {
  function webtv_add_alt_key_metabox() {
    foreach (['post','page'] as $ptype) {
      add_meta_box(
        'webtv_alt_key',
        __('Alternate Group Key (hreflang)', 'blankslate'),
        'webtv_render_alt_key_metabox',
        $ptype,
        'side',
        'default'
      );
    }
  }
  add_action('add_meta_boxes', 'webtv_add_alt_key_metabox');
}

if (!function_exists('webtv_render_alt_key_metabox')) {
  function webtv_render_alt_key_metabox($post) {
    $val = get_post_meta($post->ID, WEBTV_ALT_META, true) ?: '';
    echo '<p style="margin:.5rem 0;">'
       . esc_html__('Use the same key on each locale\'s version (letters, numbers, dashes only, e.g. plan-3m).', 'blankslate')
       . '</p>';
    echo '<input type="text" name="webtv_alt_key" value="' . esc_attr($val) . '" '
       . 'style="width:100%;max-width:520px" pattern="[a-z0-9\-]+" />';
    wp_nonce_field('webtv_alt_key_nonce', 'webtv_alt_key_nonce_field');
  }
}

if (!function_exists('webtv_save_alt_key')) {
  function webtv_save_alt_key($post_id, $post, $update) {
    if (!isset($_POST['webtv_alt_key_nonce_field']) ||
        !wp_verify_nonce($_POST['webtv_alt_key_nonce_field'], 'webtv_alt_key_nonce')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $raw = isset($_POST['webtv_alt_key']) ? strtolower(trim((string)$_POST['webtv_alt_key'])) : '';
    $key = preg_replace('/[^a-z0-9\-]/', '-', $raw);
    $key = preg_replace('/\-+/', '-', $key);
    $key = trim($key, '-');

    if ($key) update_post_meta($post_id, WEBTV_ALT_META, $key);
    else delete_post_meta($post_id, WEBTV_ALT_META);
  }
  add_action('save_post_post', 'webtv_save_alt_key', 10, 3);
  add_action('save_post_page', 'webtv_save_alt_key', 10, 3);
}

/* ==========================================================================
 * Local URL resolver by template (PAGES)
 * ========================================================================== */
if (!function_exists('webtv_local_url_by_template')) {
  function webtv_local_url_by_template(string $template_file): ?string {
    $needle = strtolower(basename($template_file)); // e.g. 'page-plans.php'

    // 1) Exact meta_value
    $q = new WP_Query([
      'post_type'      => 'page',
      'posts_per_page' => 1,
      'meta_key'       => '_wp_page_template',
      'meta_value'     => $needle,
      'post_status'    => 'publish',
      'no_found_rows'  => true,
      'fields'         => 'ids',
    ]);
    if (!is_wp_error($q) && $q->have_posts()) {
      return get_permalink((int)$q->posts[0]);
    }

    // 2) Fuzzy '%/needle'
    $q2 = new WP_Query([
      'post_type'      => 'page',
      'posts_per_page' => 1,
      'meta_query'     => [[
        'key'     => '_wp_page_template',
        'value'   => '/' . $needle,
        'compare' => 'LIKE',
      ]],
      'post_status'    => 'publish',
      'no_found_rows'  => true,
      'fields'         => 'ids',
    ]);
    if (!is_wp_error($q2) && $q2->have_posts()) {
      return get_permalink((int)$q2->posts[0]);
    }

    // 3) Scan recent and compare basename
    $q3 = new WP_Query([
      'post_type'      => 'page',
      'posts_per_page' => 20,
      'post_status'    => 'publish',
      'no_found_rows'  => true,
      'fields'         => 'ids',
      'orderby'        => 'date',
      'order'          => 'DESC',
      'meta_key'       => '_wp_page_template',
    ]);
    if (!is_wp_error($q3) && $q3->have_posts()) {
      foreach ($q3->posts as $pid) {
        $slug = get_page_template_slug((int)$pid);
        if ($slug && strtolower(basename($slug)) === $needle) {
          return get_permalink((int)$pid);
        }
      }
    }

    return null;
  }
}

if (!function_exists('webtv_url_by_template_on_site')) {
  function webtv_url_by_template_on_site(string $template_file, int $blog_id): ?string {
    $cur = get_current_blog_id();
    if ($blog_id !== $cur) switch_to_blog($blog_id);
    $url = webtv_local_url_by_template($template_file);
    if ($blog_id !== $cur) restore_current_blog();
    return $url;
  }
}

/* ==========================================================================
 * PAGES: Find matching page on a given site by Alternate Group Key (strict)
 * Optional slug fallback via filter.
 * ========================================================================== */
if (!function_exists('webtv_find_matching_page_url_on_site')) {
  function webtv_find_matching_page_url_on_site(string $alt_key, string $fallback_slug, int $blog_id): ?string {
    $cur = get_current_blog_id();
    if ($blog_id !== $cur) switch_to_blog($blog_id);

    $url = null;

    // 1) Strict by Alternate Group Key (recommended)
    $q = new WP_Query([
      'post_type'      => 'page',
      'posts_per_page' => 1,
      'post_status'    => 'publish',
      'meta_key'       => WEBTV_ALT_META,
      'meta_value'     => $alt_key,
      'fields'         => 'ids',
      'no_found_rows'  => true,
    ]);
    if (!is_wp_error($q) && $q->have_posts()) {
      $url = get_permalink((int)$q->posts[0]);
    }

    // 2) Optional slug fallback (only if explicitly allowed)
    $allow_slug = apply_filters('webtv_hreflang_allow_page_slug_fallback', false, $alt_key, $blog_id);
    if (!$url && $allow_slug && $fallback_slug) {
      $q2 = new WP_Query([
        'name'           => sanitize_title($fallback_slug),
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
      ]);
      if (!is_wp_error($q2) && $q2->have_posts()) {
        $url = get_permalink((int)$q2->posts[0]);
      }
    }

    if ($blog_id !== $cur) restore_current_blog();
    return $url ? esc_url($url) : null;
  }
}

/* ==========================================================================
 * PAGES: Hreflang injector — prefer Alternate Group Key; else same-template
 * ========================================================================== */
if (!function_exists('webtv_output_page_hreflang')) {
  function webtv_output_page_hreflang(): void {
    if (!is_singular('page')) return;

    $post_id = get_queried_object_id();
    if (!$post_id) return;

    $sites = function_exists('webtv_sites_hreflang_map') ? webtv_sites_hreflang_map() : [];
    if (!$sites) return;

    $alternates = [];

    // A) Try strict: Alternate Group Key on pages
    $alt_key = (string) get_post_meta($post_id, WEBTV_ALT_META, true);
    $slug    = get_post_field('post_name', $post_id);
    if ($alt_key !== '') {
      foreach ($sites as $blog_id => $conf) {
        $url = webtv_find_matching_page_url_on_site($alt_key, $slug, $blog_id);
        if ($url) $alternates[$conf['hreflang']] = $url;
      }
    } else {
      // B) Fallback: interlink pages that share the SAME template (legacy behavior)
      $tpl = get_page_template_slug($post_id);
      if ($tpl) {
        $tpl_basename = strtolower(basename($tpl));
        $allowed = [
          'page-home.php',
          'page-trial.php',
          'page-trial-requested.php',
          'page-accounts.php',
          'page-privacy-policy.php',
          'page-terms.php',
          'page-refund-policy.php',
          // Added common templates:
          'page-checkout.php',
          'page-order-received.php',
          'page-pricing.php',
          'page-blog.php',
        ];
        if (function_exists('apply_filters')) {
          $allowed = apply_filters('webtv_hreflang_allowed_templates', $allowed);
        }
        $allowed_basenames = array_map(function($f){ return strtolower(basename($f)); }, $allowed);
        if (in_array($tpl_basename, $allowed_basenames, true)) {
          foreach ($sites as $blog_id => $conf) {
            $url = webtv_url_by_template_on_site($tpl_basename, $blog_id);
            if ($url) $alternates[$conf['hreflang']] = esc_url($url);
          }
        }
      }
    }

    if (count($alternates) < 2) return;

    ksort($alternates, SORT_STRING);
    $x_default = $alternates['en-US'] ?? reset($alternates);

    foreach ($alternates as $lang => $url) {
      echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url($url) . "\" />\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($x_default) . "\" />\n";
  }
}
add_action('wp_head', 'webtv_output_page_hreflang', 5);

/* ==========================================================================
 * POSTS: Hreflang alternates via shared "Alternate Group Key"
 * ========================================================================== */
if (!function_exists('webtv_find_matching_post_url_on_site')) {
  function webtv_find_matching_post_url_on_site(string $alt_key, string $fallback_slug, int $blog_id): ?string {
    $cur = get_current_blog_id();
    if ($blog_id !== $cur) switch_to_blog($blog_id);

    $url = null;

    // 1) Strict: by Alternate Group Key (recommended)
    $q = new WP_Query([
      'post_type'      => 'post',
      'posts_per_page' => 1,
      'post_status'    => 'publish',
      'meta_key'       => WEBTV_ALT_META,
      'meta_value'     => $alt_key,
      'fields'         => 'ids',
      'no_found_rows'  => true,
    ]);
    if (!is_wp_error($q) && $q->have_posts()) {
      $url = get_permalink((int)$q->posts[0]);
    }

    // 2) Optional: allow slug fallback ONLY if explicitly enabled
    $allow_slug = apply_filters('webtv_hreflang_allow_post_slug_fallback', false, $alt_key, $blog_id);
    if (!$url && $allow_slug && $fallback_slug) {
      $q2 = new WP_Query([
        'name'           => sanitize_title($fallback_slug),
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
      ]);
      if (!is_wp_error($q2) && $q2->have_posts()) {
        $url = get_permalink((int)$q2->posts[0]);
      }
    }

    if ($blog_id !== $cur) restore_current_blog();
    return $url ? esc_url($url) : null;
  }
}

/** Output hreflang for single posts grouped via alt key */
if (!function_exists('webtv_output_post_hreflang')) {
  function webtv_output_post_hreflang(): void {
    if (!is_single() || get_post_type() !== 'post') return;

    $sites = function_exists('webtv_sites_hreflang_map') ? webtv_sites_hreflang_map() : [];
    if (!$sites) return;

    $post_id = get_queried_object_id();
    if (!$post_id) return;

    $alt_key = (string) get_post_meta($post_id, WEBTV_ALT_META, true);
    if ($alt_key === '') return; // only participate if THIS post has a key

    $slug    = get_post_field('post_name', $post_id);

    $alternates = [];
    foreach ($sites as $blog_id => $conf) {
      $url = webtv_find_matching_post_url_on_site($alt_key, $slug, $blog_id);
      if ($url) {
        $alternates[$conf['hreflang']] = $url;
      }
    }

    if (count($alternates) < 2) return;

    ksort($alternates, SORT_STRING);
    $x_default = $alternates['en-US'] ?? reset($alternates);

    foreach ($alternates as $lang => $url) {
      echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url($url) . "\" />\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($x_default) . "\" />\n";
  }
}
add_action('wp_head', 'webtv_output_post_hreflang', 6);

/* ==========================================================================
 * CATEGORIES: Admin UI + matching + hreflang
 * ========================================================================== */

/** Admin field to set Alternate Group Key on categories */
add_action('category_add_form_fields', function () {
  echo '<div class="form-field">'
     . '<label>' . esc_html__('Alternate Group Key (hreflang)', 'blankslate') . '</label>'
     . '<input type="text" name="webtv_alt_key" pattern="[a-z0-9\-]+" />'
     . '<p class="description">' . esc_html__('Use the same key on each locale\'s category.', 'blankslate') . '</p>'
     . '</div>';
});
add_action('category_edit_form_fields', function ($term) {
  $val = get_term_meta($term->term_id, WEBTV_ALT_META, true) ?: '';
  echo '<tr class="form-field">'
     . '<th scope="row"><label>' . esc_html__('Alternate Group Key (hreflang)', 'blankslate') . '</label></th>'
     . '<td><input type="text" name="webtv_alt_key" value="' . esc_attr($val) . '" pattern="[a-z0-9\-]+" />'
     . '<p class="description">' . esc_html__('Use the same key on each locale\'s category.', 'blankslate') . '</p></td>'
     . '</tr>';
});
$__webtv_save_cat = function ($term_id) {
  if (!isset($_POST['webtv_alt_key'])) return;
  $raw = strtolower(trim((string)$_POST['webtv_alt_key']));
  $key = preg_replace('/[^a-z0-9\-]/', '-', $raw);
  $key = trim(preg_replace('/\-+/', '-', $key), '-');
  if ($key) update_term_meta($term_id, WEBTV_ALT_META, $key);
  else delete_term_meta($term_id, WEBTV_ALT_META);
};
add_action('created_category', $__webtv_save_cat);
add_action('edited_category',  $__webtv_save_cat);

/** Find matching category URL on a given site by alt key (strict), else slug (optional) */
if (!function_exists('webtv_find_matching_category_url_on_site')) {
  function webtv_find_matching_category_url_on_site(string $alt_key, string $fallback_slug, int $blog_id): ?string {
    $cur = get_current_blog_id();
    if ($blog_id !== $cur) switch_to_blog($blog_id);

    $url = null;

    // Try meta key match
    $terms = get_terms([
      'taxonomy'   => 'category',
      'hide_empty' => false,
      'meta_query' => [[ 'key' => WEBTV_ALT_META, 'value' => $alt_key ]],
      'fields'     => 'ids',
      'number'     => 1,
    ]);
    if (!is_wp_error($terms) && !empty($terms)) {
      $t = get_term((int)$terms[0], 'category');
      if ($t && !is_wp_error($t)) $url = get_term_link($t);
    }

    // Optional slug fallback (enabled via filter like pages/posts)
    $allow_slug = apply_filters('webtv_hreflang_allow_category_slug_fallback', true, $alt_key, $blog_id);
    if (!$url && $allow_slug && $fallback_slug) {
      $t2 = get_term_by('slug', sanitize_title($fallback_slug), 'category');
      if ($t2 && !is_wp_error($t2)) $url = get_term_link($t2);
    }

    if ($blog_id !== $cur) restore_current_blog();
    return $url ? esc_url($url) : null;
  }
}

/** Output hreflang on category archives */
add_action('wp_head', function () {
  if (!is_category()) return;

  $term = get_queried_object();
  if (!$term instanceof WP_Term) return;

  $alt_key = (string) get_term_meta($term->term_id, WEBTV_ALT_META, true);
  if ($alt_key === '') return; // only output if this category participates

  $slug  = $term->slug;
  $sites = webtv_sites_hreflang_map();
  if (!$sites) return;

  $alternates = [];
  foreach ($sites as $blog_id => $conf) {
    $url = webtv_find_matching_category_url_on_site($alt_key, $slug, $blog_id);
    if ($url) $alternates[$conf['hreflang']] = $url;
  }

  if (count($alternates) < 2) return;

  ksort($alternates, SORT_STRING);
  $x_default = $alternates['en-US'] ?? reset($alternates);

  foreach ($alternates as $lang => $url) {
    echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url($url) . "\" />\n";
  }
  echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($x_default) . "\" />\n";
}, 7);

/* ==========================================================================
 * OPTIONAL: Enable slug fallback globally (until all alt keys are in place)
 * ========================================================================== */
add_filter('webtv_hreflang_allow_page_slug_fallback', '__return_true', 10, 3);
add_filter('webtv_hreflang_allow_post_slug_fallback', '__return_true', 10, 3);
add_filter('webtv_hreflang_allow_category_slug_fallback', '__return_true', 10, 3);

/* ==========================================================================
 * OPTIONAL: Hreflang for non-singular views (front page / archives / search)
 * NOTE: Category archives are handled separately above.
 * ========================================================================== */
if (!function_exists('webtv_output_misc_hreflang')) {
  function webtv_output_misc_hreflang(): void {
    if (is_admin()) return;
    if (is_singular()) return;
    if (is_category()) return; // categories handled in its own block

    $sites = function_exists('webtv_sites_hreflang_map') ? webtv_sites_hreflang_map() : [];
    if (!$sites) return;

    $alternates = [];
    foreach ($sites as $blog_id => $conf) {
      $cur = get_current_blog_id();
      if ($blog_id !== $cur) switch_to_blog($blog_id);
      $url = home_url('/'); // safest default for non-singular
      if ($blog_id !== $cur) restore_current_blog();
      $alternates[$conf['hreflang']] = esc_url($url);
    }

    if (count($alternates) < 2) return;

    ksort($alternates, SORT_STRING);
    $x_default = $alternates['en-US'] ?? reset($alternates);

    foreach ($alternates as $lang => $url) {
      echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url($url) . "\" />\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($x_default) . "\" />\n";
  }
}
add_action('wp_head', 'webtv_output_misc_hreflang', 8);
