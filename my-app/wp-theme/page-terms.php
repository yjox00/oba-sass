<?php
/**
 * Template Name: Terms & Conditions
 * Description: Localized T&C with the same background/typography as page.php.
 */
get_header();

/* Translations helper */
if (!isset($tx) || !is_callable($tx)) {
  $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
  $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
}
function tx_terms($k,$d=''){ global $tx; return is_callable($tx) ? ($tx($k) ?: $d) : $d; }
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
        <?php echo tx_terms('terms_title','Terms & Conditions'); ?>
      </h1>
    </header>

    <div class="max-w-3xl lg:max-w-4xl mx-auto mt-6 md:mt-8 px-4 o1-prose">
      <p><?php echo tx_terms('terms_intro','Please read these simple terms for using Streaming Top.'); ?></p>

      <h2><?php echo tx_terms('terms_trial','Trial policy'); ?></h2>
      <p><?php echo tx_terms('terms_trial_text','We offer one trial of 12 hours per customer. Additional trials are not available.'); ?></p>

      <h2><?php echo tx_terms('terms_payment','Payments'); ?></h2>
      <p><?php echo tx_terms('terms_payment_text','We accept PayPal and Credit Card. By purchasing, you authorize Streaming Top to process your payment securely.'); ?></p>

      <h2><?php echo tx_terms('terms_usage','Usage policy'); ?></h2>
      <ul>
        <li><?php echo tx_terms('terms_usage_1','Subscriptions are for personal, non-commercial use.'); ?></li>
        <li><?php echo tx_terms('terms_usage_2','Sharing publicly, reselling access, or abusive usage is not allowed.'); ?></li>
        <li><?php echo tx_terms('terms_usage_3','We may suspend service for fraud or breach of these terms.'); ?></li>
      </ul>

      <h2><?php echo tx_terms('terms_availability','Service availability'); ?></h2>
      <p><?php echo tx_terms('terms_availability_text','We aim for stable uptime. Short maintenance or issues may occur and will be resolved as quickly as possible.'); ?></p>

      <h2><?php echo tx_terms('terms_contact','Contact'); ?></h2>
      <p><?php echo tx_terms('terms_contact_text','Need help or have a question about these terms? Contact our support.'); ?></p>
    </div>
  </article>

  <div class="o1-bottom-spacer" aria-hidden="true"></div>
</main>

<?php get_footer(); ?>

<style>
.o1-prose{font-size:1rem;line-height:1.75;color:rgba(255,255,255,.88)}
.o1-prose h2{font-size:1.45rem;margin:1.6rem 0 .75rem;font-weight:800;color:#fff}
.o1-prose p{margin:.85rem 0;color:rgba(255,255,255,.86)}
.o1-prose ul{margin:.5rem 0 .9rem 1.25rem}
.o1-prose li{margin:.35rem 0}
.o1-bottom-spacer{height:4rem}@media(min-width:768px){.o1-bottom-spacer{height:6rem}}
</style>
