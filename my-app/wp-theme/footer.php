<?php
/**
 * FOOTER (Streaming Top)
 * - All nav/tiles hrefs now built from translated slugs (locale-aware)
 * - Pricing CTA uses the translated #prices_slug anchor on the home page
 * - NEW: Country-aware ALT for the footer logo
 */
$args = isset($args) && is_array($args) ? $args : [];

/* ---- Translations helper ---- */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function(string $k, string $d='') use ($t) { return esc_html($t[$k] ?? $d); };
  }
}

/* ---------- Small helpers (safe, local versions) ---------- */
if (!function_exists('webtv__sanitize_slug')) {
  function webtv__sanitize_slug(string $raw, string $fallback = ''): string {
    $s = trim($raw);
    $s = ltrim($s, '#/');                 // remove accidental '#' or leading '/'
    $s = preg_replace('~[^a-z0-9\-\/]+~i', '-', $s); // keep a-z, 0-9, hyphen
    $s = trim($s, '-');
    if ($s === '' && $fallback !== '') $s = $fallback;
    return strtolower($s);
  }
}
if (!function_exists('webtv_page_url_local')) {
  // Build /{translated-slug}/ on the CURRENT site
  function webtv_page_url_local(callable $tx, string $key, string $fallback): string {
    $slug = webtv__sanitize_slug($tx($key, $fallback), $fallback);
    return home_url('/' . trim($slug, '/') . '/');
  }
}
if (!function_exists('webtv_anchor_url_local')) {
  // Build home/#translated-anchor on the CURRENT site
  function webtv_anchor_url_local(callable $tx, string $key, string $fallback = 'pricing'): string {
    $slug = webtv__sanitize_slug($tx($key, $fallback), $fallback);
    return home_url('/') . '#' . $slug;
  }
}

/* ================= Multisite detection (US = root) ================= */
$flag_map = [
  'us'=>'us','uk'=>'gb','ca'=>'ca','fr'=>'fr','de'=>'de',
  'it'=>'it','es'=>'es','se'=>'se','no'=>'no','nl'=>'nl',
];

$network_home = function_exists('get_main_site_id')
  ? get_home_url(get_main_site_id(), '/')
  : network_home_url('/');

$network_path = rtrim(parse_url($network_home, PHP_URL_PATH) ?: '/', '/');

$slug_from_url = function (string $url) use ($network_path) : string {
  $path = rtrim(parse_url($url, PHP_URL_PATH) ?: '/', '/');
  $rel  = preg_replace('#^' . preg_quote($network_path, '#') . '#', '', $path);
  $seg  = trim($rel, '/');
  return ($seg === '') ? 'us' : $seg;
};

$sites = get_sites([
  'archived' => 0,
  'deleted'  => 0,
  'spam'     => 0,
  'mature'   => 0,
  'number'   => 0, // no limit
]);

$by_slug = [];

foreach ($sites as $site) {
  $site_url = get_site_url($site->blog_id, '/');
  $slug     = $slug_from_url($site_url);
  $flag     = $flag_map[$slug] ?? null;
  if (!$flag) continue;
  $url = ($slug === 'us') ? $network_home : $site_url;
  $by_slug[$slug] = ['slug'=>$slug, 'flag'=>$flag, 'url'=>$url];
}
if (!isset($by_slug['us'])) $by_slug['us'] = ['slug'=>'us','flag'=>'us','url'=>$network_home];

$current_slug = $slug_from_url(home_url('/'));
$current_item = $by_slug[$current_slug] ?? $by_slug['us'];

$others = array_values(array_filter($by_slug, fn($it) => $it['slug'] !== $current_slug));
$order  = ['us','uk','ca','de','fr','it','es','se','no','nl'];
usort($others, function($a,$b) use ($order){
  $ia = array_search($a['slug'],$order,true); if ($ia===false) $ia = PHP_INT_MAX;
  $ib = array_search($b['slug'],$order,true); if ($ib===false) $ib = PHP_INT_MAX;
  return $ia <=> $ib;
});

$year = date('Y');

/* ---------- Country-aware ALT for the brand logo ---------- */
$seo_labels = [
  'us' => 'IPTV USA',
  'uk' => 'IPTV UK',
  'ca' => 'IPTV Canada',
  'fr' => 'IPTV France',
  'de' => 'IPTV Deutsch',
  'it' => 'IPTV Italia',
  'es' => 'IPTV España',
  'se' => 'IPTV Sverige',
  'no' => 'IPTV Norge',
  'nl' => 'IPTV NL',
];
$brand_name   = get_bloginfo('name');
$country_label= $seo_labels[$current_slug] ?? 'IPTV';
$logo_alt     = sprintf('%s – %s logo', $brand_name, $country_label);

/* ---- Dynamic logo (controlled sizing) ---- */
$logo_id   = get_theme_mod('custom_logo');
$logo_html = $logo_id
  ? wp_get_attachment_image($logo_id, 'full', false, [
      'class' => 'h-8 w-auto object-contain',
      'alt'   => $logo_alt,                // <-- ensure ALT text present
    ])
  : null;

/* Tile helper */
function footer_tile(string $href, string $label, string $icon='fa-arrow-right') {
  $label = esc_html($label);
  $href  = esc_url($href);
  echo '<a href="'.$href.'" class="flex items-center justify-between rounded-xl bg-white/[0.045] border border-white/10 hover:bg-white/[0.08] hover:border-white/20 active:scale-[0.985] transition-all duration-150 py-3.5 px-3 overflow-hidden">';
  echo '  <span class="inline-flex items-center gap-2 text-[14px] font-medium text-white/90"><i class="fa-solid '.$icon.' text-[12px] text-white/75"></i>'.$label.'</span>';
  echo '  <i class="fa-solid fa-chevron-right text-[11px] text-white/70"></i>';
  echo '</a>';
}

/* ---------- Build all footer URLs from translated slugs ---------- */
$pricing_url = webtv_anchor_url_local($tx, 'prices_slug', 'pricing');    // #anchor on home
$trial_url   = webtv_page_url_local($tx, 'trial_slug',   'trial');
$contact_url = webtv_page_url_local($tx, 'contact_slug', 'contact');
$blog_url    = webtv_page_url_local($tx, 'blog_slug',    'blog');
$privacy_url = webtv_page_url_local($tx, 'privacy_slug', 'privacy');
$terms_url   = webtv_page_url_local($tx, 'terms_slug',   'terms');
$refund_url  = webtv_page_url_local($tx, 'refund_slug',  'refund-policy');
$account_url = webtv_page_url_local($tx, 'account_slug', 'account');

$contact_anchor = strtolower(
  preg_replace('~[^a-z0-9\-_]+~i','-',
    ltrim($tx('footer_support_contact_slug','contact'), '#/')
  )
);
$contact_url = home_url('/').'#'.$contact_anchor;
?>
<footer id="site-footer" class="relative text-white">
  <!-- Solid background -->
  <div class="absolute inset-0 -z-10 bg-[#080B12]"></div>

  <div class="max-w-6xl mx-auto px-4 pt-10 pb-6">
    <!-- Brand block -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between md:gap-6">
      <div class="max-w-2xl">
        <a href="<?php echo esc_url( home_url('/') ); ?>" class="inline-flex items-center gap-2 footer-brand" aria-label="<?php echo esc_attr($brand_name); ?>">
          <?php
            if ($logo_html) {
              echo $logo_html;
            } elseif ( has_custom_logo() ) {
              // ensure ALT even if WP’s stored alt is empty
              echo wp_get_attachment_image(
                get_theme_mod('custom_logo'),
                'full',
                false,
                ['class'=>'h-8 w-auto object-contain','alt'=>$logo_alt]
              );
            } else {
              echo '<span class="text-base font-semibold">'.esc_html( $brand_name ).'</span>';
            }
          ?>
        </a>
        <h3 class="text-xl md:text-2xl font-extrabold tracking-tight mt-3">
          <?php echo $tx('footer_headline','Premium IPTV: fast, stable and 4K ready.'); ?>
        </h3>
        <p class="text-white/75 text-sm mt-2">
          <?php echo $tx('footer_about','Streaming Top delivers reliable IPTV with instant activation, global support and top apps guidance. Stream live TV, sports and VOD in HD/4K on any device.'); ?>
        </p>
      </div>

      <!-- CTA (uses translated #prices_slug) -->
      <div class="shrink-0">
        <a href="<?php echo esc_url($pricing_url); ?>"
           class="btn-cta inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white">
          <i class="fa-solid fa-bolt bolt-anim text-[15px]" aria-hidden="true"></i>
          <span><?php echo $tx('footer_cta','Get Your IPTV Subscription'); ?></span>
        </a>
      </div>
    </div>

    <!-- Link tiles (all from translated slugs) -->
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <?php
        footer_tile($account_url, $tx('footer_account','Account'),               'fa-user');
        footer_tile($contact_url, $tx('footer_support_contact','Contact'),       'fa-envelope');
        footer_tile($blog_url,    $tx('footer_blog','Blog'),                     'fa-newspaper');
        footer_tile($trial_url,   $tx('footer_company_trial','Get IPTV Trial'),  'fa-bolt');
        footer_tile($pricing_url, $tx('footer_company_pricing','Pricing'),       'fa-tags');
        footer_tile($privacy_url, $tx('footer_legal_privacy','Privacy Policy'),  'fa-shield-halved');
        footer_tile($terms_url,   $tx('footer_legal_terms','Terms & Conditions'),'fa-scale-balanced');
        footer_tile($refund_url,  $tx('footer_support_refund','Refund Policy'),  'fa-rotate-left');
      ?>
    </div>

    <!-- Countries -->
    <div class="mt-7">
      <div class="mb-2 text-white/80 text-sm flex items-center gap-2">
        <span class="fi fis fi-<?php echo esc_attr($current_item['flag']); ?>"></span>
        <span class="font-semibold tracking-wide uppercase"><?php echo esc_html($current_item['slug']); ?></span>
        <span class="mx-1.5 inline-block h-1 w-1 rounded-full bg-white/50 align-middle"></span>
        <span class="opacity-80"><?php echo $tx('choose_country','Choose country'); ?></span>
      </div>
      <ul class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
        <?php foreach ($others as $it): ?>
          <li>
            <a href="<?php echo esc_url(webtv_current_page_alternate_url($it['slug'])); ?>"
               class="flex items-center justify-between rounded-xl
                      bg-white/[0.045] border border-white/10
                      hover:bg-white/[0.08] hover:border-white/20
                      active:scale-[0.985] transition-all duration-150 py-2.5 px-3 overflow-hidden">
              <span class="inline-flex items-center gap-2">
                <span class="fi fis fi-<?php echo esc_attr($it['flag']); ?> text-[16px] leading-none"></span>
                <span class="text-[13px] text-white/85 uppercase tracking-wide"><?php echo esc_html($it['slug']); ?></span>
              </span>
              <i class="fa-solid fa-chevron-right text-[11px] text-white/70"></i>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <!-- Separator -->
    <div class="mt-8">
      <div class="h-px w-full rounded-full bg-white/10"></div>
    </div>

    <!-- Bottom bar -->
    <div class="footer-end mt-6 pt-5 pb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="w-full sm:w-auto text-center sm:text-left order-1 sm:order-none">
        <p class="text-white/60 text-sm m-0">
          <?php
            $copy = $tx('footer_copyright','© {{YEAR}} Streaming Top. All rights reserved.');
            echo esc_html( str_replace('{{YEAR}}', $year, $copy) );
          ?>
        </p>
      </div>
      <div class="w-full sm:w-auto text-center sm:text-right order-0 sm:order-none">
        <div class="flex flex-col sm:flex-row sm:items-center sm:gap-4">
          <span class="text-white/70 text-sm"><?php echo $tx('footer_payments','Secure payments: Visa, MasterCard, Amex, PayPal & more.'); ?></span>
          <span class="inline-flex items-center gap-2 opacity-80 justify-center mt-2 sm:mt-0" aria-hidden="true">
            <span class="pm pm-visa">VISA</span>
            <span class="pm pm-mc">MC</span>
            <span class="pm pm-amex">AMEX</span>
            <span class="pm pm-pp">PP</span>
          </span>
        </div>
      </div>
    </div>
  </div>

  <style>
    #site-footer { margin:0 !important; position:relative; z-index:10; }
    .footer-end { padding-bottom: max(1.25rem, env(safe-area-inset-bottom)); }
    #site-footer .pm{
      display:inline-flex; align-items:center; justify-content:center;
      height:22px; padding:0 7px; border-radius:6px;
      background:#0E1320; border:1px solid #1C2436; font-size:.7rem; color:#cfd6e3;
    }
    .custom-logo, .footer-brand img { height:2rem; width:auto; object-fit:contain; }
  </style>

  <style>
    /* Native smooth scroll as baseline (browsers that support it) */
    html { scroll-behavior: smooth; }
  </style>

  <script>
  (function () {
    var HEADER_OFFSET = 80;
    function targetTop(el) {
      var top = 0;
      while (el) { top += el.offsetTop; el = el.offsetParent; }
      return Math.max(0, top - HEADER_OFFSET);
    }
    function smoothToHash(hash, updateHistory) {
      if (!hash || hash === '#') return;
      var id = decodeURIComponent(hash.replace(/^#/, ''));
      var el = document.getElementById(id) || document.querySelector('[name="'+id+'"]');
      if (!el) return;
      window.scrollTo({ top: targetTop(el), behavior: 'smooth' });
      if (updateHistory) {
        if (history.replaceState) history.replaceState(null, '', '#'+id);
        else location.hash = id;
      }
    }
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href*="#"]');
      if (!a || a.hasAttribute('data-no-smooth')) return;
      var href = a.getAttribute('href');
      if (href === '#' || href === '#0') return;
      var url = new URL(href, location.href);
      var samePage = (url.pathname.replace(/\/+$/, '') === location.pathname.replace(/\/+$/, '')) &&
                     (url.hostname === location.hostname);
      if (samePage && url.hash) {
        var id = url.hash;
        var el = document.getElementById(id.slice(1)) || document.querySelector('[name="'+id.slice(1)+'"]');
        if (el) {
          e.preventDefault();
          smoothToHash(id, true);
        }
      }
    });
    window.addEventListener('load', function () {
      if (location.hash.length > 1) {
        setTimeout(function(){ smoothToHash(location.hash, false); }, 10);
      }
    });
    window.addEventListener('hashchange', function () {
      if (location.hash.length > 1) smoothToHash(location.hash, false);
    });
  })();
  </script>

  <?php wp_footer(); ?>
</footer>
</body>
</html>
