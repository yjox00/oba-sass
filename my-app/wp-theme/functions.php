<?php
/** Functions My Child */

require_once get_template_directory() . '/inc/menu-anchor-fix.php';

if (!function_exists('webtv_resolve_sassai_api_base')) {
  function webtv_resolve_sassai_api_base($value, $default = 'http://localhost:3000/api') {
    $value = trim((string) $value);
    if ($value === '') {
      $value = $default;
    }
    $value = rtrim($value, '/');
    if (!preg_match('#/api$#i', $value)) {
      $value .= '/api';
    }
    return $value;
  }
}

add_action('wp_enqueue_scripts', function () {
  wp_enqueue_script(
    'webtv-smooth-anchors',
    get_template_directory_uri() . '/assets/js/smooth-anchors.js',
    [],
    '1.0.0',
    true
  );
});

/**
 * Theme assets (CSS/JS)
 */
add_action('wp_enqueue_scripts', function () {

  $ver = function($rel) {
    $path = get_stylesheet_directory() . $rel;
    return file_exists($path) ? filemtime($path) : null;
  };

  wp_enqueue_style('tailwind', get_stylesheet_directory_uri() . '/tailwind.css', [], null);

  wp_enqueue_style(
    'poppins',
    'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap',
    [],
    null
  );

  wp_enqueue_style(
    'flag-icons',
    'https://cdn.jsdelivr.net/npm/flag-icons@6.11.0/css/flag-icons.min.css',
    [],
    '6.11.0'
  );

  wp_enqueue_style(
    'fa-core',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/fontawesome.min.css',
    [],
    '6.5.2'
  );
  wp_enqueue_style(
    'fa-solid',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/solid.min.css',
    ['fa-core'],
    '6.5.2'
  );

  wp_enqueue_style(
    'swiper',
    'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
    [],
    '11'
  );
  wp_enqueue_script(
    'swiper',
    'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
    [],
    '11',
    true
  );

  wp_enqueue_style(
    'aos',
    'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css',
    [],
    '2.3.4'
  );

  add_action('wp_enqueue_scripts', function () {
    wp_register_script('aos-loader', '', [], null, true);
    wp_enqueue_script('aos-loader');

    $loader = <<<JS
document.addEventListener('DOMContentLoaded', function(){
  if (!document.querySelector('[data-aos]')) return;
  var s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js';
  s.defer = true;
  s.onload = function(){ AOS.init({ once:true, duration:700, easing:'ease-out-cubic' }); };
  document.body.appendChild(s);
});
JS;
    wp_add_inline_script('aos-loader', $loader);
  }, 20);

  wp_add_inline_script('aos', 'AOS.init({ once: true, duration: 700, easing: "ease-out-cubic" });');

  wp_enqueue_script('jquery');

  wp_enqueue_style(
    'o1-scrolltotop',
    get_stylesheet_directory_uri() . '/assets/css/scrolltotop.css',
    [],
    $ver('/assets/css/scrolltotop.css')
  );

  wp_enqueue_script(
    'o1-scrolltotop',
    get_stylesheet_directory_uri() . '/assets/js/scrolltotop.js',
    [],
    $ver('/assets/js/scrolltotop.js'),
    true
  );
});



add_action('wp_enqueue_scripts', function () {
  // Only enqueue if enabled in settings
  if (get_option('disable_inspect_toggle')) {
    wp_enqueue_script(
      'disable-inspect',
      get_stylesheet_directory_uri() . '/assets/js/disable-inspect.js',
      [],
      '1.0',
      true
    );
  }
});



/**
 * Theme supports + menus
 */
add_action('after_setup_theme', function () {
  add_theme_support('custom-logo', [
    'height'      => 60,
    'width'       => 200,
    'flex-width'  => true,
    'flex-height' => true,
  ]);

  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
  add_theme_support('responsive-embeds');
  add_theme_support('automatic-feed-links');
  add_theme_support('html5', ['search-form', 'navigation-widgets']);
  add_theme_support('appearance-tools');
  add_theme_support('woocommerce');

  register_nav_menus([
    'main-menu' => __('Main Menu', 'blankslate'),
  ]);

  global $content_width;
  if (!isset($content_width)) {
    $content_width = 1920;
  }
});

// Load helpers/modules
require_once get_stylesheet_directory() . '/inc/helpers.php';
require_once get_template_directory()   . '/inc/helpers-alt-links.php';
require_once get_stylesheet_directory() . '/inc/schema.php';
require_once get_stylesheet_directory() . '/inc/trials/loader.php';
require_once get_stylesheet_directory() . '/inc/subscriptions/loader.php';
require_once get_stylesheet_directory() . '/inc/hreflang.php';

add_action('wp_ajax_nopriv_subscription_form_submit', ['WebTV\Subs\Router', 'handle']);
add_action('wp_ajax_subscription_form_submit',        ['WebTV\Subs\Router', 'handle']);

/** ================================
 * Schema toggles (Rank Math or not)
 * ================================ */
add_filter('webtv_enable_schema_product', '__return_true');
add_filter('webtv_enable_schema_home',         '__return_false');
add_filter('webtv_enable_schema_article',      '__return_false');
add_filter('webtv_enable_schema_category',     '__return_false');
add_filter('webtv_enable_schema_generic_page', '__return_false');

add_filter('webtv_enable_schema_service', function () {
  return is_page(['plans','offres','planes','pakete','piani','abonnements']);
});

add_filter('webtv_schema_enable_page_breadcrumbs', '__return_false');

add_filter('webtv_schema_org_sameas', function ($list) {
  return [
    'https://www.facebook.com/streamingtop',
    'https://www.instagram.com/streamingtop',
    'https://x.com/streamingtop',
  ];
});

/**
 * Admin notice
 */
add_action('admin_notices', 'blankslate_notice');
function blankslate_notice() {
  $user_id = get_current_user_id();
  $admin_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
  $param = (count($_GET)) ? '&' : '?';
  if (!get_user_meta($user_id, 'blankslate_notice_dismissed_12') && current_user_can('manage_options')) {
    echo '<div class="notice notice-info"><p><a href="' . esc_url($admin_url) . esc_html($param) . 'dismiss" class="alignright" style="text-decoration:none"><big>' . esc_html__('Ⓧ', 'blankslate') . '</big></a>' . wp_kses_post(__('<big><strong>🏆 Thank you for using BlankSlate!</strong></big>', 'blankslate')) . '<p>' . esc_html__('Powering over 10k websites! Buy me a sandwich! 🥪', 'blankslate') . '</p></div>';
  }
}
add_action('admin_init', 'blankslate_notice_dismissed');
function blankslate_notice_dismissed() {
  $user_id = get_current_user_id();
  if (isset($_GET['dismiss'])) {
    add_user_meta($user_id, 'blankslate_notice_dismissed_12', 'true', true);
  }
}

add_action('wp_enqueue_scripts', function () {
  wp_register_script('webtv-ua', '', [], null, true);
  wp_enqueue_script('webtv-ua');

  $code = <<<JS
document.addEventListener('DOMContentLoaded', function(){
  var ua = navigator.userAgent;
  var html = document.documentElement;
  var low = ua.toLowerCase();

  if (/(iphone|ipod|ipad)/i.test(low)) { html.classList.add('ios','mobile'); }
  if (/android/i.test(low))           { html.classList.add('android','mobile'); }

  if (ua.indexOf('MSIE') >= 0)        { html.classList.add('ie'); }
  else if (ua.indexOf('Chrome') >= 0) { html.classList.add('chrome'); }
  else if (ua.indexOf('Firefox')>= 0) { html.classList.add('firefox'); }
  else if (ua.indexOf('Safari')>= 0 && ua.indexOf('Chrome') < 0) { html.classList.add('safari'); }
  else if (ua.indexOf('Opera')  >= 0) { html.classList.add('opera'); }
});
JS;
  wp_add_inline_script('webtv-ua', $code);
}, 20);

/**
 * Misc tweaks
 */
add_filter('document_title_separator', fn() => '|');
add_filter('the_title', fn($title) => $title === '' ? '...' : wp_kses_post($title));

function blankslate_schema_type() {
  $schema = 'https://schema.org/';
  if (is_single())      $type = "Article";
  elseif (is_author())  $type = 'ProfilePage';
  elseif (is_search())  $type = 'SearchResultsPage';
  else                  $type = 'WebPage';
  echo 'itemscope itemtype="' . esc_url($schema) . esc_attr($type) . '"';
}

add_filter('nav_menu_link_attributes', function($atts) {
  $atts['itemprop'] = 'url';
  return $atts;
}, 10);

if (!function_exists('blankslate_wp_body_open')) {
  function blankslate_wp_body_open() {
    do_action('wp_body_open');
  }
}

add_action('wp_body_open', function() {
  echo '<a href="#content" class="skip-link screen-reader-text">' . esc_html__('Skip to the content', 'blankslate') . '</a>';
}, 5);

add_filter('the_content_more_link', function() {
  if (!is_admin()) {
    return ' <a href="' . esc_url(get_permalink()) . '" class="more-link">...' . '<span class="screen-reader-text">' . esc_html(get_the_title()) . '</span></a>';
  }
});

add_filter('excerpt_more', function($more) {
  if (!is_admin()) {
    global $post;
    return ' <a href="' . esc_url(get_permalink($post->ID)) . '" class="more-link">...' . '<span class="screen-reader-text">' . esc_html(get_the_title()) . '</span></a>';
  }
});

add_filter('big_image_size_threshold', '__return_false');
add_filter('intermediate_image_sizes_advanced', function($sizes) {
  unset($sizes['medium_large'], $sizes['1536x1536'], $sizes['2048x2048']);
  return $sizes;
});

add_action('widgets_init', function() {
  register_sidebar([
    'name' => esc_html__('Sidebar Widget Area', 'blankslate'),
    'id'   => 'primary-widget-area',
    'before_widget' => '<li id="%1$s" class="widget-container %2$s">',
    'after_widget'  => '</li>',
    'before_title'  => '<h3 class="widget-title">',
    'after_title'   => '</h3>',
  ]);
});

add_action('wp_head', function() {
  if (is_singular() && pings_open()) {
    printf('<link rel="pingback" href="%s">' . "\n", esc_url(get_bloginfo('pingback_url')));
  }
});

add_action('comment_form_before', function() {
  if (get_option('thread_comments')) wp_enqueue_script('comment-reply');
});

function blankslate_custom_pings($comment) {
  echo '<li '; comment_class(); echo ' id="li-comment-'; comment_ID(); echo '">' . esc_url(comment_author_link()) . '</li>';
}

add_filter('get_comments_number', function($count) {
  if (!is_admin()) {
    global $id;
    $get_comments = get_comments('status=approve&post_id=' . $id);
    $comments_by_type = separate_comments($get_comments);
    return count($comments_by_type['comment']);
  }
  return $count;
}, 0);

// wp_enqueue_style('tailwind', get_stylesheet_directory_uri() . '/tailwind.css', [], null);
wp_enqueue_style('tailwind', get_stylesheet_directory_uri() . '/style.min.css', [], null);

$critical_base_css = <<<CSS
html,body{margin:0;padding:0}
main,section,header,footer{margin:0;padding:0}
img{display:block;max-width:100%;height:auto}
h1,h2,h3,h4,h5,h6,p{margin:0}
.screen-reader-text,
.skip-link{
  position:absolute !important;
  width:1px;height:1px;
  margin:-1px;padding:0;border:0;
  overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);
  white-space:nowrap;
}
.screen-reader-text:focus,
.skip-link:focus{
  position:fixed !important;
  top:10px;left:10px;right:auto;
  width:auto;height:auto;
  clip:auto;clip-path:none;overflow:visible;
  padding:.5rem .75rem;border-radius:.5rem;
  background:#111827;color:#fff;z-index:9999;
  box-shadow:0 4px 16px rgba(0,0,0,.35);
}
#site-header{margin:0}
CSS;

wp_add_inline_style('tailwind', $critical_base_css);

add_action('wp_enqueue_scripts', function () {
  if (!is_admin()) {
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('global-styles');
  }
}, 100);

add_action('wp_enqueue_scripts', function () {
  if (!is_admin()) {
    wp_deregister_script('jquery');
    wp_register_script(
      'jquery',
      includes_url('js/jquery/jquery.min.js'),
      [],
      '3.7.1',
      true
    );
    wp_deregister_script('jquery-migrate');
  }
}, 1);

wp_enqueue_style(
  'fa-core',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/fontawesome.min.css',
  [],
  '6.5.2'
);
wp_enqueue_style(
  'fa-solid',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/solid.min.css',
  ['fa-core'],
  '6.5.2'
);
wp_enqueue_style(
  'fa-regular',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/regular.min.css',
  ['fa-core'],
  '6.5.2'
);
wp_enqueue_style(
  'fa-brands',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/brands.min.css',
  ['fa-core'],
  '6.5.2'
);

add_filter('style_loader_tag', function ($html, $handle, $href, $media) {
  $non_critical = [
    'flag-icons',
    'swiper',
    'poppins',
    'o1-scrolltotop',
    'fa-core','fa-solid','fa-regular','fa-brands'
  ];
  if (in_array($handle, $non_critical, true)) {
    $html = "<link rel='preload' as='style' href='{$href}'/>\n".
            "<link rel='stylesheet' href='{$href}' media='print' onload=\"this.media='all'\">";
  }
  return $html;
}, 10, 4);

add_filter('wp_resource_hints', function($urls, $relation_type){
  if ('preconnect' === $relation_type) {
    $urls[] = 'https://fonts.googleapis.com';
    $urls[] = 'https://fonts.gstatic.com';
  }
  return $urls;
}, 10, 2);




/**
 * ========================================
 * ✅ Toggle Disable Inspect Script in Settings
 * ========================================
 */

// Add checkbox to Settings → General
add_action('admin_init', function () {
  add_settings_field(
    'disable_inspect_toggle',
    'Disable Inspect Protection',
    function () {
      $checked = get_option('disable_inspect_toggle') ? 'checked' : '';
      echo '<label><input type="checkbox" name="disable_inspect_toggle" value="1" ' . $checked . '> Enable protection (block right-click, F12, etc.)</label>';
    },
    'general'
  );
  register_setting('general', 'disable_inspect_toggle', [
    'type' => 'boolean',
    'sanitize_callback' => fn($v) => (bool)$v,
    'default' => false,
  ]);
});




/* -------------------------------------------------------
 * ✅ JSON-LD sanitizer:
 *    - Keep our #product Product only
 *    - Keep our #faq FAQPage only
 *    - Keep our #software SoftwareApplication only
 *    - Drop any ItemList that lists SoftwareApplication items
 *    - Drop any other stray Product/FAQPage/SoftwareApplication emitted by templates/plugins
 * ----------------------------------------------------- */
add_action('template_redirect', function () {
  ob_start(function ($html) {
    if (stripos($html, 'application/ld+json') === false) return $html;

    return preg_replace_callback('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is',
      function ($m) {
        $json = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
        $trim = trim($json);
        $low  = strtolower($trim);

        $isProduct   = (strpos($low, '"@type"') !== false && strpos($low, 'product') !== false);
        $isFAQ       = (strpos($low, '"@type"') !== false && strpos($low, 'faqpage') !== false);
        $isSoftware  = (strpos($low, '"@type"') !== false && strpos($low, 'softwareapplication') !== false);
        $isItemList  = (strpos($low, '"@type"') !== false && strpos($low, 'itemlist') !== false);

        // Keep our canonical ones
        if ($isProduct  && strpos($trim, '#product')  !== false) return $m[0];
        if ($isFAQ      && strpos($trim, '#faq')      !== false) return $m[0];
        if ($isSoftware && strpos($trim, '#software') !== false) return $m[0];

        // Drop any ItemList that contains SoftwareApplication items (device list)
        if ($isItemList && strpos($low, 'softwareapplication') !== false) return '';

        // Drop any stray Product/FAQ/SoftwareApplication
        if ($isProduct || $isFAQ || $isSoftware) return '';

        // Keep other schema untouched
        return $m[0];
      },
    $html);
  });
});
