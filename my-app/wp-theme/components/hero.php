<?php

/**
 * HERO — Background + Floating icons + Channels Swiper (between title & desc)
 *         + Compatibility devices + CTAs that MATCH header hover effect
 *         + AOS smooth entrance animations (if AOS is loaded)
 *
 * Locale fix:
 * - Uses webtv_current_locale() from helpers.php (with safe fallback)
 * - Loads channel logos from assets/channels/{locale}/, fallback to /us/ only if empty
 * - Channel logo <img> alt is locale-aware (e.g. FR: "IPTV En France", IT: "IPTV Italia")
 */

$t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
$tx = fn($k, $d = '') => esc_html($t[$k] ?? $d);

/* -------- Locale (robust) -------- */
if (function_exists('webtv_current_locale')) {
  $channel_locale = webtv_current_locale(); // expects: 'us','fr','de',...
} else {
  // Fallback detection from request path
  $channel_locale = 'us';
  $uri = $_SERVER['REQUEST_URI'] ?? '/';
  if (preg_match('~^/([a-z]{2})(?:/|$)~i', $uri, $m)) {
    $channel_locale = strtolower($m[1]);
  }
}

/* -------- Load logos; strict to locale, then fallback to US if empty -------- */
function webtv_load_channel_logos_strict($loc)
{
  $out = [];
  $dir = trailingslashit(get_template_directory())     . "assets/channels/{$loc}";
  $uri = trailingslashit(get_template_directory_uri()) . "assets/channels/{$loc}";
  if (is_dir($dir)) {
    $files = glob($dir . '/*.webp');
    if (!empty($files)) {
      // Sort numerically if files are 1.webp, 2.webp, ...
      usort($files, function ($a, $b) {
        $na = (int)preg_replace('/\D+/', '', basename($a));
        $nb = (int)preg_replace('/\D+/', '', basename($b));
        return $na <=> $nb;
      });
      foreach ($files as $f) $out[] = $uri . '/' . basename($f);
      return $out;
    }
  }
  // Fallback to us only if locale had no files
  if ($loc !== 'us') {
    $dir = trailingslashit(get_template_directory())     . "assets/channels/us";
    $uri = trailingslashit(get_template_directory_uri()) . "assets/channels/us";
    if (is_dir($dir)) {
      $files = glob($dir . '/*.webp');
      if (!empty($files)) {
        usort($files, function ($a, $b) {
          $na = (int)preg_replace('/\D+/', '', basename($a));
          $nb = (int)preg_replace('/\D+/', '', basename($b));
          return $na <=> $nb;
        });
        foreach ($files as $f) $out[] = $uri . '/' . basename($f);
      }
    }
  }
  return $out;
}

$logos = webtv_load_channel_logos_strict($channel_locale);
$logos = array_slice($logos, 0, 44);

/* -------- Locale-aware alt text for channel logos -------- */
/* You can tweak labels to your preferred capitalization. */
$logo_alt_map = [
  'us' => 'IPTV USA',
  'uk' => 'IPTV UK',
  'ca' => 'IPTV Canada',
  'fr' => 'IPTV En France',     // requested form
  'de' => 'IPTV Deutschland',
  'it' => 'IPTV Italia',
  'es' => 'IPTV España',
  'nl' => 'IPTV Nederland',
  'se' => 'IPTV Sverige',
  'no' => 'IPTV Norge',
];
/* Allow overriding via translations.json key if you ever want to: */
$logo_alt_default = $logo_alt_map[$channel_locale] ?? 'IPTV';
$logo_alt = $t['hero_logo_alt'] ?? $logo_alt_default;

/* Optional hero background from Customizer */
$bg = get_theme_mod('hero_bg_image');

/* -------- Localized slugs for CTAs -------- */
$prices_slug = ltrim($tx('prices_slug', 'pricing'), '#'); // remove any accidental leading "#"
$trial_slug  = trim($tx('trial_slug', 'trial'), '/');

/* Anchor for pricing */
$pricing_url = home_url('/') . '#' . $prices_slug;

/* Page for trial */
$trial_url   = home_url('/' . $trial_slug . '/');

/* (Legacy) Intrinsic dims from theme URL (not used by logos anymore, kept for compatibility) */
function webtv_dims_from_theme_url($url)
{
  $theme_uri = trailingslashit(get_template_directory_uri());
  $theme_dir = trailingslashit(get_template_directory());
  if (strpos($url, $theme_uri) !== 0) return [120, 60]; // fallback
  $rel = ltrim(substr($url, strlen($theme_uri)), '/');
  $abs = $theme_dir . $rel;
  if (!file_exists($abs)) return [120, 60];
  $dim = @getimagesize($abs);
  if (is_array($dim) && isset($dim[0], $dim[1]) && $dim[0] > 0 && $dim[1] > 0) {
    return [(int)$dim[0], (int)$dim[1]];
  }
  return [120, 60];
}

/* -------- Helper: pick -120/-240 variants + build srcset/sizes (fallback to original) -------- */
function webtv_logo_srcset_small($url)
{
  $theme_uri = trailingslashit(get_template_directory_uri());
  $theme_dir = trailingslashit(get_template_directory());
  // Defaults roughly matching visual size (~60–76px tall)
  $fallbackW = 120;
  $fallbackH = 60;

  // If not theme-relative, just return as-is
  if (strpos($url, $theme_uri) !== 0) {
    return ['src' => $url, 'srcset' => '', 'sizes' => '', 'w' => $fallbackW, 'h' => $fallbackH];
  }

  // Map public URL → disk path
  $rel = ltrim(substr($url, strlen($theme_uri)), '/');
  $abs = $theme_dir . $rel;

  $ext  = pathinfo($abs, PATHINFO_EXTENSION);
  $name = basename($abs, '.' . $ext);
  $dir  = dirname($abs);

  $v120 = $dir . '/' . $name . '-120.' . $ext;
  $v240 = $dir . '/' . $name . '-240.' . $ext;

  // Build public URLs for variants
  $base_rel = ltrim(str_replace($theme_dir, '', $dir), '/');
  $url120 = trailingslashit($theme_uri) . $base_rel . '/' . $name . '-120.' . $ext;
  $url240 = trailingslashit($theme_uri) . $base_rel . '/' . $name . '-240.' . $ext;

  // Dimensions: prefer 120 variant if present, else original, else fallback
  $w = $fallbackW;
  $h = $fallbackH;
  $probe = file_exists($v120) ? $v120 : (file_exists($abs) ? $abs : null);
  if ($probe) {
    $dim = @getimagesize($probe);
    if (is_array($dim) && isset($dim[0], $dim[1]) && $dim[0] > 0 && $dim[1] > 0) {
      $w = (int)$dim[0];
      $h = (int)$dim[1];
    }
  }

  if (file_exists($v120) && file_exists($v240)) {
    return [
      'src'    => $url120,
      'srcset' => $url120 . ' 120w, ' . $url240 . ' 240w',
      'sizes'  => '(max-width: 768px) 96px, 120px',
      'w'      => $w,
      'h'      => $h
    ];
  }
  if (file_exists($v120)) {
    return [
      'src'    => $url120,
      'srcset' => $url120 . ' 120w',
      'sizes'  => '120px',
      'w'      => $w,
      'h'      => $h
    ];
  }

  // Fallback to original
  return ['src' => $url, 'srcset' => '', 'sizes' => '', 'w' => $w, 'h' => $h];
}
?>
<section id="hero" class="relative min-h-[100svh] w-full overflow-hidden text-white isolate">
  <!-- Background -->
  <div class="absolute inset-0 -z-10">
    <?php if ($bg): ?>
      <img src="<?php echo esc_url($bg); ?>" alt="" class="h-full w-full object-cover opacity-20">
    <?php endif; ?>
    <div class="absolute inset-0 bg-gradient-to-br from-gray-900 via-indigo-900 to-gray-900 opacity-55"></div>
    <div class="absolute inset-0 pointer-events-none">
      <div class="absolute left-1/2 top-[46%] -translate-x-1/2 -translate-y-1/2 h-[56vmin] w-[56vmin] rounded-full bg-indigo-500/10 blur-[80px]"></div>
    </div>
    <div class="absolute inset-0 bg-[radial-gradient(120%_75%_at_50%_40%,transparent_0%,rgba(0,0,0,.34)_70%,rgba(0,0,0,.6)_100%)]"></div>
  </div>

  <!-- Floating IPTV-related icons -->
  <div class="pointer-events-none absolute inset-0 -z-[5] opacity-25">
    <i class="fa-solid fa-tv absolute top-[12%] left-[6%] text-4xl md:text-5xl text-white/30 animate-float-slow"></i>
    <i class="fa-solid fa-wifi absolute top-[22%] left-[14%] text-2xl md:text-3xl text-white/25 animate-float-slower"></i>
    <i class="fa-solid fa-satellite-dish absolute top-[10%] right-[10%] text-4xl md:text-5xl text-white/25 animate-float"></i>
    <i class="fa-solid fa-clapperboard absolute top-[22%] right-[5%] text-3xl md:text-4xl text-white/20 animate-float-slower"></i>
    <i class="fa-solid fa-mobile-screen-button absolute top-[48%] left-[10%] text-4xl md:text-5xl text-white/25 animate-float-delayed"></i>
    <i class="fa-solid fa-play absolute top-[50%] right-[14%] text-5xl md:text-6xl text-white/15 animate-float-slowest"></i>
  </div>

  <!-- Content -->
  <div class="container mx-auto px-4 pt-28 md:pt-36 pt-safe pb-6 w-full">
    <div class="max-w-5xl mx-auto text-center">
      <h1 class="text-[31px] leading-[1.15] md:text-6xl md:leading-tight font-extrabold drop-shadow" data-aos="fade-up">
        <?php echo $tx('hero_title', 'Watch Live TV Anywhere in the World'); ?>
      </h1>

      <!-- ===== Channels Swiper (between title & description) ===== -->
      <?php if (!empty($logos)) : ?>
        <div class="mt-2 md:mt-6" data-aos="fade-up" data-aos-delay="120" role="presentation" aria-hidden="true">
          <div class="max-w-5xl mx-auto">
            <div id="channelsSwiper" class="channels-swiper swiper">
              <div class="swiper-wrapper">
                <?php foreach ($logos as $src): $a = webtv_logo_srcset_small($src); ?>
                  <div class="swiper-slide chan-slide">
                    <img
                      src="<?php echo esc_url($a['src']); ?>"
                      <?php if (!empty($a['srcset'])): ?>srcset="<?php echo esc_attr($a['srcset']); ?>" <?php endif; ?>
                      <?php if (!empty($a['sizes'])):  ?>sizes="<?php echo esc_attr($a['sizes']);  ?>" <?php endif; ?>
                      alt="<?php echo esc_attr($logo_alt); ?>"
                      width="<?php echo (int)$a['w']; ?>" height="<?php echo (int)$a['h']; ?>"
                      loading="lazy" decoding="async"
                      class="h-auto w-auto object-contain">
                  </div>
                <?php endforeach; ?>

                <?php foreach ($logos as $src): $a = webtv_logo_srcset_small($src); ?>
                  <div class="swiper-slide chan-slide" aria-hidden="true">
                    <img
                      src="<?php echo esc_url($a['src']); ?>"
                      <?php if (!empty($a['srcset'])): ?>srcset="<?php echo esc_attr($a['srcset']); ?>" <?php endif; ?>
                      <?php if (!empty($a['sizes'])):  ?>sizes="<?php echo esc_attr($a['sizes']);  ?>" <?php endif; ?>
                      alt="<?php echo esc_attr($logo_alt); ?>"
                      width="<?php echo (int)$a['w']; ?>" height="<?php echo (int)$a['h']; ?>"
                      loading="lazy" decoding="async"
                      class="h-auto w-auto object-contain">
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <p class="mt-3 md:mt-5 text-[15px] md:text-lg text-white/85" data-aos="fade-up" data-aos-delay="200">
        <?php echo $tx('hero_paragraph', 'Premium IPTV with ultra-fast servers, 4K sports and movies, full EPG and VOD. Cut the cord and watch instantly on any device at home or on the go.'); ?>
      </p>

      <!-- Compatibility block -->
      <div class="mt-4 md:mt-6 flex flex-col items-center" data-aos="fade-up" data-aos-delay="260">
        <p class="text-[15px] md:text-xl font-semibold tracking-wide mb-3 md:mb-3 bg-clip-text text-transparent bg-gradient-to-r from-indigo-200 via-white to-indigo-100">
          <?php echo $tx('compatibility_hero', 'Compatible with phones, tablets, TVs and computers'); ?>
        </p>
        <div class="flex items-center justify-center gap-6 md:gap-12 text-white/90">
          <i class="fa-solid fa-mobile-screen-button text-4xl md:text-5xl" title="Phone"></i>
          <i class="fa-solid fa-tablet-screen-button text-4xl md:text-5xl" title="Tablet"></i>
          <i class="fa-solid fa-tv text-4xl md:text-5xl" title="TV"></i>
          <i class="fa-solid fa-desktop text-4xl md:text-5xl" title="Computer"></i>
        </div>
      </div>

      <!-- CTAs -->
      <div class="hero-ctas mt-5 md:mt-7 flex flex-wrap items-center justify-center gap-3 md:gap-4" data-aos="fade-up" data-aos-delay="320">
        <a href="<?php echo esc_url($pricing_url); ?>"
          class="btn-cta inline-flex items-center justify-center gap-2 rounded-2xl px-6 py-3 md:px-8 md:py-3.5 text-[16px] md:text-[17px] font-semibold text-white"
          aria-label="<?php echo $tx('cta_primary_aria', 'View plans and pricing for IPTV subscription'); ?>">
          <span><?php echo $tx('cta_primary', 'View Plans'); ?></span>
          <i class="fa-solid fa-arrow-right text-[13px] md:text-[14px] opacity-90"></i>
        </a>

        <a href="<?php echo esc_url($trial_url); ?>"
          class="btn-outline-like-header inline-flex items-center justify-center gap-2 rounded-2xl px-6 py-3 md:px-8 md:py-3.5 text-[16px] md:text-[17px] font-semibold"
          aria-label="<?php echo $tx('cta_secondary_aria', 'Start your IPTV trial'); ?>">
          <span><?php echo $tx('cta_secondary', 'Get IPTV Trial'); ?></span>
        </a>
      </div>


      <!-- Trustpilot -->
      <div class="mt-6 md:mt-10" data-aos="fade-up" data-aos-delay="380">
        <div class="inline-flex items-center gap-3 rounded-xl bg-white/5 ring-1 ring-white/10 px-4 py-2.5 md:px-5 md:py-3">
          <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5 md:h-6 md:w-6 shrink-0 text-emerald-400" fill="currentColor">
            <path d="M12 2.25l2.472 5.76 6.278.46-4.77 3.98 1.47 6.05L12 15.98l-5.45 2.52 1.47-6.05-4.77-3.98 6.278-.46L12 2.25z" />
          </svg>
          <span class="text-sm md:text-base font-semibold">4.8/5</span>
          <span class="flex items-center gap-0.5 text-amber-400">
            <i class="fa-solid fa-star text-[14px] md:text-[15px]"></i><i class="fa-solid fa-star text-[14px] md:text-[15px]"></i><i class="fa-solid fa-star text-[14px] md:text-[15px]"></i><i class="fa-solid fa-star text-[14px] md:text-[15px]"></i><i class="fa-solid fa-star-half-stroke text-[14px] md:text-[15px]"></i>
          </span>
          <span class="text-[15px] md:text-[18px] text-white/90"><?php echo $tx('trustpilot_heading', 'Excellent on Trustpilot'); ?></span>
        </div>

        <p class="mt-2 md:mt-3 text-sm md:text-base text-white/80">
          <?php echo $tx('trustpilot_text', 'Customers love our ultra-stable streams, fast support, and instant setup—thousands rate us Excellent on Trustpilot.'); ?>
        </p>

        <!-- 7-day: glowing text only -->
        <div class="mt-2 md:mt-3">
          <span class="inline-flex items-center gap-2 px-2 py-1 text-sm md:text-[15px] text-white glow-soft">
            <i class="fa-solid fa-circle-check text-green-400"></i>
            <?php echo $tx('money_back_text', '7-day money-back guarantee'); ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  /* Swiper: continuous marquee that never pauses */
  document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('channelsSwiper');
    if (el && typeof Swiper !== 'undefined') {
      const swiper = new Swiper('#channelsSwiper', {
        slidesPerView: 'auto',
        /* MOBILE closer spacing */
        spaceBetween: 10,
        loop: true,
        loopAdditionalSlides: 50,
        allowTouchMove: false,
        simulateTouch: false,
        watchSlidesProgress: true,
        speed: 14000,
        autoplay: {
          delay: 0,
          disableOnInteraction: false,
          pauseOnMouseEnter: false
        },
        freeMode: true,
        freeModeMomentum: false,
        breakpoints: {
          480: {
            spaceBetween: 12,
            speed: 13500
          },
          640: {
            spaceBetween: 22,
            speed: 13000
          },
          768: {
            spaceBetween: 30,
            speed: 12000
          } // desktop+
        }
      });
      const resume = () => {
        try {
          swiper.autoplay.start();
        } catch (e) {}
      };
      ['click', 'visibilitychange', 'resize'].forEach(evt => {
        window.addEventListener(evt, resume, {
          passive: true
        });
        el.addEventListener(evt, resume, {
          passive: true
        });
      });
    }

    // AOS init (only if available)
    if (window.AOS && typeof AOS.init === 'function') {
      AOS.init({
        duration: 700,
        easing: 'ease-out',
        once: true,
        offset: 40
      });
    }
  });
</script>

<style>
  /* Floating animations */
  @keyframes float {

    0%,
    100% {
      transform: translateY(0)
    }

    50% {
      transform: translateY(-10px)
    }
  }

  @keyframes float-slow {

    0%,
    100% {
      transform: translateY(0)
    }

    50% {
      transform: translateY(-14px)
    }
  }

  @keyframes float-slowest {

    0%,
    100% {
      transform: translateY(0)
    }

    50% {
      transform: translateY(-18px)
    }
  }

  .animate-float {
    animation: float 6s ease-in-out infinite
  }

  .animate-float-slow {
    animation: float-slow 7s ease-in-out infinite
  }

  .animate-float-slowest {
    animation: float-slowest 9s ease-in-out infinite
  }

  .animate-float-slower {
    animation: float 8s ease-in-out infinite
  }

  .animate-float-delayed {
    animation: float 7.5s ease-in-out infinite;
    animation-delay: .8s
  }

  @media (prefers-reduced-motion:reduce) {

    .animate-float,
    .animate-float-slow,
    .animate-float-slowest,
    .animate-float-slower,
    .animate-float-delayed {
      animation: none !important
    }
  }

  /* iOS safe-area helper so top padding always feels right on notched devices */
  @media (max-width: 767px) {
    .pt-safe {
      padding-top: calc(env(safe-area-inset-top, 0px) + 7rem);
    }
  }

  /* ===== Secondary button: unfilled, gradient border, SAME sheen behaviour as header .btn-cta ===== */
  .btn-outline-like-header {
    color: #fff;
    background: transparent;
    border: 2px solid transparent;
    border-radius: 1rem;
    position: relative;
    overflow: hidden;
  }

  .btn-outline-like-header::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    padding: 2px;
    background: linear-gradient(90deg, #6366f1, #7c3aed);
    mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
    -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
    mask-composite: exclude;
    -webkit-mask-composite: xor;
    pointer-events: none;
  }

  .btn-outline-like-header::after {
    content: "";
    position: absolute;
    inset: -1px;
    border-radius: inherit;
    opacity: 0;
    background: linear-gradient(120deg, rgba(255, 255, 255, .18), rgba(255, 255, 255, 0) 40%);
    transform: translateX(-120%) skewX(-15deg);
    transition: transform .6s ease, opacity .3s ease;
    pointer-events: none;
  }

  .btn-outline-like-header:hover::after {
    opacity: 1;
    transform: translateX(120%) skewX(-15deg);
  }

  /* ===== Channels Swiper ===== */
  .channels-swiper {
    width: 100%;
    border-radius: 22px;
    padding: 12px 6px;
    background: transparent;
    overflow: hidden;
  }

  .channels-swiper .swiper-wrapper {
    transition-timing-function: linear !important;
  }

  .chan-slide {
    width: auto;
    display: grid;
    place-items: center;
    padding: 6px 8px;
  }

  @media (max-width: 480px) {

    /* even tighter padding on very small screens */
    .chan-slide {
      padding: 4px 6px;
    }

    .channels-swiper {
      padding: 10px 4px;
    }
  }

  .chan-slide img {
    height: clamp(32px, 6vmin, 76px);
    width: auto;
    opacity: .94;
    filter: drop-shadow(0 2px 6px rgba(2, 6, 23, .30));
  }

  /* 7-day badge glow */
  @keyframes glowSoft {

    0%,
    100% {
      filter: drop-shadow(0 0 0 rgba(99, 102, 241, 0))
    }

    50% {
      filter: drop-shadow(0 0 8px rgba(99, 102, 241, .6))
    }
  }

  .glow-soft {
    animation: glowSoft 3.2s ease-in-out infinite;
  }

  /* ==== FIX horizontal scroll leaks ==== */
  html,
  body {
    overflow-x: hidden;
  }

  #hero {
    overflow-x: hidden;
  }

  /* (Removed the old rule that forced overflow:visible on svh sections) */
</style>