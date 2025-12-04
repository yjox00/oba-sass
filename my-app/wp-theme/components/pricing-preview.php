<?php
/**
 * PRICING PREVIEW (3rd section)
 * - Four plans: 3m / 6m / 12m (1 device), and 12m (X2 devices)
 * - Currency-aware + conversion per locale (USD base -> local symbol + FX)
 * - X2 plan uses centered ribbon pill above the card
 * - Save% glow (or red when 0%) — shown UNDER the title (vertical stack)
 * - Buttons: bolt wiggle on hover; guarantee centered below
 * - Free apps notice above the grid
 * - SEO slugs per language; links are root-relative via home_url() (no /us/ prefix)
 * - UPDATED BG: distinct from Devices (diagonal gradient + faint stripes + masked grid) + top glow divider
 * - NO JSON-LD here (centralized in schema.php)
 *
 * Usage:
 * get_template_part('components/pricing-preview', null, ['tx'=>$tx]);
 */

$args = isset($args) && is_array($args) ? $args : [];

/* ---- Translations helper ---- */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
  }
}

/* ---- Locale & currency ---- */

/** Robust locale detection: first known 2-letter segment anywhere in the path */
$detect_locale = function() {
  $uri  = $_SERVER['REQUEST_URI'] ?? '/';
  $path = parse_url($uri, PHP_URL_PATH) ?: '/';
  $segments = array_values(array_filter(explode('/', strtolower($path))));
  $known = ['us','uk','ca','fr','de','es','it','nl','se','no'];
  foreach ($segments as $seg) {
    if (strlen($seg) === 2 && in_array($seg, $known, true)) return $seg;
  }
  return 'us';
};
$path_locale = $detect_locale();

$locale_to_currency = [
  'us'=>'USD','uk'=>'GBP','ca'=>'CAD','fr'=>'EUR','de'=>'EUR','es'=>'EUR',
  'it'=>'EUR','nl'=>'EUR','se'=>'SEK','no'=>'NOK'
];

$currency_symbols = [
  'USD'=>'$','EUR'=>'€','GBP'=>'£','CAD'=>'$','SEK'=>'kr','NOK'=>'kr','JPY'=>'¥','CHF'=>'CHF'
];

/* Always convert for all countries (dynamic conversion) */
$fx = [
  'USD'=>1.00, 'EUR'=>0.92, 'GBP'=>0.78, 'CAD'=>1.36, 'SEK'=>10.50, 'NOK'=>10.80
];
if ($json = get_theme_mod('pricing_fx_rates_json', '')) {
  $maybe = json_decode($json, true);
  if (is_array($maybe)) $fx = array_merge($fx, $maybe);
}
if (function_exists('apply_filters')) $fx = apply_filters('webtv_pricing_fx_rates', $fx);

$forced_code   = get_theme_mod('pricing_currency_code', '');
$currency_code = $forced_code ?: ($locale_to_currency[$path_locale] ?? 'USD');
if (!isset($fx[$currency_code])) $currency_code = 'USD';

$symbol   = $currency_symbols[$currency_code] ?? '$';
$decimals = ($currency_code === 'JPY') ? 0 : 2;

$convert = function(float $usd) use ($fx, $currency_code){
  $rate = $fx[$currency_code] ?? 1.0;
  return $usd * $rate;
};
$money = function(float $amt, string $symbol, int $decimals){
  return $symbol . number_format($amt, $decimals);
};

/* ---- MSRP & totals (stored in USD) ---- */
$msrp_usd = (float) get_theme_mod('msrp_monthly', 9.99);

$defaults_total_usd = [
  '3m_1'  => 29.97,
  '6m_1'  => 49.99,
  '12m_1' => 79.99,
  '12m_2' => 129.99,
];

$totals_usd = [
  '3m_1'  => (float) (get_theme_mod('price_3m_1',  null) ?: $defaults_total_usd['3m_1']),
  '6m_1'  => (float) (get_theme_mod('price_6m_1',  null) ?: $defaults_total_usd['6m_1']),
  '12m_1' => (float) (get_theme_mod('price_12m_1', null) ?: $defaults_total_usd['12m_1']),
  '12m_2' => (float) (get_theme_mod('price_12m_2', null) ?: $defaults_total_usd['12m_2']),
];

/* ---- Cards ---- */
$cards = [
  ['key'=>'3m_1','months'=>3,'devices'=>1,'label'=>$tx('plan_3m','Access for 3 months'),'badge'=>'','highlight'=>false],
  ['key'=>'6m_1','months'=>6,'devices'=>1,'label'=>$tx('plan_6m','Access for 6 months'),'badge'=>'','highlight'=>false],
  ['key'=>'12m_1','months'=>12,'devices'=>1,'label'=>$tx('plan_12m','Access for 12 months'),'badge'=>'','highlight'=>false],
  ['key'=>'12m_2','months'=>12,'devices'=>2,'label'=>$tx('plan_12m','Access for 12 months'),'badge'=>$tx('plan_x2_badge','X2 DEVICES'),'highlight'=>true],
];

/* Compute display pricing & savings */
foreach ($cards as &$c) {
  $msrp_total_usd        = $msrp_usd * $c['months'] * $c['devices'];
  $your_total_usd        = $totals_usd[$c['key']] ?? 0;
  $c['total_disp']       = $convert($your_total_usd);
  $c['per_m_disp']       = max(0.01, $c['total_disp'] / $c['months']);
  $c['msrp_total_disp']  = $convert($msrp_total_usd);
  $c['save_pct']         = ($msrp_total_usd > 0) ? max(0, round(100 * (1 - ($your_total_usd / $msrp_total_usd)))) : 0;
}
unset($c);

/* ---- SEO slugs per language (no locale prefix in URL path) ---- */
$slug_map = [
  'us' => [
    '3m_1'  => '3-months-iptv-subscription',
    '6m_1'  => '6-months-iptv-subscription',
    '12m_1' => '12-months-iptv-subscription',
    '12m_2' => '12-months-x2-devices-iptv-subscription',
  ],
  'uk' => [
    '3m_1'  => '3-months-iptv-subscription',
    '6m_1'  => '6-months-iptv-subscription',
    '12m_1' => '12-months-iptv-subscription',
    '12m_2' => '12-months-x2-devices-iptv-subscription',
  ],
  'ca' => [
    '3m_1'  => '3-months-iptv-subscription',
    '6m_1'  => '6-months-iptv-subscription',
    '12m_1' => '12-months-iptv-subscription',
    '12m_2' => '12-months-x2-devices-iptv-subscription',
  ],
  'fr' => [
    '3m_1'  => 'abonnement-iptv-3-mois',
    '6m_1'  => 'abonnement-iptv-6-mois',
    '12m_1' => 'abonnement-iptv-12-mois',
    '12m_2' => 'abonnement-iptv-12-mois-x2-appareils',
  ],
  'de' => [
    '3m_1'  => 'iptv-abonnement-3-monate',
    '6m_1'  => 'iptv-abonnement-6-monate',
    '12m_1' => 'iptv-abonnement-12-monate',
    '12m_2' => 'iptv-abonnement-12-monate-x2-geraete',
  ],
  'es' => [
    '3m_1'  => 'suscripcion-iptv-3-meses',
    '6m_1'  => 'suscripcion-iptv-6-meses',
    '12m_1' => 'suscripcion-iptv-12-meses',
    '12m_2' => 'suscripcion-iptv-12-meses-x2-dispositivos',
  ],
  'it' => [
    '3m_1'  => 'abbonamento-iptv-3-mesi',
    '6m_1'  => 'abbonamento-iptv-6-mesi',
    '12m_1' => 'abbonamento-iptv-12-mesi',
    '12m_2' => 'abbonamento-iptv-12-mesi-x2-dispositivi',
  ],
  'nl' => [
    '3m_1'  => 'iptv-abonnement-3-maanden',
    '6m_1'  => 'iptv-abonnement-6-maanden',
    '12m_1' => 'iptv-abonnement-12-maanden',
    '12m_2' => 'iptv-abonnement-12-maanden-x2-apparaten',
  ],
  'se' => [
    '3m_1'  => 'iptv-abonnemang-3-manader',
    '6m_1'  => 'iptv-abonnemang-6-manader',
    '12m_1' => 'iptv-abonnemang-12-manader',
    '12m_2' => 'iptv-abonnemang-12-manader-x2-enheter',
  ],
  'no' => [
    '3m_1'  => 'iptv-abonnement-3-maneder',
    '6m_1'  => 'iptv-abonnement-6-maneder',
    '12m_1' => 'iptv-abonnement-12-maneder',
    '12m_2' => 'iptv-abonnement-12-maneder-x2-enheter',
  ],
];

$slugs_for_locale = $slug_map[$path_locale] ?? $slug_map['us'];

/** Build absolute site-relative URL using home_url so it works under /Streaming Top/ too */
$checkout_url = function(array $c) use ($slugs_for_locale) {
  $slug = $slugs_for_locale[$c['key']] ?? 'iptv-subscription';
  if (function_exists('home_url')) {
    return esc_url( trailingslashit( home_url( '/' . ltrim($slug,'/') ) ) );
  }
  return esc_url( '/' . trim($slug,'/') . '/' );
};

/* Anchor id from translations (strip any leading “#” just in case) */
$pricing_id = ltrim($tx('pricing_anchor', '#pricing'), '#');
if ($pricing_id === '') { $pricing_id = 'pricing'; }
?>

<section id="<?php echo esc_attr($pricing_id); ?>" class="o1-pricing relative text-white isolate">
  <!-- Background (distinct from Devices) -->
  <div class="absolute inset-0 -z-10">
    <!-- Deep diagonal gradient -->
    <div class="absolute inset-0"
         style="background:
           linear-gradient(135deg, #0b0d14 0%, #0e1323 40%, #0b0d14 100%);">
    </div>
    <!-- Subtle diagonal stripes (very low contrast) -->
    <div class="absolute inset-0 opacity-[0.10]"
         style="background:
           repeating-linear-gradient(-28deg, rgba(255,255,255,.06) 0 14px, rgba(255,255,255,0) 14px 42px);">
    </div>
    <!-- Soft masked grid (fades toward edges) -->
    <div class="absolute inset-0 opacity-[0.18]"
         style="
           background-image:
             linear-gradient(rgba(255,255,255,0.07) 1px, transparent 1px),
             linear-gradient(90deg, rgba(255,255,255,0.07) 1px, transparent 1px);
           background-size: 28px 28px, 28px 28px;
           -webkit-mask-image: radial-gradient(85% 70% at 50% 45%, #000 55%, transparent 100%);
           mask-image: radial-gradient(85% 70% at 50% 45%, #000 55%, transparent 100%);
         ">
    </div>
    <!-- Top glow divider -->
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background:linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);">
    </div>
  </div>

  <div class="max-w-6xl mx-auto px-4 py-12 md:py-16">
    <!-- Title -->
    <div class="text-center mb-6 md:mb-8" data-aos="fade-up">
      <h3 class="text-xl md:text-2xl font-bold">
        <?php echo $tx('pricing_preview_title','Affordable IPTV Without Compromising Quality'); ?>
      </h3>
      <p class="text-white/80 mt-2 max-w-2xl mx-auto">
        <?php echo $tx('pricing_preview_sub','Choose 3, 6 or 12 months. Also available: 12 months with X2 Devices.'); ?>
      </p>
    </div>

    <!-- Notice -->
    <div class="notice-wrap mb-8 md:mb-10" data-aos="zoom-in" data-aos-delay="60">
      <div class="notice flex items-center gap-3 rounded-xl px-4 py-3 ring-1 ring-violet-400/20 bg-violet-500/10">
        <div class="icon-burst"><i class="fa-solid fa-gift"></i></div>
        <p class="text-sm md:text-base text-white/90">
          <?php echo $tx('pricing_note_apps','Free subscription to IPTV apps (IBO Player, IBO Player Pro, Hot Player...)'); ?>
        </p>
      </div>
    </div>

    <!-- Cards (mobile gap slightly increased) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 md:gap-6" data-aos="fade-up" data-aos-delay="100">
      <?php foreach ($cards as $c): ?>
        <div class="relative rounded-2xl bg-white/[0.04] border border-white/10 p-5 md:p-6 transition-all duration-300 hover:bg-white/[0.06] hover:border-white/20 overflow-visible">
          <?php if ($c['highlight'] && $c['badge']): ?>
            <!-- Ribbon pill floating above -->
            <div class="ribbon-center" aria-hidden="true">
              <span class="pill"><i class="fa-solid fa-layer-group mr-2"></i><?php echo esc_html($c['badge']); ?></span>
            </div>
          <?php endif; ?>

          <!-- Header: stacked vertically -->
          <div class="text-center">
            <p class="font-semibold text-white/95">
              <?php echo esc_html($c['label']); ?>
            </p>
            <?php $save = (int)$c['save_pct']; ?>
            <span class="<?php echo $save===0 ? 'save-chip zero' : 'save-chip glow'; ?> block mt-1">
              <?php echo $tx('save_label','Save').' '.$save.'%'; ?>
            </span>
          </div>

          <!-- Price -->
          <div class="mt-3 text-center">
            <div class="flex items-baseline gap-2 justify-center">
              <span class="text-2xl md:text-3xl font-extrabold"><?php echo $money($c['per_m_disp'], $symbol, $decimals); ?></span>
              <span class="text-white/70 text-sm"><?php echo $tx('plan_per_month','/month'); ?></span>
            </div>
            <div class="text-white/50 text-xs mt-1 line-through">
              <?php echo $money($c['msrp_total_disp'] / $c['months'], $symbol, $decimals); ?>/<?php echo $tx('plan_per_month_word','month'); ?>
            </div>
          </div>

          <!-- Features -->
          <ul class="mt-4 space-y-2 text-sm text-white/80">
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i><?php echo $tx('plan_feat_channels','Access 100,000+ live TV channels'); ?></li>
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i><?php echo $tx('plan_feat_vod_large','100,000+ movies & series on VOD'); ?></li>
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i><?php echo $tx('plan_feat_bufferfree','Stable, buffer-free streaming'); ?></li>
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i><?php echo $tx('plan_feat_setup','Instant activation. Full privacy.'); ?></li>
          </ul>

          <!-- CTA -->
          <div class="mt-5">
            <a href="<?php echo $checkout_url($c); ?>"
               class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white btn-cta">
              <i class="fa-solid fa-bolt bolt-anim text-[15px]"></i>
              <span><?php echo $tx('plan_cta_start','Start now'); ?></span>
            </a>
          </div>

          <!-- Guarantee -->
          <p class="text-sm text-white/70 mt-3 text-center">
            <?php echo $tx('pricing_guarantee_short','7-day money-back guarantee'); ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<style>
/* Notice */
.o1-pricing .notice{position:relative;}
.o1-pricing .notice::before{
  content:"";position:absolute;left:0;top:0;bottom:0;width:6px;border-radius:12px 0 0 12px;
  background:linear-gradient(#8b5cf6,#22d3ee);
}
.o1-pricing .icon-burst{
  width:34px;height:34px;border-radius:9999px;display:grid;place-items:center;
  background:radial-gradient(ellipse at 30% 30%,rgba(168,85,247,.35),rgba(168,85,247,.10) 60%,transparent 70%);
  color:#c4b5fd;
}

/* Save% text */
.o1-pricing .save-chip{font-size:.9rem;font-weight:900;white-space:nowrap;}
@media (min-width:768px){.o1-pricing .save-chip{font-size:1rem;}}
.o1-pricing .save-chip.glow{
  background:linear-gradient(90deg,#10b981,#34d399);
  -webkit-background-clip:text;background-clip:text;color:transparent;
  animation:saveTextGlow 2.8s ease-in-out infinite;
}
.o1-pricing .save-chip.zero{color:#f87171;}
@keyframes saveTextGlow{0%,100%{text-shadow:0 0 0 rgba(16,185,129,0);}50%{text-shadow:0 0 10px rgba(16,185,129,.55);}}

/* CTA */
.o1-pricing .btn-cta{
  background:linear-gradient(90deg,#6366f1,#7c3aed);
  box-shadow:0 10px 28px rgba(23,23,23,.35), inset 0 1px 0 rgba(255,255,255,.12);
  transition:transform .15s ease, box-shadow .2s ease; position:relative; overflow:hidden;
}
.o1-pricing .btn-cta:hover{
  transform:translateY(-1px);
  box-shadow:0 12px 30px rgba(23,23,23,.40), inset 0 1px 0 rgba(255,255,255,.16);
}
.o1-pricing .btn-cta .bolt-anim{transition:transform .2s ease;}
.o1-pricing .btn-cta:hover .bolt-anim{
  transform:translateY(-4px);
  animation:boltWiggle 1s ease-in-out infinite alternate;
}
@keyframes boltWiggle{
  0%{transform:translateY(-4px)}
  50%{transform:translateY(-6px) rotate(-6deg)}
  100%{transform:translateY(-4px) rotate(6deg)}
}

/* X2 ribbon pill — floats above card */
.o1-pricing .ribbon-center{
  position:absolute; top:-12px; left:50%; transform:translateX(-50%);
  z-index:10; pointer-events:none; white-space:nowrap;
}
.o1-pricing .ribbon-center .pill{
  display:inline-flex; align-items:center; gap:.35rem; padding:.35rem .75rem;
  border-radius:9999px; font-weight:900; letter-spacing:.06em; text-transform:uppercase; font-size:12px;
  background:linear-gradient(90deg,rgba(124,58,237,.95),rgba(168,85,247,.95)); color:#fff;
  box-shadow:0 6px 18px rgba(139,92,246,.35);
}
</style>
