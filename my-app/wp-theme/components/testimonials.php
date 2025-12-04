<?php
/**
 * TESTIMONIALS / REVIEWS SECTION (after devices)
 * Visual-only (schema is handled centrally in schema.php)
 *
 * Usage:
 * get_template_part('components/testimonials', null, ['tx'=>$tx]);
 */

$args = isset($args) && is_array($args) ? $args : [];

/* Translations helper ($tx) */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($k, $d = '') use ($t) { return esc_html($t[$k] ?? $d); };
  }
}

/* --- Reviews data (can be localized via translation keys) --- */
$reviews = [
  [
    'name'    => $tx('tp_review1_name','Michael R.'),
    'country' => $tx('tp_review1_country','United Kingdom'),
    'title'   => $tx('tp_review1_title','So stable for football weekends'),
    'text'    => $tx('tp_review1_text','Tried many IPTV providers—this one finally streams 4K sports without buffering. Setup took 2 minutes.'),
    'rating'  => 5,
  ],
  [
    'name'    => $tx('tp_review2_name','Clara S.'),
    'country' => $tx('tp_review2_country','France'),
    'title'   => $tx('tp_review2_title','Great movies & series library'),
    'text'    => $tx('tp_review2_text','Huge VOD and the EPG is accurate. Support answered my question in under 5 minutes.'),
    'rating'  => 5,
  ],
  [
    'name'    => $tx('tp_review3_name','Jonas P.'),
    'country' => $tx('tp_review3_country','Germany'),
    'title'   => $tx('tp_review3_title','Works on all my devices'),
    'text'    => $tx('tp_review3_text','Watching on LG TV, iPhone and laptop. Simple portal login, no hassles.'),
    'rating'  => 5,
  ],
  [
    'name'    => $tx('tp_review4_name','Paula G.'),
    'country' => $tx('tp_review4_country','Spain'),
    'title'   => $tx('tp_review4_title','Worth the yearly plan'),
    'text'    => $tx('tp_review4_text','The 12-month plan is a bargain. Never had downtime during big matches.'),
    'rating'  => 4,
  ],
  [
    'name'    => $tx('tp_review5_name','Luca D.'),
    'country' => $tx('tp_review5_country','Italy'),
    'title'   => $tx('tp_review5_title','Smooth zapping & clean EPG'),
    'text'    => $tx('tp_review5_text','Channel changes are instant and the EPG makes browsing easy.'),
    'rating'  => 5,
  ],
  [
    'name'    => $tx('tp_review6_name','Sofia N.'),
    'country' => $tx('tp_review6_country','Sweden'),
    'title'   => $tx('tp_review6_title','Exactly what I needed'),
    'text'    => $tx('tp_review6_text','Quick activation, friendly support, and great streaming quality.'),
    'rating'  => 5,
  ],
];

/* Compute an aggregate rating (display only) */
$total_reviews = count($reviews);
$sum_ratings   = 0;
foreach ($reviews as $r) { $sum_ratings += max(1, min(5, (int)$r['rating'])); }
$avg_rating = $total_reviews ? round($sum_ratings / $total_reviews, 1) : 4.8;

/* Labels */
$rating_label = $tx('tp_rating_label','Excellent');
$trust_line   = $tx('tp_trustline','Rated {rating} out of 5 based on real customer feedback.');
$trust_line   = str_replace('{rating}', number_format(4.5, 1), $trust_line); // visible 4.5 on mobile
$header_aria  = '4.5 / 5';

/* ---------- Build CTA URL from translated trial_slug (page URL) ---------- */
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
$trial_slug = webtv__sanitize_slug($tx('trial_slug','trial'), 'trial');
$trial_url  = home_url('/' . trim($trial_slug, '/') . '/');
?>
<section id="testimonials" class="relative text-white isolate" aria-label="<?php echo esc_attr($tx('testimonials_title','What our customers say')); ?>">
  <!-- Background (PURPLE system: soft hero-like orbs + subtle masked grid) -->
  <div class="absolute inset-0 -z-10">
    <!-- base vertical purple gradient -->
    <div class="absolute inset-0 bg-gradient-to-b from-[#0f1020] via-[#11132a] to-[#0b0d18]"></div>

    <!-- soft circular orbs (smooth like hero) -->
    <div class="absolute -top-24 -left-10 w-[560px] h-[560px] rounded-full blur-3xl opacity-25 pointer-events-none"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.55), rgba(124,58,237,0));"></div>
    <div class="absolute -bottom-24 -right-12 w-[620px] h-[620px] rounded-full blur-3xl opacity-25 pointer-events-none"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>

    <!-- subtle masked grid -->
    <div class="absolute inset-0 opacity-[0.14]"
         style="
           background-image:
             linear-gradient(rgba(255,255,255,0.08) 1px, transparent 1px),
             linear-gradient(90deg, rgba(255,255,255,0.08) 1px, transparent 1px);
           background-size: 28px 28px, 28px 28px;
           -webkit-mask-image: radial-gradient(85% 70% at 50% 45%, #000 55%, transparent 100%);
           mask-image: radial-gradient(85% 70% at 50% 45%, #000 55%, transparent 100%);
         ">
    </div>

    <!-- Violet/Indigo glow divider -->
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background:linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.52) 32%, rgba(99,102,241,.50) 68%, rgba(99,102,241,0) 100%);">
    </div>
  </div>

  <div class="max-w-6xl mx-auto px-4 py-12 md:py-16">
    <!-- Header -->
    <div class="text-center mb-8 md:mb-10" data-aos="fade-up">
      <h3 class="text-xl md:text-2xl font-bold">
        <?php echo $tx('testimonials_title','What our customers say'); ?>
      </h3>
      <p class="text-white/80 mt-2 max-ww-2xl mx-auto">
        <?php echo $tx('testimonials_sub','Thousands of IPTV users across the world trust our streams for sports, movies and live TV.'); ?>
      </p>

      <!-- Trustpilot-like header line -->
      <div class="mt-4 text-center">
        <div class="inline-flex items-center gap-2 align-middle" aria-label="<?php echo esc_attr($header_aria); ?>">
          <span class="inline-flex items-center gap-0.5 whitespace-nowrap" aria-hidden="true">
            <i class="fa-solid fa-star text-amber-400"></i>
            <i class="fa-solid fa-star text-amber-400"></i>
            <i class="fa-solid fa-star text-amber-400"></i>
            <i class="fa-solid fa-star text-amber-400"></i>
            <i class="fa-solid fa-star-half-stroke text-amber-400"></i>
          </span>
          <span class="font-semibold text-white/85 whitespace-nowrap"><?php echo esc_html($rating_label); ?></span>
        </div>

        <!-- Mobile-only trust line -->
        <div class="md:hidden text-white/80 mt-1">
          <?php echo esc_html($trust_line); ?>
        </div>
      </div>
    </div>

    <!-- Reviews Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 md:gap-6" data-aos="fade-up" data-aos-delay="60">
      <?php foreach ($reviews as $i => $rv): ?>
        <article class="group relative rounded-2xl border border-white/10 bg-white/[0.035] p-5 md:p-6
                        transition-all duration-300 hover:bg-white/[0.06] hover:border-white/20"
                 data-aos="zoom-in" data-aos-delay="<?php echo 80 + $i*40; ?>">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h4 class="font-semibold text-[15px]"><?php echo esc_html($rv['title']); ?></h4>
              <div class="mt-1 flex items-center gap-1" aria-label="<?php echo esc_attr((int)$rv['rating']); ?> / 5">
                <?php
                  $r = (int)$rv['rating'];
                  for ($s=1; $s<=5; $s++) {
                    $filled = $s <= $r ? 'text-amber-400' : 'text-white/30';
                    echo '<i class="fa-solid fa-star '.$filled.' text-[13px]"></i>';
                  }
                ?>
              </div>
            </div>
            <div class="shrink-0 rounded-full px-2 py-1 text-[11px] bg-emerald-400/15 text-emerald-300 font-semibold">
              <?php echo esc_html($rv['country']); ?>
            </div>
          </div>

          <p class="mt-3 text-[13px] leading-relaxed text-white/80">
            <?php echo esc_html($rv['text']); ?>
          </p>

          <div class="mt-4 flex items-center gap-2 text-white/70 text-[13px]">
            <i class="fa-solid fa-user-circle text-white/60"></i>
            <span><?php echo esc_html($rv['name']); ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <!-- CTA -->
    <div class="mt-10 text-center" data-aos="fade-up" data-aos-delay="220">
      <a href="<?php echo esc_url($trial_url); ?>"
         class="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white btn-cta">
        <i class="fa-solid fa-bolt bolt-anim text-[15px]" aria-hidden="true"></i>
        <span><?php echo $tx('testimonials_cta','Join them today — Get IPTV now'); ?></span>
      </a>
    </div>
  </div>
</section>
