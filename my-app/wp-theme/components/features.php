<?php
/**
 * FEATURES SECTION (below hero)
 * SEO-Optimized for USA market: RankMath-friendly headings & keyword usage.
 * - Single <h2> (main section title)
 * - All text fully translation-aware via $tx()
 * - NOTE: FAQ JSON-LD is emitted centrally in schema.php to avoid duplicates.
 */

$args = isset($args) && is_array($args) ? $args : [];

/* Translation helper ($tx) */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($k, $d = '') use ($t) { return esc_html($t[$k] ?? $d); };
  }
}

/* Locale for app/device logos */
if (!isset($channel_locale) || !is_string($channel_locale)) {
  $channel_locale = $args['channel_locale'] ?? 'us';
  if (!isset($args['channel_locale'])) {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (preg_match('~^/([a-z]{2})(?:/|$)~i', $uri, $m)) {
      $channel_locale = (strtolower($m[1]) === 'fr') ? 'fr' : 'us';
    }
  }
}

/* Load app/device logos */
if (!function_exists('webtv_load_app_logos')) {
  function webtv_load_app_logos($loc) {
    $out = [];
    $base_dir = trailingslashit(get_template_directory()) . "assets/apps/{$loc}";
    $base_uri = trailingslashit(get_template_directory_uri()) . "assets/apps/{$loc}";
    if (is_dir($base_dir)) {
      $patterns = [$base_dir.'/*.webp', $base_dir.'/*.svg', $base_dir.'/*.png'];
      $files = [];
      foreach ($patterns as $p) { $g = glob($p); if ($g) { foreach ($g as $f) $files[] = $f; } }
      if ($files) { natsort($files); foreach ($files as $f) $out[] = $base_uri . '/' . basename($f); }
    }
    return $out;
  }
}
$apps = webtv_load_app_logos($channel_locale);
if (empty($apps) && $channel_locale !== 'us') $apps = webtv_load_app_logos('us');
$apps = array_slice($apps, 0, 16);

$prices_slug_raw = $tx('prices_slug', 'pricing');
$prices_slug     = ltrim(trim($prices_slug_raw), '#');
$prices_slug     = strtolower(preg_replace('~[^a-z0-9\-]+~', '-', $prices_slug));
$pricing_url     = home_url('/') . '#' . $prices_slug;
?>

<section id="features" class="relative text-white isolate">
  <!-- Background -->
  <div class="absolute inset-0 -z-10">
    <div class="absolute inset-0 bg-gradient-to-br from-gray-900 via-indigo-900 to-gray-900 opacity-95"></div>
    <div class="absolute inset-0 bg-[radial-gradient(120%_75%_at_50%_40%,transparent_0%,rgba(0,0,0,.34)_70%,rgba(0,0,0,.6)_100%)]"></div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background:linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);">
    </div>
  </div>

  <div class="max-w-6xl mx-auto px-4 py-12 md:py-16">
    <!-- Main Section Title -->
    <div class="text-center mb-8 md:mb-12" data-aos="fade-up">
      <h2 class="text-2xl md:text-4xl font-extrabold tracking-tight">
        <?php echo $tx('benefits_title','Why Choose the Best IPTV Service in the USA'); ?>
      </h2>
      <p class="text-white/85 mt-3 max-w-2xl mx-auto">
        <?php echo $tx('benefits_sub','Stream live channels, sports, and movies in 4K with ultra-stable IPTV USA servers. Instant activation, full EPG & VOD, compatible with Smart TV, Firestick, Android, and iOS.'); ?>
      </p>
    </div>

    <!-- Feature cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6"
         data-aos="fade-up" data-aos-delay="60">
      <?php
      $usp = [
        ['fa'=>'fa-bolt','t1'=>'benefit_instant','d1'=>'benefit_instant_desc','aos'=>'zoom-in'],
        ['fa'=>'fa-server','t1'=>'benefit_stable','d1'=>'benefit_stable_desc','aos'=>'flip-up'],
        ['fa'=>'fa-tv','t1'=>'benefit_4k','d1'=>'benefit_4k_desc','aos'=>'fade-right'],
        ['fa'=>'fa-headset','t1'=>'benefit_support','d1'=>'benefit_support_desc','aos'=>'fade-left'],
      ];
      $fallback_titles = [
        'benefit_instant'=>'Instant activation',
        'benefit_stable'=>'Ultra-stable servers',
        'benefit_4k'=>'4K/UHD Sports & Movies',
        'benefit_support'=>'Fast human support',
      ];
      $fallback_desc = [
        'benefit_instant_desc'=>'Start watching seconds after payment.',
        'benefit_stable_desc'=>'99.9% uptime with smart load balancing.',
        'benefit_4k_desc'=>'EPG + VOD library included.',
        'benefit_support_desc'=>'We answer quickly on WhatsApp & email.',
      ];
      foreach ($usp as $i => $it): ?>
        <div class="group rounded-2xl bg-white/[0.04] p-6 text-center transition-all duration-300 border border-transparent hover:border-white/20 hover:bg-white/[0.06]"
             data-aos="<?php echo esc_attr($it['aos']); ?>" data-aos-delay="<?php echo 80 + ($i*60); ?>">
          <i class="fa-solid <?php echo esc_attr($it['fa']); ?> text-3xl md:text-4xl text-white/90 transition-transform duration-300 group-hover:-translate-y-1 group-hover:scale-110"></i>
          <p class="mt-3 font-semibold text-base md:text-lg">
            <?php echo $tx($it['t1'], $fallback_titles[$it['t1']] ?? 'Benefit'); ?>
          </p>
          <p class="mt-2 text-sm text-white/75">
            <?php echo $tx($it['d1'], $fallback_desc[$it['d1']] ?? 'Description'); ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- How it works -->
    <div class="mt-10 md:mt-14" data-aos="fade-up" data-aos-delay="180">
      <h3 class="text-xl md:text-2xl font-bold text-center"><?php echo $tx('how_title','How IPTV Works in the USA'); ?></h3>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mt-5">
        <?php
        $steps = [
          ['n'=>'1','t'=>'how_step1','d'=>'how_step1_desc','aos'=>'fade-up'],
          ['n'=>'2','t'=>'how_step2','d'=>'how_step2_desc','aos'=>'fade-up'],
          ['n'=>'3','t'=>'how_step3','d'=>'how_step3_desc','aos'=>'fade-up'],
        ];
        $fallbacks = [
          'how_step1'=>'Choose a plan',
          'how_step1_desc'=>'Pick monthly or yearly — 1 to 4 connections.',
          'how_step2'=>'Activate instantly',
          'how_step2_desc'=>'Receive IPTV login details immediately after payment.',
          'how_step3'=>'Watch on any device',
          'how_step3_desc'=>'Works on Firestick, Smart TV, Android, iOS, or PC.',
        ];
        foreach ($steps as $i => $s): ?>
          <div class="rounded-2xl bg-white/[0.04] p-6 transition-all duration-300 border border-transparent hover:border-white/20 hover:bg-white/[0.06]"
               data-aos="<?php echo esc_attr($s['aos']); ?>" data-aos-delay="<?php echo 220 + ($i*80); ?>">
            <div class="w-10 h-10 rounded-full bg-indigo-500/25 text-indigo-100 grid place-items-center font-bold mx-auto">
              <?php echo esc_html($s['n']); ?>
            </div>
            <h4 class="mt-3 text-center font-semibold">
              <?php echo $tx($s['t'], $fallbacks[$s['t']]); ?>
            </h4>
            <p class="mt-2 text-sm text-white/75 text-center">
              <?php echo $tx($s['d'], $fallbacks[$s['d']]); ?>
            </p>
          </div>
        <?php endforeach; ?>
      </div>

      <p class="mt-4 md:mt-5 text-center text-white/85" data-aos="fade-up" data-aos-delay="260">
        <?php echo $tx('steps_paragraph','Start your IPTV subscription in the USA today — instant activation, works on any device.'); ?>
      </p>
    </div>

    <!-- Apps / devices logos -->
    <?php if (!empty($apps)): ?>
    <div class="mt-10 md:mt-14" data-aos="zoom-in" data-aos-delay="300">
      <h3 class="text-xl md:text-2xl font-bold text-center">
        <?php echo $tx('apps_title','Works with these IPTV apps & devices'); ?>
      </h3>
      <p class="text-center text-white/70 text-sm mt-1">
        <?php echo $tx('apps_note','Compatible with Firestick, Smart TV, Android, iOS, and MAG boxes. Logos shown are for reference only.'); ?>
      </p>
      <div class="mt-5 grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-4 md:gap-6 items-center">
        <?php foreach ($apps as $i => $logo): ?>
          <div class="bg-white/[0.04] rounded-xl p-3 md:p-4 grid place-items-center transition-all duration-300 hover:bg-white/[0.06] border border-transparent hover:border-white/20"
               data-aos="flip-up" data-aos-delay="<?php echo 320 + ($i%6)*40; ?>">
            <img src="<?php echo esc_url($logo); ?>" alt="IPTV app compatible in USA (<?php echo basename($logo, '.webp'); ?>)" loading="lazy" decoding="async" class="max-h-10 md:max-h-12 w-auto opacity-90">
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- CTA -->
    <div class="mt-10 md:mt-14 text-center" data-aos="fade-up" data-aos-delay="340">
      <a href="<?php echo esc_url($pricing_url); ?>" class="btn-cta glass-features inline-flex items-center justify-center gap-2 rounded-xl px-7 py-3.5 text-[16px] md:text-[17px] font-semibold text-white">
        <span class="btn-content"><?php echo $tx('features_cta','Get Your IPTV Subscription'); ?></span>
        <i class="fa-solid fa-cart-shopping text-[14px] opacity-90 btn-content"></i>
      </a>
    </div>

    <!-- FAQ -->
    <div id="faq" class="mt-10 md:mt-14" data-aos="fade-up" data-aos-delay="380">
      <h3 class="text-xl md:text-2xl font-bold text-center"><?php echo $tx('faq_title','Frequently Asked Questions about IPTV USA'); ?></h3>
      <div class="mt-5 space-y-3" id="features-accordion">
        <?php
        $faqs = [
          ['q'=>'faq_q1','a'=>'faq_a1'],
          ['q'=>'faq_q2','a'=>'faq_a2'],
          ['q'=>'faq_q3','a'=>'faq_a3'],
          ['q'=>'faq_q4','a'=>'faq_a4'],
        ];
        foreach ($faqs as $idx => $f):
          $qid = 'faq-item-'.($idx+1);
        ?>
          <div class="faq-item rounded-2xl bg-white/[0.04] border border-white/10 transition-all duration-300 overflow-hidden">
            <button type="button"
                    class="faq-btn w-full flex items-center justify-between text-left px-5 py-4 transition-colors rounded-2xl hover:bg-white/[0.06]"
                    aria-expanded="false" aria-controls="<?php echo esc_attr($qid); ?>">
              <span class="font-semibold pr-4" role="heading" aria-level="4">
                <?php echo $tx($f['q']); ?>
              </span>
              <i class="fa-solid fa-plus text-white/70 transition-transform duration-300"></i>
            </button>
            <div id="<?php echo esc_attr($qid); ?>" class="accordion-panel h-0 overflow-hidden">
              <div class="px-5 pb-4 pt-3 text-sm text-white/75">
                <?php echo $tx($f['a']); ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const root = document.getElementById('features');
  if (!root) return;
  const items = root.querySelectorAll('#features-accordion .faq-item');
  items.forEach(item => {
    const btn = item.querySelector('.faq-btn');
    const panel = item.querySelector('.accordion-panel');
    const icon = btn.querySelector('i');
    if (panel) panel.style.height = '0px';
    btn.addEventListener('click', () => {
      const expanded = btn.getAttribute('aria-expanded') === 'true';
      items.forEach(other => {
        if (other === item) return;
        const ob = other.querySelector('.faq-btn');
        const op = other.querySelector('.accordion-panel');
        const oi = ob.querySelector('i');
        ob.setAttribute('aria-expanded','false');
        other.classList.remove('open');
        if (op) op.style.height = '0px';
        if (oi) oi.classList.remove('rotate-45');
      });
      btn.setAttribute('aria-expanded', String(!expanded));
      if (!expanded) {
        panel.style.height = panel.scrollHeight + 'px';
        item.classList.add('open');
        icon.classList.add('rotate-45');
      } else {
        panel.style.height = '0px';
        item.classList.remove('open');
        icon.classList.remove('rotate-45');
      }
    });
  });
});
</script>

<style>
/* Accordion transitions & states */
#features .accordion-panel { transition: height .28s ease; }
#features .faq-item { border-radius: 1rem; overflow: hidden; }
#features .faq-item.open { border-width: 2px; border-color: rgba(255,255,255,0.28); }
#features .rotate-45 { transform: rotate(45deg); }

/* When open: question button only has TOP rounding; panel gets bottom rounding */
#features .faq-btn.btn-top-only {
  border-top-left-radius: 1rem !important;
  border-top-right-radius: 1rem !important;
  border-bottom-left-radius: 0 !important;
  border-bottom-right-radius: 0 !important;
}
#features .faq-item.open .accordion-panel {
  border-top: 1px solid rgba(255,255,255,0.08);
  border-bottom-left-radius: 1rem;
  border-bottom-right-radius: 1rem;
}

/* ===================== CTA: GLASS EFFECT ===================== */
#features a.btn-cta.glass-features {
  position: relative;
  z-index: 0;
  background: linear-gradient(90deg,#6366f1,#7c3aed);
  border-radius: 0.75rem;
  border: none;
  box-shadow: 0 10px 28px rgba(23,23,23,0.35), inset 0 1px 0 rgba(255,255,255,0.12);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  overflow: hidden;
  animation: none !important;
  filter: none !important;
}
#features a.btn-cta.glass-features .btn-content { position: relative; z-index: 1; }
#features a.btn-cta.glass-features::before {
  content: "";
  position: absolute; inset: -1px;
  z-index: 0;
  background: linear-gradient(180deg, rgba(255,255,255,0.12), rgba(255,255,255,0.04));
  pointer-events: none;
}
#features a.btn-cta.glass-features::after {
  content: "";
  position: absolute; inset: -1px;
  z-index: 0;
  background: linear-gradient(120deg, rgba(255,255,255,.20), rgba(255,255,255,0) 42%);
  transform: translateX(-120%) skewX(-15deg);
  transition: transform .6s ease;
  pointer-events: none;
}
#features a.btn-cta.glass-features:hover::after {
  transform: translateX(120%) skewX(-15deg);
}
#features a.btn-cta.glass-features:hover {
  box-shadow: 0 12px 30px rgba(23,23,23,0.40), inset 0 1px 0 rgba(255,255,255,0.16);
  transform: translateY(-1px);
}
</style>
