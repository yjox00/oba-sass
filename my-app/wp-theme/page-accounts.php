<?php
/**
 * Template Name: Account (Coming Soon)
 * Description: Temporary page telling users the dashboard is coming soon.
 *              Pulls support channels from Customizer (global):
 *              - WhatsApp number (digits only)
 *              - Support email
 *              - Telegram handle/channel (without @ or full URL)
 *              Matches the site page background style.
 */

if (!defined('ABSPATH')) exit;
get_header();

/* ---------- Translations helper ---------- */
if (!isset($tx) || !is_callable($tx)) {
  $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
  $tx = function(string $k, string $d='') use ($t){ return esc_html($t[$k] ?? $d); };
}

/* ---------- Safe Theme Mod getter (with root-site fallback) ---------- */
if (!function_exists('streaming_top_gmod')) {
  function streaming_top_gmod(string $key, $default = '') {
    $val = get_theme_mod($key, null);
    if ($val !== null && $val !== '' && $val !== []) return $val;

    if (function_exists('switch_to_blog')) {
      $cur  = get_current_blog_id();
      $main = function_exists('get_main_site_id') ? get_main_site_id() : 1;
      if ($cur !== $main) {
        switch_to_blog($main);
        $root = get_theme_mod($key, null);
        restore_current_blog();
        if ($root !== null && $root !== '' && $root !== []) return $root;
      }
    }
    return $default;
  }
}

/* ---------- Read Customizer (Global) fields ---------- */
/* We support several key names to be robust (use your current ones first). */
function gmod_try(array $keys, $fallback = '') {
  foreach ($keys as $k) {
    $v = streaming_top_gmod($k, null);
    if ($v !== null && $v !== '' && $v !== []) return $v;
  }
  return $fallback;
}

/* Your panel fields as shown in the screenshot */
$wa_number_raw = trim((string) gmod_try([
  'support_whatsapp_number',   // ✅ preferred (digits only)
  'support_global_whatsapp',
  'whatsapp_global_number',
  'trial_public_whatsapp'      // legacy fallback used elsewhere
], ''));

$support_email = sanitize_email( gmod_try([
  'support_public_email',      // ✅ preferred (global)
  'support_email',
  'support_global_email'
], get_option('admin_email')) );

$tg_handle_or_url = trim((string) gmod_try([
  'support_telegram_handle',   // ✅ preferred (handle without @)
  'support_public_telegram',
  'support_telegram'
], ''));

/* Build links */
$wa_display = '';
$wa_href    = '';
if ($wa_number_raw !== '') {
  // digits only (your UI enforces this)
  $digits     = preg_replace('/\D+/', '', $wa_number_raw);
  $wa_display = $digits;
  if ($digits !== '') {
    $wa_href = 'https://wa.me/' . $digits;
  }
}

$tg_display = $tg_handle_or_url;
$tg_href    = '';
if ($tg_handle_or_url !== '') {
  // Accept either a handle or a full URL
  if (preg_match('~^https?://~i', $tg_handle_or_url)) {
    $tg_href = $tg_handle_or_url;
  } else {
    $tg_href = 'https://t.me/' . ltrim($tg_handle_or_url, '@/');
  }
}

/* Page meta for JSON-LD */
$title     = get_the_title() ?: $tx('account_page_title','My Account');
$page_url  = get_permalink();
$site_name = get_bloginfo('name');
$date_iso  = get_the_date('c');
$date_mod  = get_the_modified_date('c');
$logo_id   = get_theme_mod('custom_logo');
$logo_src  = $logo_id ? wp_get_attachment_image_src($logo_id, 'full') : null;
?>
<main id="content" class="relative pt-20 md:pt-24 text-white isolate overflow-hidden">

  <!-- Background (same look as your page.php) -->
  <div class="absolute inset-0 -z-10 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0b0e15] via-[#0d111a] to-[#0a0d14]"></div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background: linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);"></div>
    <div class="absolute -top-20 -left-16 w-[560px] h-[560px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.5), rgba(124,58,237,0));"></div>
    <div class="absolute bottom-[-140px] right-[-120px] w-[640px] h-[640px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
    <div class="absolute inset-x-0 top-0 h-24 pointer-events-none"
         style="background: linear-gradient(to bottom, rgba(11,14,21,0.9), rgba(11,14,21,0));"></div>
    <div class="absolute inset-x-0 bottom-0 h-28 pointer-events-none"
         style="background: linear-gradient(to top, rgba(10,13,20,0.95), rgba(10,13,20,0));"></div>
  </div>

  <!-- JSON-LD -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "WebPage",
    "headline": <?php echo wp_json_encode($title); ?>,
    "url": <?php echo wp_json_encode($page_url); ?>,
    "datePublished": <?php echo wp_json_encode($date_iso); ?>,
    "dateModified": <?php echo wp_json_encode($date_mod); ?>,
    "isPartOf": {
      "@type": "WebSite",
      "name": <?php echo wp_json_encode($site_name); ?>
      <?php if ($logo_src): ?>,
      "publisher": {
        "@type": "Organization",
        "name": <?php echo wp_json_encode($site_name); ?>,
        "logo": { "@type":"ImageObject", "url": <?php echo wp_json_encode($logo_src[0]); ?> }
      }<?php endif; ?>
    }
  }
  </script>

  <article class="relative" itemscope itemtype="https://schema.org/WebPage">
    <header class="max-w-3xl lg:max-w-4xl mx-auto px-4 text-center">
      <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight leading-[1.15]" itemprop="name">
        <?php echo esc_html( $tx('account_coming_title','Your dashboard is on the way') ); ?>
      </h1>
      <p class="mt-4 text-white/80 text-[15px] md:text-base">
        <?php echo esc_html( $tx('account_coming_lead','We’re building a self-service dashboard for you. It will be available very soon.') ); ?>
      </p>
    </header>

    <div class="max-w-3xl lg:max-w-4xl mx-auto mt-6 md:mt-8 px-4">
      <div class="rounded-2xl border border-white/10 bg-white/[0.045] p-6 md:p-7 shadow-[0_8px_24px_rgba(2,6,23,.35)]">
        <p class="text-white/85">
          <?php echo esc_html( $tx('account_manage_via','For now, you can manage your subscription via our customer service on WhatsApp or by email.') ); ?>
        </p>

        <ul class="mt-6 space-y-4">
          <?php if ($support_email): ?>
          <li class="flex items-start gap-4">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/[0.06] border border-white/10 text-lg">
              <i class="fa-solid fa-envelope"></i>
            </span>
            <div class="flex-1">
              <div class="text-white/90 font-semibold text-[15px] md:text-base">
                <?php echo esc_html( $tx('contact_email_label','Email') ); ?>
              </div>
              <div class="mt-1">
                <a href="mailto:<?php echo esc_attr($support_email); ?>" class="text-indigo-300 underline break-all text-[15px]">
                  <?php echo esc_html($support_email); ?>
                </a>
              </div>
            </div>
          </li>
          <?php endif; ?>

          <?php if ($wa_href): ?>
          <li class="flex items-start gap-4">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/[0.06] border border-white/10 text-lg">
              <i class="fa-brands fa-whatsapp"></i>
            </span>
            <div class="flex-1">
              <div class="text-white/90 font-semibold text-[15px] md:text-base">
                <?php echo esc_html( $tx('contact_whatsapp_label','WhatsApp') ); ?>
              </div>
              <div class="mt-1">
                <a href="<?php echo esc_url($wa_href); ?>" target="_blank" rel="noopener" class="text-emerald-300 underline text-[15px]">
                  <?php echo esc_html($wa_display); ?>
                </a>
              </div>
            </div>
          </li>
          <?php endif; ?>

          <?php if ($tg_href): ?>
          <li class="flex items-start gap-4">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/[0.06] border border-white/10 text-lg">
              <i class="fa-brands fa-telegram"></i>
            </span>
            <div class="flex-1">
              <div class="text-white/90 font-semibold text-[15px] md:text-base">
                <?php echo esc_html( $tx('contact_telegram_label','Telegram') ); ?>
              </div>
              <div class="mt-1">
                <a href="<?php echo esc_url($tg_href); ?>" target="_blank" rel="noopener" class="text-cyan-300 underline break-all text-[15px]">
                  <?php echo esc_html($tg_display); ?>
                </a>
              </div>
            </div>
          </li>
          <?php endif; ?>
        </ul>

        <p class="text-white/70 text-sm mt-6">
          <?php echo esc_html( $tx('contact_hours','We reply quickly, 7 days a week.') ); ?>
        </p>
      </div>
    </div>
  </article>

  <div class="o1-bottom-spacer" aria-hidden="true"></div>
</main>

<?php get_footer(); ?>

<style>
/* Footer spacing guarantee */
.o1-bottom-spacer{height:4rem}
@media (min-width:768px){.o1-bottom-spacer{height:6rem}}
</style>
