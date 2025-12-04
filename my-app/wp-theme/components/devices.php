<?php
/**
 * DEVICE COMPATIBILITY (4th section)
 * - Clean premium BG (dark gradient + soft blurred aurora orbs + top glow divider)
 * - 4 fancy "capsule" cards
 * - Font Awesome icons (Android & iOS -> phone icon)
 * - AOS animations
 * - Reuses Pricing CTA style: .btn-cta + .bolt-anim
 * - Adds JSON-LD ItemList of SoftwareApplication (no new translation keys)
 *
 * Usage:
 * get_template_part('components/devices', null, ['tx'=>$tx]);
 */

$args = isset($args) && is_array($args) ? $args : [];

/* ---- Translation helper ---- */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
  }
}

/** 4 curated capsules (all translation keys already exist in your JSON) */
$cards = [
  [
    'icon' => 'fa-tv',
    'title'=> $tx('devcaps_living','Smart TV & Living-Room'),
    'line' => $tx('devcaps_living_line','Samsung, LG, Sony, Android TV, MAG & STB'),
    'desc' => $tx('devcaps_living_desc','Best IPTV for Smart TV and MAG: open your app, add the playlist or portal, and watch instantly.'),
    'tag'  => $tx('devcaps_tag_easy','1-minute setup'),
    'os'   => 'Smart TV / Set-Top Box'
  ],
  [
    'icon' => 'fa-fire',
    'title'=> $tx('devcaps_sticks','Streaming Sticks'),
    'line' => $tx('devcaps_sticks_line','Amazon Fire TV / Firestick'),
    'desc' => $tx('devcaps_sticks_desc','IPTV for Firestick with smooth zapping, full EPG, and VOD — optimized for living-room viewing.'),
    'tag'  => $tx('devcaps_tag_popular','Most popular'),
    'os'   => 'Fire OS'
  ],
  [
    'icon' => 'fa-mobile-screen-button', // phone icon for Android & iOS
    'title'=> $tx('devcaps_mobile','Android & iOS'),
    'line' => $tx('devcaps_mobile_line','Phones & Tablets'),
    'desc' => $tx('devcaps_mobile_desc','Use IPTV Smarters, TiviMate, or IBO Player on Android/iPhone for stable, buffer-free streaming anywhere.'),
    'tag'  => $tx('devcaps_tag_on_the_go','On-the-go'),
    'os'   => 'Android / iOS'
  ],
  [
    'icon' => 'fa-laptop',
    'title'=> $tx('devcaps_desktop','Windows & Mac'),
    'line' => $tx('devcaps_desktop_line','PC & MacBook'),
    'desc' => $tx('devcaps_desktop_desc','Watch in your browser or preferred IPTV player — perfect for workstations and laptops.'),
    'tag'  => $tx('devcaps_tag_hd4k','HD/4K ready'),
    'os'   => 'Windows / macOS'
  ],
];
foreach ($cards as &$c) { if (empty($c['icon'])) $c['icon'] = 'fa-plug'; }
unset($c);

/* ---- Pricing anchor link (translated) ---- */
// $tx is your translation helper: $tx('key','default')
$prices_slug_raw = $tx('prices_slug', 'pricing');   // e.g. "offres", "preise", "pricing"
$prices_slug     = ltrim(trim($prices_slug_raw), '#'); // strip accidental "#" or spaces
$prices_slug     = strtolower(preg_replace('~[^a-z0-9\-]+~', '-', $prices_slug));
$pricing_url     = home_url('/') . '#' . $prices_slug;

/* ---- Build JSON-LD ItemList of SoftwareApplication from the same cards ---- */
$device_items = [];
foreach ($cards as $idx => $d) {
  $device_items[] = [
    '@type'               => 'SoftwareApplication',
    'name'                => wp_strip_all_tags($d['title']),
    'applicationCategory' => 'VideoStreamingApp',
    'operatingSystem'     => $d['os'],
    'description'         => wp_strip_all_tags($d['desc']),
  ];
}
$devices_schema = [
  '@context'   => 'https://schema.org',
  '@type'      => 'ItemList',
  'name'       => wp_strip_all_tags($tx('devices_title','Works on Every Device')),
  'itemListElement' => array_map(function($item, $i){
    return [
      '@type'    => 'ListItem',
      'position' => $i + 1,
      'item'     => $item
    ];
  }, $device_items, array_keys($device_items))
];
?>
<section id="devices" class="relative text-white isolate" aria-label="<?php echo esc_attr($tx('devices_title','Works on Every Device')); ?>">
  <!-- Clean BG: dark gradient + aurora blobs + top glow divider -->
  <div class="absolute inset-0 -z-10" aria-hidden="true">
    <!-- base dark gradient -->
    <div class="absolute inset-0 bg-gradient-to-b from-[#0c0e15] via-[#0e111a] to-[#0b0d14]"></div>
    <!-- top glow divider -->
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background: linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);"></div>
    <!-- aurora orb left -->
    <div class="absolute -top-16 -left-10 w-[520px] h-[520px] rounded-full blur-3xl opacity-25 pointer-events-none"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.55), rgba(124,58,237,0));"></div>
    <!-- aurora orb right -->
    <div class="absolute bottom-0 -right-10 w-[560px] h-[560px] rounded-full blur-3xl opacity-25 pointer-events-none"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
  </div>

  <div class="max-w-6xl mx-auto px-4 py-12 md:py-16">
    <!-- Heading -->
    <header class="text-center mb-8 md:mb-12" data-aos="fade-up">
      <h2 class="text-xl md:text-2xl font-bold"><?php echo $tx('devices_title','Works on Every Device'); ?></h2>
      <p class="text-white/80 mt-2 max-w-2xl mx-auto">
        <?php echo $tx('devices_sub','IPTV for Firestick, Smart TV, Android, iOS, Windows, Mac & MAG — install in minutes and start watching.'); ?>
      </p>
    </header>

    <!-- Capsules -->
    <ul class="grid grid-cols-1 md:grid-cols-2 gap-5 md:gap-6" data-aos="fade-up" data-aos-delay="60" role="list">
      <?php $delay = 90; foreach ($cards as $i => $d): ?>
        <li class="group relative rounded-2xl border border-white/10 bg-white/[0.035] p-5 md:p-6 overflow-hidden
                   transition-all duration-300 hover:bg-white/[0.06] hover:border-white/20"
            data-aos="zoom-in" data-aos-delay="<?php echo (int)($delay + $i*60); ?>">
          <!-- subtle hover ring -->
          <span class="pointer-events-none absolute -inset-px rounded-2xl opacity-0 group-hover:opacity-100 transition ring-1 ring-violet-400/30" aria-hidden="true"></span>

          <div class="flex items-start gap-4">
            <div class="shrink-0 w-[52px] h-[52px] rounded-2xl grid place-items-center
                        bg-gradient-to-br from-violet-500/20 to-indigo-500/10
                        shadow-[inset_0_1px_0_rgba(255,255,255,.18)]"
                 aria-hidden="true">
              <i class="fa-solid <?php echo esc_attr($d['icon']); ?> text-[20px] text-violet-300"></i>
            </div>

            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-[16px] font-semibold"><?php echo esc_html($d['title']); ?></h3>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-400/15 text-emerald-300 font-semibold tracking-wide">
                  <?php echo esc_html($d['tag']); ?>
                </span>
              </div>
              <p class="text-white/70 text-[13px] leading-relaxed mt-1"><?php echo esc_html($d['line']); ?></p>
              <p class="text-white/80 text-[13px] mt-2"><?php echo esc_html($d['desc']); ?></p>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <!-- CTA (identical to Pricing) -->
    <div class="mt-8 text-center" data-aos="fade-up" data-aos-delay="180">
      <a href="<?php echo esc_url($pricing_url); ?>"
         class="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white btn-cta">
        <i class="fa-solid fa-bolt bolt-anim text-[15px]" aria-hidden="true"></i>
        <span><?php echo $tx('devices_cta','Choose your plan'); ?></span>
      </a>
      <p class="text-sm text-white/70 mt-3">
        <?php echo $tx('devices_note','Compatible with IPTV Smarters, TiviMate, IBO Player, Smart IPTV, and more.'); ?>
      </p>
    </div>
  </div>

  <!-- JSON-LD (ItemList of SoftwareApplication) -->
  <script type="application/ld+json">
    <?php echo wp_json_encode($devices_schema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>
  </script>
</section>

<style>
/* Light theme support (optional) */
:root[data-theme="light"] #devices .border { border-color: rgba(0,0,0,.08); }
:root[data-theme="light"] #devices .bg-white\/\[0\.035\] { background: rgba(0,0,0,.03); }
:root[data-theme="light"] #devices .group:hover .bg-white\/\[0\.06\] { background: rgba(0,0,0,.05); }
</style>
