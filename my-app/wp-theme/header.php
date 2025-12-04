<?php
/**
 * Header (updated)
 * - Desktop/nav/CTA unchanged
 * - Logos now use Customizer logo if set; otherwise assets/img/logost.webp (+ srcset if -128/-256 exist)
 * - Width/height are explicit (CLS fix)
 * - Mobile: smaller logo + country picker placed AFTER the CTA button
 * - NEW: Explicit, country-aware ALT text for the brand logo
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class('bg-gray-950 antialiased font-sans'); ?>>
<?php wp_body_open(); ?>

<?php
/* ---------- helper: return src/srcset/sizes + intrinsic width/height for a theme asset ---------- */
if (!function_exists('webtv_asset_logo_img')) {
  function webtv_asset_logo_img(string $rel = '/assets/img/logost.webp', array $sizeHints = []): array {
    $theme_uri = trailingslashit(get_template_directory_uri());
    $theme_dir = trailingslashit(get_template_directory());

    $rel = '/' . ltrim($rel, '/');
    $abs = $theme_dir . ltrim($rel, '/');
    $url = $theme_uri . ltrim($rel, '/');

    $src     = $url;
    $srcset  = '';
    $sizes   = $sizeHints['sizes'] ?? '(max-width:768px) 112px, 128px';
    $width   = 128;
    $height  = 32;

    if (file_exists($abs)) {
      $dim = @getimagesize($abs);
      if (is_array($dim) && isset($dim[0], $dim[1]) && $dim[0] > 0 && $dim[1] > 0) {
        $width = (int)$dim[0];
        $height = (int)$dim[1];
      }
    }

    $ext  = pathinfo($abs, PATHINFO_EXTENSION);
    $name = basename($abs, '.'.$ext);
    $dir  = dirname($abs);

    $candidates = [];
    foreach ([128, 256] as $n) {
      $p = $dir . '/' . $name . '-' . $n . '.' . $ext;
      if (file_exists($p)) {
        $u = $theme_uri . ltrim(str_replace($theme_dir, '', $p), '/');
        $candidates[] = $u . ' ' . $n . 'w';
        if ($n === 128) $src = $u;
      }
    }
    if (!empty($candidates)) {
      $srcset = implode(', ', $candidates);
    } else {
      $sizes = '';
    }

    return [
      'src'    => $src,
      'srcset' => $srcset,
      'sizes'  => $sizes,
      'w'      => $width,
      'h'      => $height,
    ];
  }
}

/* ================= Multisite + locale detection ================= */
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
  'number'   => 0,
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

/* ================= Translations ================= */
$t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
$tx = function(string $k, string $d='') use ($t) { return esc_html($t[$k] ?? $d); };

/* ================= SEO keyword label per country ================= */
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

/* ================= Localized slugs ================= */
$trial_slug = trim($tx('trial_slug', 'trial'), '/');
$trial_url  = home_url('/' . $trial_slug . '/');

/* -------- NEW: build a country-aware ALT for the brand logo -------- */
$brand_name = get_bloginfo('name');
$country_label = $seo_labels[$current_slug] ?? 'IPTV';
$logo_alt = sprintf('%s – %s logo', $brand_name, $country_label);

/* Precompute fallback logo payload once (used if Customizer logo missing) */
$LOGO = webtv_asset_logo_img('/assets/img/logost.webp', [
  'sizes' => '(max-width: 768px) 112px, 128px',
]);

$logo_tag = function(string $extraClass = '') use ($LOGO, $logo_alt) {
  $srcset = $LOGO['srcset'] ? ' srcset="'.esc_attr($LOGO['srcset']).'"' : '';
  $sizes  = $LOGO['sizes']  ? ' sizes="'.esc_attr($LOGO['sizes']).'"'  : '';
  return sprintf(
    '<img src="%s"%s%s alt="%s" width="%d" height="%d" class="h-7 w-auto object-contain %s" />',
    esc_url($LOGO['src']),
    $srcset,
    $sizes,
    esc_attr($logo_alt),           // <- explicit ALT for fallback logo
    (int)$LOGO['w'],
    (int)$LOGO['h'],
    esc_attr($extraClass)
  );
};

/* === Build the final brand logo HTML ===
 * If a Customizer logo exists, we still force an ALT (overriding empty alt in media).
 */
$custom_logo_id = get_theme_mod('custom_logo');
$custom_logo_html = '';
if ($custom_logo_id) {
  $custom_logo_html = wp_get_attachment_image(
    $custom_logo_id,
    'full',
    false,
    [
      'class' => 'h-7 w-auto object-contain',
      'alt'   => $logo_alt,       // <- ensure ALT text always present
    ]
  );
}

$brand_logo_html  = $custom_logo_html ?: $logo_tag();
?>
<header id="site-header" role="banner" itemscope itemtype="https://schema.org/WPHeader"
        class="fixed inset-x-0 top-0 z-40 transition-all duration-300 bg-transparent border-b border-transparent"
        style="isolation:isolate;">
  <div class="container mx-auto px-4">
    <div class="h-16 flex items-center justify-between gap-4 text-white">

      <!-- Brand -->
      <div class="shrink-0 flex items-center" itemprop="publisher" itemscope itemtype="https://schema.org/Organization">
        <a href="<?php echo esc_url( home_url('/') ); ?>" class="inline-flex items-center gap-2 footer-brand header-logo" itemprop="url" aria-label="<?php echo esc_attr($brand_name); ?>">
          <?php echo $brand_logo_html; ?>
        </a>
      </div>

      <!-- Desktop nav -->
      <nav class="hidden md:block" aria-label="<?php esc_attr_e('Main Menu','blankslate'); ?>"
           itemscope itemtype="https://schema.org/SiteNavigationElement">
        <?php
        wp_nav_menu([
          'theme_location' => 'main-menu',
          'container'      => false,
          'menu_id'        => 'primary-menu',
          'menu_class'     => 'flex items-center gap-7 text-white/90 tracking-wide',
          'fallback_cb'    => false,
          'link_before'    => '<span>',
          'link_after'     => '</span>',
        ]);
        ?>
      </nav>

      <!-- Right cluster -->
      <div class="hidden md:flex items-center gap-3">

        <!-- Flag selector -->
        <div id="lang-wrap" class="relative inline-block" data-open="false">
          <button id="lang-btn"
            class="inline-flex items-center justify-between gap-2 w-14 h-10
                   rounded-xl px-2.5 text-white bg-[#12182a]
                   shadow-[0_8px_30px_rgba(2,6,23,0.35)]
                   hover:shadow-[0_10px_34px_rgba(2,6,23,0.45)]"
            aria-label="<?php esc_attr_e('Change language','blankslate'); ?>"
            aria-expanded="false" aria-controls="lang-menu">
            <span class="fi fi-<?php echo esc_attr($current_item['flag']); ?> text-base"></span>
            <i class="fa-solid fa-chevron-down text-[10px] opacity-80"></i>
          </button>

          <!-- Dropdown -->
          <div id="lang-menu"
               class="absolute right-0 -mt-px w-[3.5rem] origin-top z-[120]
                      rounded-b-xl bg-[#12182a]/95 backdrop-blur
                      shadow-[0_8px_24px_rgba(2,6,23,.6)] overflow-hidden">
            <ul class="flex flex-col py-1">
              <?php foreach ($others as $it): ?>
                <li class="flex justify-center">
                  <a href="<?php echo esc_url(webtv_current_page_alternate_url($it['slug'])); ?>"
                     class="m-1 inline-flex items-center justify-center w-8 h-8
                            rounded-lg hover:bg:white/10 hover:ring-1 ring-white/15 transition-colors"
                     title="<?php echo esc_attr(strtoupper($it['slug'])); ?>">
                    <span class="fi fi-<?php echo esc_attr($it['flag']); ?> text-base"></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>

        <!-- Desktop CTA -->
        <a href="<?php echo esc_url($trial_url); ?>"
           class="btn-cta inline-flex items-center gap-2 rounded-lg px-5 py-2 text-sm font-semibold text-white">
          <i class="fa-regular fa-clock text-[12px] opacity-95"></i>
          <span><?php echo $tx('header_cta', 'IPTV Trial'); ?></span>
          <i class="fa-solid fa-arrow-right text-[12px] opacity-95"></i>
        </a>
      </div>

      <!-- Mobile toggle -->
      <button id="mobile-toggle"
        class="md:hidden inline-flex items-center justify-center rounded-md border-2 border-white/60 px-3 py-2 text-white text-xl"
        aria-label="<?php esc_attr_e('Open menu','blankslate'); ?>" aria-expanded="false" aria-controls="mobile-panel">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>
  </div>

  <!-- Backdrop (blurred) -->
  <div id="mobile-backdrop"
       class="fixed inset-0 z-[110] bg-black/55 backdrop-blur-sm opacity-0 invisible pointer-events-none"></div>

  <!-- RIGHT DRAWER (85vw) -->
  <aside id="mobile-panel" aria-hidden="true"
         class="md:hidden fixed top-0 right-0 z-[120] h-screen w-[85vw] translate-x-full
                bg-[#0f1423] border-l border-white/10 shadow-2xl overflow-y-auto">
    <div class="relative min-h-full pb-safe flex flex-col will-change-transform"
         style="transform:translateZ(0);backface-visibility:hidden;">

      <!-- Close -->
      <button id="mobile-close"
              class="absolute top-3 right-4 text-3xl text-white/90 hover:opacity-80 transition"
              aria-label="<?php esc_attr_e('Close menu','blankslate'); ?>">
        <i class="fa-solid fa-xmark"></i>
      </button>

      <!-- Logo (mobile) -->
      <div class="w-full flex justify-center pt-5 pb-2">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 footer-brand header-logo" aria-label="<?php echo esc_attr($brand_name); ?>">
          <?php echo $brand_logo_html; ?>
        </a>
      </div>

      <!-- Mobile nav + CTA -->
      <div class="px-5 pb-2">
        <?php
        wp_nav_menu([
          'theme_location' => 'main-menu',
          'container'      => false,
          'menu_id'        => 'mobile-menu',
          'menu_class'     => 'flex flex-col text-left divide-y divide-white/10',
          'fallback_cb'    => false,
        ]);
        ?>
        <a href="<?php echo esc_url($trial_url); ?>"
           class="btn-cta--mobile mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-[15px] font-semibold text-white">
          <i class="fa-regular fa-clock text-[12px] opacity-95"></i>
          <?php echo $tx('header_cta', 'IPTV Trial'); ?>
          <i class="fa-solid fa-arrow-right text-[12px] opacity-95"></i>
        </a>
      </div>

      <!-- Countries (AFTER CTA button) -->
      <div class="px-4 pb-8 mt-4 text-center">
        <div class="mb-2 text-white/85 text-sm">
          <div class="flex items-center justify-center gap-2">
            <span class="fi fis fi-<?php echo esc_attr($current_item['flag']); ?> text-base"></span>
            <span class="font-semibold tracking-wide"><?php echo strtoupper( esc_html($current_item['slug']) ); ?></span>
            <span class="mx-1.5 inline-block h-1 w-1 rounded-full bg-white/50 align-middle"></span>
            <span class="opacity-80"><?php echo $tx('choose_country','Choose country'); ?></span>
          </div>
        </div>

        <ul class="grid grid-cols-3 gap-3">
          <?php foreach ($others as $it): ?>
            <li>
              <a href="<?php echo esc_url(webtv_current_page_alternate_url($it['slug'])); ?>"
                 class="flex flex-col items-center justify-center rounded-md
                        bg-white/[0.05] border border-white/10
                        hover:bg-white/[0.09] hover:border-white/20
                        active:scale-[0.98] transition-all duration-150 py-2 px-1"
                 title="<?php echo esc_attr(strtoupper($it['slug'])); ?>">
                <span class="fi fis fi-<?php echo esc_attr($it['flag']); ?> text-[16px] leading-none"></span>
                <span class="mt-1 text-[11px] leading-4 text-white/70">
                  <?php echo esc_html($seo_labels[$it['slug']] ?? strtoupper($it['slug'])); ?>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

    </div>
  </aside>
</header>

<script>
/* (scripts unchanged) */
(function () {
  const $ = s => document.querySelector(s);

  const header = $('#site-header');
  const body = document.body;
  const setHeaderState = () => {
    if (body.classList.contains('menu-open')) return;
    const scrolled = window.scrollY > 8;
    header.classList.toggle('backdrop-blur', scrolled);
    header.classList.toggle('bg-gray-950/70', scrolled);
    header.classList.toggle('border-white/10', scrolled);
    header.classList.toggle('bg-transparent', !scrolled);
    header.classList.toggle('border-transparent', !scrolled);
  };
  setHeaderState();
  window.addEventListener('scroll', setHeaderState, { passive: true });

  const wrap = $('#lang-wrap'), btn = $('#lang-btn'), menu = $('#lang-menu');
  if (wrap && btn && menu) {
    const open = () => { menu.style.width = btn.getBoundingClientRect().width + 'px'; wrap.setAttribute('data-open','true'); btn.setAttribute('aria-expanded','true'); };
    const close = () => { wrap.setAttribute('data-open','false'); btn.setAttribute('aria-expanded','false'); };
    btn.addEventListener('click', e => { e.stopPropagation(); (wrap.getAttribute('data-open')==='true') ? close() : open(); });
    document.addEventListener('click', e => { if (!menu.contains(e.target) && e.target !== btn) close(); });
    window.addEventListener('resize', () => { if (wrap.getAttribute('data-open')==='true') menu.style.width = btn.getBoundingClientRect().width + 'px'; });
  }

  const openBtn   = $('#mobile-toggle');
  const closeBtn  = $('#mobile-close');
  const panel     = $('#mobile-panel');
  const backdrop  = $('#mobile-backdrop');

  let scrollY = 0;

  function lockBody() {
    scrollY = window.scrollY || window.pageYOffset;
    document.body.style.position = 'fixed';
    document.body.style.top = `-${scrollY}px`;
    document.body.style.left = '0'; document.body.style.right = '0'; document.body.style.width = '100%';
  }
  function unlockBody() {
    document.body.style.position = ''; document.body.style.top = ''; document.body.style.left = '';
    document.body.style.right = ''; document.body.style.width = ''; window.scrollTo(0, scrollY);
  }

  function showDrawer() {
    if (!panel || document.body.classList.contains('menu-open')) return;
    if (document.activeElement) { document.activeElement.blur?.(); }

    document.body.classList.add('menu-open');

    backdrop.classList.remove('invisible','pointer-events-none');
    requestAnimationFrame(() => { backdrop.style.opacity = '1'; });

    panel.setAttribute('aria-hidden','false');
    openBtn?.setAttribute('aria-expanded','true');
    panel.style.transition = 'transform .30s ease-out';
    panel.style.transform  = 'translateX(0)';
    lockBody();
  }

  function hideDrawer() {
    if (!panel || !document.body.classList.contains('menu-open')) return;

    panel.style.transform = 'translateX(100%)';
    backdrop.style.opacity = '0';

    setTimeout(() => {
      backdrop.classList.add('invisible','pointer-events-none');
      panel.setAttribute('aria-hidden','true');
      document.body.classList.remove('menu-open');
      setHeaderState();
    }, 300);

    openBtn?.setAttribute('aria-expanded','false');
    unlockBody();
  }

  panel && (panel.style.transform = 'translateX(100%)');
  backdrop && (backdrop.style.transition = 'opacity .25s ease', backdrop.classList.add('invisible','pointer-events-none'));

  openBtn?.addEventListener('click', showDrawer);
  closeBtn?.addEventListener('click', hideDrawer);
  backdrop?.addEventListener('click', hideDrawer);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') hideDrawer(); });
  window.addEventListener('resize', () => { if (window.innerWidth >= 768) hideDrawer(); }, { passive:true });

  window.addEventListener('hashchange', () => { if (location.hash === '#content') hideDrawer(); }, { passive:true });
})();

document.addEventListener('DOMContentLoaded', function () {
  if (!document.body.classList.contains('home')) {
    document.querySelectorAll('#primary-menu a[href*="#"], #mobile-menu a[href*="#"]').forEach(function(a){
      a.removeAttribute('aria-current');
      var li = a.closest('li');
      if (li) {
        li.className = li.className.replace(/\bcurrent[_-][^\s]+/g, '')
                                   .replace(/\bcurrent\b/g, '')
                                   .trim();
      }
    });
  }
});
</script>

<style>
/* (styles unchanged) */
#primary-menu > li > a{
  display:block; padding:.6rem .85rem; border-radius:.75rem;
  color:rgba(255,255,255,.9); font-weight:500;
  letter-spacing:.03em; font-size:1rem;
  transition:background-color .15s ease, color .15s ease, font-weight .15s ease;
  position:relative; overflow:hidden;
}
@media (min-width: 1280px){
  #primary-menu > li > a{ font-size:1.05rem; letter-spacing:.035em; }
}
#primary-menu > li > a::after{
  content:""; position:absolute; inset:-1px;
  background:linear-gradient(120deg, rgba(255,255,255,.18), rgba(255,255,255,0) 40%);
  transform:translateX(-120%) skewX(-15deg); transition:transform .6s ease; pointer-events:none;
}
#primary-menu > li:hover > a::after{ transform:translateX(120%) skewX(-15deg); }
#primary-menu > li:hover > a{ background:rgba(255,255,255,.08); color:#fff; font-weight:700; }
#primary-menu > li.current-menu-item > a{ background:rgba(255,255,255,.12); color:#fff; font-weight:700; }

#mobile-menu{ list-style:none; margin:0; padding:0; }
#mobile-menu > li + li{ border-top:1px solid rgba(255,255,255,.10); }
#mobile-menu > li > a{
  display:block; padding:.9rem .25rem; font-size:1rem; font-weight:500; text-align:left;
  color:rgba(255,255,255,.92); transition:color .2s ease, font-weight .2s ease;
}
#mobile-menu > li > a:hover{ color:#fff; font-weight:700; }

#lang-btn{ transition: background-color .2s, box-shadow .2s !important; }
#lang-wrap[data-open="false"] #lang-menu{ visibility:hidden; opacity:0; transform:translateY(-4px) scaleY(.98); pointer-events:none; }
#lang-wrap[data-open="true"] #lang-btn{ border-left:2px solid #6b7cff; border-right:2px solid #6b7cff; border-top:2px solid #6b7cff; border-bottom:0; border-radius:12px 12px 0 0; }
#lang-wrap[data-open="true"] #lang-menu{
  visibility:visible; opacity:1; transform:translateY(0) scaleY(1); margin-top:-2px;
  border-left:2px solid #6b7cff; border-right:2px solid #6b7cff; border-bottom:2px solid #6b7cff; border-top:0;
  border-bottom-left-radius:12px; border-bottom-right-radius:12px; transition:opacity .15s ease, transform .15s ease;
}

.btn-cta{
  position:relative; overflow:hidden; background:linear-gradient(90deg,#6366f1,#7c3aed);
  box-shadow:0 6px 18px rgba(99,102,241,.22); animation:ctaGlow 6s cubic-bezier(.4,0,.2,1) infinite;
}
.btn-cta i{ transition:transform .25s ease; }
.btn-cta:hover i{ transform:translateX(4px); }
.btn-cta::after{
  content:""; position:absolute; inset:-1px;
  background:linear-gradient(120deg,rgba(255,255,255,.18),rgba(255,255,255,0) 40%);
  transform:translateX(-120%) skewX(-15deg); transition:transform .6s ease; pointer-events:none;
}
.btn-cta:hover::after{ transform:translateX(120%) skewX(-15deg); }
.btn-cta::before{
  content:""; position:absolute; inset:-30%;
  background:radial-gradient(60% 60% at 50% 50%, rgba(255,255,255,.18), rgba(255,255,255,0) 70%);
  opacity:0; transform:scale(.9); animation:ctaLight 6s cubic-bezier(.4,0,.2,1) infinite;
  pointer-events:none;
}
@keyframes ctaGlow{ 0%,100%{ box-shadow:0 6px 18px rgba(99,102,241,.20); filter:brightness(1);} 30%,70%{ box-shadow:0 10px 26px rgba(99,102,241,.36); filter:brightness(1.06);} }
@keyframes ctaLight{ 0%,100%{ opacity:0; transform:scale(.9);} 35%,65%{ opacity:.22; transform:scale(1);} }
@media (prefers-reduced-motion: reduce){ .btn-cta, .btn-cta::before{ animation:none !important; } }

#mobile-backdrop{ transition: opacity .25s ease; }
#mobile-panel{ will-change: transform; transition: transform .30s ease-out; }

body.menu-open #site-header{
  backdrop-filter: none !important;
  -webkit-backdrop-filter: none !important;
  background-color: rgba(17, 24, 39, 0.70) !important;
  border-color: rgba(255,255,255,0.10) !important;
}

.btn-cta--mobile{
  position:relative; overflow:hidden;
  background:linear-gradient(90deg,#6366f1,#7c3aed);
  box-shadow:0 6px 18px rgba(99,102,241,.22);
  animation:ctaFloat 5.5s ease-in-out infinite, waveMove 12s ease-in-out infinite;
}
.btn-cta--mobile::before, .btn-cta--mobile::after{ content:""; position:absolute; inset:0; pointer-events:none; }
.btn-cta--mobile::before{
  background:
    radial-gradient(60% 100% at 0% 0%, rgba(255,255,255,.16), rgba(255,255,255,0) 60%),
    radial-gradient(80% 120% at 100% 100%, rgba(255,255,255,.10), rgba(255,255,255,0) 70%);
  background-size:200% 200%, 200% 200%; mix-blend-mode:screen;
  animation:waveMove 12s ease-in-out infinite;
}
.btn-cta--mobile::after{
  background:linear-gradient(120deg, rgba(255,255,255,.20), rgba(255,255,255,0) 40%);
  transform:translateX(-120%) skewX(-15deg);
  animation:shine 10s cubic-bezier(.4,0,.2,1) infinite;
}

@keyframes ctaFloat{ 0%,100%{ transform:translateY(0) } 50%{ transform:translateY(-3px) } }
@keyframes waveMove{ 0%,100%{ background-position:0% 50%, 100% 50% } 50%{ background-position:100% 50%, 0% 50% } }
@keyframes shine{
  0%,75%{ transform:translateX(-120%) skewX(-15deg); }
  85%   { transform:translateX(120%)  skewX(-15deg); }
  100%  { transform:translateX(120%)  skewX(-15deg); }
}

#site-header .custom-logo-link{ display:inline-flex; align-items:center; line-height:1; }

@media (max-width: 768px){
  .header-logo img{ height:18px !important; }
}

body:not(.home) #primary-menu li[class*="current"] > a[href*="#"],
body:not(.home) #mobile-menu  li[class*="current"] > a[href*="#"],
body:not(.home) #primary-menu a[href*="#"][aria-current],
body:not(.home) #mobile-menu  a[href*="#"][aria-current]{
  background: transparent !important;
  color: rgba(255,255,255,.9) !important;
  font-weight: 500 !important;
}
body:not(.home) #primary-menu li[class*="current"] > a[href*="#"]:hover,
body:not(.home) #mobile-menu  li[class*="current"] > a[href*="#"]:hover{
  background: rgba(255,255,255,.08) !important;
  color: #fff !important;
  font-weight: 700 !important;
}
</style>

<?php wp_footer(); ?>
</body>
</html>
