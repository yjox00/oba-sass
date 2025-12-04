<?php
/**
 * Template Name: Privacy Policy
 * Description: Localized privacy policy with the same background/typography as page.php.
 */
get_header();

/* Translations helper (safe fallback) */
if (!isset($tx) || !is_callable($tx)) {
  $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
  $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
}
function tx_priv($k,$d=''){ global $tx; return is_callable($tx) ? ($tx($k) ?: $d) : $d; }
?>

<main id="content" class="relative pt-20 md:pt-24 text-white isolate overflow-hidden">
  <!-- Background (same as page.php) -->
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

  <article class="relative">
    <header class="max-w-3xl lg:max-w-4xl mx-auto px-4">
      <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight leading-[1.15]">
        <?php echo tx_priv('privacy_title','Privacy Policy'); ?>
      </h1>
    </header>

    <div class="max-w-3xl lg:max-w-4xl mx-auto mt-6 md:mt-8 px-4 o1-prose">
      <p><?php echo tx_priv('privacy_intro','At Streaming Top, we respect your privacy and handle your data responsibly.'); ?></p>

      <h2><?php echo tx_priv('privacy_collect','Information we collect'); ?></h2>
      <p><?php echo tx_priv('privacy_collect_text','We collect the details you provide (like email and payment info) to activate and support your IPTV subscription.'); ?></p>

      <h2><?php echo tx_priv('privacy_use','How we use your data'); ?></h2>
      <ul>
        <li><?php echo tx_priv('privacy_use_1','Provide and manage your subscription'); ?></li>
        <li><?php echo tx_priv('privacy_use_2','Offer customer support and service updates'); ?></li>
        <li><?php echo tx_priv('privacy_use_3','Prevent fraud and keep the service secure'); ?></li>
      </ul>

      <h2><?php echo tx_priv('privacy_payments','Payments & processors'); ?></h2>
      <p><?php echo tx_priv('privacy_payments_text','Payments are handled by trusted processors (e.g., PayPal, card gateways). We do not store full card details on our servers.'); ?></p>

      <h2><?php echo tx_priv('privacy_cookies','Cookies'); ?></h2>
      <p><?php echo tx_priv('privacy_cookies_text','We use essential cookies to keep the site working and analytics to improve the experience. You can control cookies in your browser settings.'); ?></p>

      <h2><?php echo tx_priv('privacy_retention','Data retention'); ?></h2>
      <p><?php echo tx_priv('privacy_retention_text','We keep your data only as long as needed for your subscription, legal, or security reasons, then delete or anonymize it.'); ?></p>

      <h2><?php echo tx_priv('privacy_rights','Your rights'); ?></h2>
      <ul>
        <li><?php echo tx_priv('privacy_rights_1','Access, correct, or delete your data'); ?></li>
        <li><?php echo tx_priv('privacy_rights_2','Object to or limit certain processing'); ?></li>
        <li><?php echo tx_priv('privacy_rights_3','Export your data where applicable'); ?></li>
      </ul>

      <h2><?php echo tx_priv('privacy_contact','Contact'); ?></h2>
      <p><?php echo tx_priv('privacy_contact_text','Questions or requests? Contact our support team and we’ll help.'); ?></p>
    </div>
  </article>

  <div class="o1-bottom-spacer" aria-hidden="true"></div>
</main>

<?php get_footer(); ?>

<style>
/* Shared prose styles (copied from page.php for consistency) */
.o1-prose{font-size:1rem;line-height:1.75;color:rgba(255,255,255,.88)}
.o1-prose h2{font-size:1.45rem;margin:1.6rem 0 .75rem;font-weight:800;color:#fff}
.o1-prose h3{font-size:1.2rem;margin:1.2rem 0 .6rem;font-weight:700;color:#fff}
.o1-prose p{margin:.85rem 0;color:rgba(255,255,255,.86)}
.o1-prose ul{margin:.5rem 0 .9rem 1.25rem}
.o1-prose li{margin:.35rem 0}
.o1-prose a{color:#a5b4fc;text-decoration:underline}
.o1-bottom-spacer{height:4rem}@media(min-width:768px){.o1-bottom-spacer{height:6rem}}
</style>
