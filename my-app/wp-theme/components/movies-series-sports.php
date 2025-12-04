<?php
/**
 * MOVIES + SERIES + SPORTS
 * - Locale-aware asset loading (matches JSON locales)
 * - Continuous marquee sliders like Hero (no click/hover pause)
 * - Floating icons: soccer, F1 flag, popcorn, clapperboard
 * - AOS animations: fade-left / fade-right / zoom-in
 * - CTA uses play icon
 */

$args = isset($args) && is_array($args) ? $args : [];

/* Translation helper */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
  }
}

/* Detect locale (using helpers.php robust detection) */
$locale = function_exists('webtv_current_locale') ? webtv_current_locale() : 'us';

/**
 * Load posters for given locale with fallback
 * - Only include "master" files (exclude -320.webp, -480.webp, etc.)
 */
function webtv_load_locale_posters($type, $loc) {
  $out=[];
  $dir=trailingslashit(get_template_directory())."assets/{$type}/{$loc}";
  $uri=trailingslashit(get_template_directory_uri())."assets/{$type}/{$loc}";
  if (is_dir($dir)) {
    $files=glob($dir.'/*.webp');
    if ($files) {
      natsort($files);
      foreach ($files as $f) {
        $base = basename($f);
        // Skip size-suffixed variants like 1-320.webp, 1-480.webp, etc.
        if (preg_match('/-\d+(?=\.webp$)/', $base)) continue;
        $out[] = $uri.'/'.$base;
      }
      if ($out) return $out;
    }
  }
  // Fallback to US if locale empty
  if ($loc !== 'us') {
    $dir_us=trailingslashit(get_template_directory())."assets/{$type}/us";
    $uri_us=trailingslashit(get_template_directory_uri())."assets/{$type}/us";
    if (is_dir($dir_us)) {
      $files=glob($dir_us.'/*.webp');
      if ($files) {
        natsort($files);
        foreach ($files as $f) {
          $base = basename($f);
          if (preg_match('/-\d+(?=\.webp$)/', $base)) continue;
          $out[] = $uri_us.'/'.$base;
        }
      }
    }
  }
  return $out;
}

/**
 * Build responsive sources (looks for -320.webp and -480.webp siblings)
 * - Bias to smaller picks via sizes to satisfy Lighthouse
 */
function webtv_poster_sources(string $url): array {
  $theme_uri = trailingslashit(get_template_directory_uri());
  $theme_dir = trailingslashit(get_template_directory());

  $out = ['src'=>$url,'srcset'=>'','sizes'=>'(max-width:480px) 42vw, (max-width:1024px) 24vw, 140px','w'=>300,'h'=>450];

  if (strpos($url, $theme_uri) !== 0) return $out;

  $rel  = ltrim(substr($url, strlen($theme_uri)), '/');
  $abs  = $theme_dir . $rel;
  $dir  = dirname($abs);
  $name = pathinfo($abs, PATHINFO_FILENAME);
  $ext  = pathinfo($abs, PATHINFO_EXTENSION);

  if (file_exists($abs)) {
    $dim = @getimagesize($abs);
    if (is_array($dim) && $dim[0]>0 && $dim[1]>0) { $out['w']=(int)$dim[0]; $out['h']=(int)$dim[1]; }
  }

  $cands = [];
  $pick  = $url;

  $p320 = "$dir/{$name}-320.$ext";
  $p480 = "$dir/{$name}-480.$ext";

  if (file_exists($p320)) {
    $u320 = $theme_uri . ltrim(str_replace($theme_dir,'',$p320),'/');
    $cands[] = $u320 . ' 320w';
    $pick    = $u320; // default to 320 for our small cards
  }
  if (file_exists($p480)) {
    $u480 = $theme_uri . ltrim(str_replace($theme_dir,'',$p480),'/');
    $cands[] = $u480 . ' 480w';
  }
  // Include original last
  $cands[] = $url . ' ' . $out['w'] . 'w';

  $out['src']    = $pick;
  $out['srcset'] = implode(', ', $cands);

  return $out;
}

$movies = webtv_load_locale_posters('movies',$locale);
$series = webtv_load_locale_posters('series',$locale);

/* Country-aware sports line */
$events_by_country = [
  'us'=>'NFL, NBA, MLB, NHL, MLS, UFC, Formula 1, Grand Slams',
  'fr'=>'Ligue 1, Roland-Garros, Tour de France, Rugby, Formule 1',
  'de'=>'Bundesliga, Champions League, Formel 1, Biathlon',
  'es'=>'LaLiga, Copa del Rey, MotoGP, Fórmula 1',
  'it'=>'Serie A, Champions League, Formula 1 (Monza), MotoGP',
  'uk'=>'Premier League, Champions League, Six Nations, Wimbledon, Formula 1',
  'ca'=>'NHL Stanley Cup, NBA, CFL, MLS, UFC, Formula 1 (Canadian GP)',
  'nl'=>'Eredivisie, Champions League, Formula 1 (Dutch GP)',
  'se'=>'Allsvenskan, SHL, Winter sports, Formula 1',
  'no'=>'Eliteserien, Winter sports, Formula 1'
];
$sports_line = $events_by_country[$locale] ?? $events_by_country['us'];

/* Localized pricing anchor for CTA */
$prices_slug = ltrim($tx('prices_slug','pricing'), '#');
$pricing_url = home_url('/') . '#' . $prices_slug;
?>
<section id="movies-series-sports" class="relative text-white isolate">
  <!-- Background + floating icons -->
  <div class="absolute inset-0 -z-10">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0b0d16] via-[#0f1224] to-[#0a0c14]"></div>
    <div class="pointer-events-none absolute inset-0 opacity-[0.15]">
      <i class="fa-solid fa-futbol absolute top-[10%] left-[6%] text-5xl md:text-7xl animate-float-slow"></i>
      <i class="fa-solid fa-flag-checkered absolute bottom-[12%] right-[8%] text-5xl md:text-7xl animate-float"></i>
      <span class="absolute top-[20%] right-[12%] text-5xl md:text-7xl animate-float-slowest">🍿</span>
      <i class="fa-solid fa-clapperboard absolute bottom-[16%] left-[8%] text-5xl md:text-7xl animate-float"></i>
    </div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background:linear-gradient(90deg,
           rgba(124,58,237,0) 0%,
           rgba(124,58,237,.50) 28%,
           rgba(229,9,20,.55) 62%,
           rgba(229,9,20,0) 100%);"></div>
  </div>

  <div class="max-w-6xl mx-auto px-4 py-12 md:py-16">
    <!-- SPORTS -->
    <div class="mb-12" data-aos="zoom-in">
      <h3 class="text-xl md:text-2xl font-bold text-center"><?php echo $tx('sports_title','Live Sports & Big Events'); ?></h3>
      <p class="mt-2 text-center text-white/80 max-w-3xl mx-auto">
        <?php echo $tx('sports_desc','Watch the competitions you care about in HD/4K — local leagues, continental cups and world championships.'); ?>
      </p>
      <p class="mt-1 text-center text-white/70 text-sm"><?php echo $tx('sports_events_line',$sports_line); ?></p>
      <div class="mt-5 flex flex-wrap items-center justify-center gap-3 md:gap-4" aria-hidden="true">
        <span class="sport-pill"><i class="fa-solid fa-futbol"></i><b><?php echo $tx('sport_soccer','Football'); ?></b></span>
        <span class="sport-pill"><i class="fa-solid fa-basketball"></i><b><?php echo $tx('sport_basketball','Basketball'); ?></b></span>
        <span class="sport-pill"><i class="fa-solid fa-football"></i><b><?php echo $tx('sport_american','American Football'); ?></b></span>
        <span class="sport-pill"><i class="fa-solid fa-hockey-puck"></i><b><?php echo $tx('sport_hockey','Hockey'); ?></b></span>
        <span class="sport-pill"><i class="fa-solid fa-baseball-bat-ball"></i><b><?php echo $tx('sport_baseball','Baseball'); ?></b></span>
        <span class="sport-pill"><i class="fa-solid fa-flag-checkered"></i><b><?php echo $tx('sport_f1','Formula 1'); ?></b></span>
      </div>
    </div>

    <!-- MOVIES -->
    <div class="mb-12" data-aos="fade-right">
      <h3 class="text-xl md:text-2xl font-bold text-center"><?php echo $tx('movies_title','Blockbuster Movies on Demand'); ?></h3>
      <p class="mt-2 text-center text-white/80 max-w-3xl mx-auto">
        <?php echo $tx('movies_desc','Stream thousands of movies — Hollywood hits, classics and new releases in 4K.'); ?>
      </p>
      <?php if (!empty($movies)): ?>
      <div class="mt-5">
        <div class="poster-rail" data-aos="zoom-in">
          <div id="msw-movies" class="swiper poster-swiper">
            <div class="swiper-wrapper">
              <?php foreach ($movies as $src): $a = webtv_poster_sources($src); ?>
                <div class="swiper-slide poster-slide">
                  <img
                    src="<?php echo esc_url($a['src']); ?>"
                    srcset="<?php echo esc_attr($a['srcset']); ?>"
                    sizes="<?php echo esc_attr($a['sizes']); ?>"
                    alt="Movie poster"
                    width="<?php echo (int)$a['w']; ?>" height="<?php echo (int)$a['h']; ?>"
                    loading="lazy" decoding="async">
                </div>
              <?php endforeach; ?>
              <!-- No second pass; Swiper loop will clone -->
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- SERIES -->
    <div data-aos="fade-left">
      <h3 class="text-xl md:text-2xl font-bold text-center"><?php echo $tx('series_title','TV Series & Shows'); ?></h3>
      <p class="mt-2 text-center text-white/80 max-w-3xl mx-auto">
        <?php echo $tx('series_desc','Binge the most-watched series and latest episodes — updated frequently, HD/4K where available.'); ?>
      </p>
      <?php if (!empty($series)): ?>
      <div class="mt-5">
        <div class="poster-rail" data-aos="zoom-in">
          <div id="msw-series" class="swiper poster-swiper">
            <div class="swiper-wrapper">
              <?php foreach ($series as $src): $a = webtv_poster_sources($src); ?>
                <div class="swiper-slide poster-slide">
                  <img
                    src="<?php echo esc_url($a['src']); ?>"
                    srcset="<?php echo esc_attr($a['srcset']); ?>"
                    sizes="<?php echo esc_attr($a['sizes']); ?>"
                    alt="Series poster"
                    width="<?php echo (int)$a['w']; ?>" height="<?php echo (int)$a['h']; ?>"
                    loading="lazy" decoding="async">
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="mt-8 text-center" data-aos="zoom-in">
        <a href="<?php echo esc_url($pricing_url); ?>"
           class="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white btn-cta">
          <i class="fa-solid fa-play text-[15px]" aria-hidden="true"></i>
          <span><?php echo $tx('movies_cta','Start watching now'); ?></span>
        </a>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof Swiper === 'undefined') return;

  const common = {
    slidesPerView: 'auto',
    spaceBetween: 18,
    loop: true,
    loopAdditionalSlides: 40,
    allowTouchMove: false,
    simulateTouch: false,
    watchSlidesProgress: true,
    speed: 14000,
    autoplay: { delay: 0, disableOnInteraction: false, pauseOnMouseEnter: false },
    freeMode: true,
    freeModeMomentum: false,
    breakpoints: {
      480: { spaceBetween: 16, speed: 13500 },
      768: { spaceBetween: 22, speed: 12800 }
    }
  };

  new Swiper('#msw-movies', common);
  new Swiper('#msw-series', common);
});
</script>

<style>
.poster-rail{ position:relative; padding:0 18px; }
.poster-swiper{ width:100%; overflow:hidden; }
.poster-swiper .swiper-wrapper{ transition-timing-function: linear !important; }
.poster-slide{ width:auto; display:grid; place-items:center; padding:4px; }
.poster-slide img{
  display:block;
  height: clamp(110px, 18vmin, 230px);
  width: auto;
  border-radius: .9rem;
  box-shadow: 0 10px 24px rgba(2,6,23,.45);
}
.sport-pill{
  display:inline-flex; align-items:center; gap:.5rem;
  padding:.5rem .75rem; font-size:.9rem;
  border-radius:9999px; background:rgba(255,255,255,.06);
  border:1px solid rgba(255,255,255,.12);
}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
@keyframes float-slow{0%,100%{transform:translateY(0)}50%{transform:translateY(-14px)}}
@keyframes float-slowest{0%,100%{transform:translateY(0)}50%{transform:translateY(-18px)}}
.animate-float{animation:float 6s ease-in-out infinite}
.animate-float-slow{animation:float-slow 7s ease-in-out infinite}
.animate-float-slowest{animation:float-slowest 9s ease-in-out infinite}
</style>
