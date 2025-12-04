<?php
/**
 * Template Name: Trial Requested
 * Description: Post-submission “thank you” page for the IPTV Trial form.
 * - Same orb+grid background & color tokens as your theme
 * - Larger icons (success + tips), better line-height
 * - Single airy section (no heavy card)
 * - Buttons styled like header CTA (solid gradient)
 */

get_header();

$args = isset($args) && is_array($args) ? $args : [];

/* ---- Translations helper with SAFE fallback ---- */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($key) use ($t) { return $t[$key] ?? $key; };
  }
}
function tx_or($key, $fallback){
  global $tx;
  if (!is_callable($tx)) return $fallback;
  $val = (string) $tx($key);
  if ($val === '' || $val === $key) return $fallback;
  return $val;
}

/* Plans URL from translations (slug only, no leading / or #) */
$prices_slug = trim((string) $tx('prices_slug', 'pricing'));
$prices_slug = ltrim($prices_slug, "/# \t\r\n");
$plans_url   = home_url('/' . ($prices_slug !== '' ? $prices_slug.'/' : 'pricing/'));
?>
<style>
/* ===== Theme tokens (consistent with your pages) ===== */
#thanks-section{
  --bg:#0b0d12; --panel:#121622; --panel2:#0e1220; --muted:#a2acc7; --text:#e9ecf6; --white:#ffffff;
  --primary:#6366f1; /* header btn start */
  --primary2:#7c3aed; /* header btn end */
  --success:#22c55e; --success2:#16a34a; --border:#22283a;
  background:var(--bg); position:relative;
}

/* Orbs + grid */
#thanks-section .bg-orb-top,
#thanks-section .bg-orb-bottom{
  position:absolute; left:0; right:0; height:340px; filter: blur(44px); pointer-events:none;
  background:
    radial-gradient(50% 42% at 15% 0%, rgba(99,255,160,.20) 0%, rgba(99,255,160,0) 65%),
    radial-gradient(55% 52% at 85% 0%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
}
#thanks-section .bg-orb-top{ top:0; opacity:.9; }
#thanks-section .bg-orb-bottom{ bottom:0; opacity:.4; }
#thanks-section .bg-grid:before{
  content:""; position:absolute; inset:0;
  background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
  background-size: 28px 28px, 28px 28px;
  mask-image: radial-gradient(80% 70% at 50% 50%, black 0%, transparent 80%);
  opacity:.35; pointer-events:none;
}

/* Layout (more line-height) */
#thanks-page .wrap{ max-width:880px; margin:0 auto; padding:108px 20px 120px; position:relative }
#thanks-page .title{
  color:var(--text); font-weight:800; font-size:34px; line-height:1.15; text-align:center; margin:0 0 10px
}
#thanks-page .subtitle{
  color:var(--muted); text-align:center; margin:0 0 32px; font-size:15px; line-height:1.75
}

/* Airy section (replaces “card”) */
#thanks-page .surface{
  background: linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
  border:1px solid rgba(255,255,255,.12);
  border-radius:18px;
  padding:28px 22px 26px;
  box-shadow:0 24px 80px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.06);
}

/* Success icon (bigger) */
.check{
  width:100px; height:100px; border-radius:50%;
  display:grid; place-items:center; margin:0 auto 14px;
  background: radial-gradient(120% 180% at 0% 0%, var(--success), var(--success2));
  box-shadow:0 12px 30px rgba(34,197,94,.35);
  color:#fff; font-size:48px;
}
.check i{ transform: scale(0.9); animation: pop .45s cubic-bezier(.2,.8,.2,1) both }
@keyframes pop{ from{ transform: scale(.6); opacity:.4 } to{ transform: scale(.9); opacity:1 } }

/* Headline + lead with comfortable line-height */
#thanks-page .headline{
  color:var(--white); font-weight:800; font-size:22px; text-align:center; margin:0 0 10px; line-height:1.35
}
#thanks-page .lead{
  color:#d7dbff; font-size:15px; text-align:center; margin:0 0 18px; line-height:1.85
}

/* Tips row – single section, no separate cards */
.tips{ display:grid; gap:12px; margin:18px 0 6px }
.tip{
  display:flex; gap:.85rem; align-items:flex-start; padding:12px 14px;
  background:var(--panel2); border:1px solid rgba(255,255,255,.10);
  border-radius:14px; color:var(--text); line-height:1.75;
}
.tip .icon{
  width:28px; height:28px; border-radius:8px; display:grid; place-items:center; flex:0 0 28px;
  background:rgba(34,197,94,.16); color:#93f5b7; font-size:14px
}
.tip.spam .icon{ background:rgba(255,255,255,.12); color:#e9ecf6 }

/* Buttons: solid, like header CTA */
.cta-row{ display:flex; flex-wrap:wrap; gap:12px; justify-content:center; margin-top:20px }
.btn{
  position:relative; overflow:hidden;
  display:inline-flex; align-items:center; justify-content:center; gap:.6rem;
  border:none; cursor:pointer; border-radius:14px; padding:13px 18px;
  font-weight:800; font-size:14px; color:#fff;
  background:linear-gradient(90deg,var(--primary),var(--primary2));
  box-shadow:0 10px 26px rgba(99,102,241,.28);
  transition: transform .12s ease, box-shadow .15s ease
}
.btn:hover{ transform:translateY(-1px); box-shadow:0 12px 32px rgba(99,102,241,.40) }
.btn::after{
  content:""; position:absolute; inset:-1px;
  background:linear-gradient(120deg, rgba(255,255,255,.18), rgba(255,255,255,0) 40%);
  transform:translateX(-120%) skewX(-15deg); transition:transform .6s ease; pointer-events:none;
}
.btn:hover::after{ transform:translateX(120%) skewX(-15deg); }

.btn.secondary{
  background:linear-gradient(90deg,#5b5fdb,#6a2fd6);
  box-shadow:0 10px 26px rgba(90,95,219,.26);
}

/* Small footnote */
.small-note{ color:var(--muted); font-size:12px; text-align:center; margin-top:12px; line-height:1.8 }
</style>

<section id="thanks-section">
  <div class="bg-orb-top"></div>
  <div class="bg-orb-bottom"></div>
  <div class="bg-grid"></div>

  <main id="thanks-page">
    <div class="wrap">
      <h1 class="title"><?php echo tx_or('trial_title','Request IPTV Trial'); ?></h1>
      <p class="subtitle"><?php echo tx_or('trial_subtitle','Fill the form and we will send your IPTV trial credentials.'); ?></p>

      <div class="surface" role="status" aria-live="polite">
        <div class="check" aria-hidden="true"><i class="fa-solid fa-check"></i></div>

        <div class="headline">
          <?php echo tx_or('trial_thanks_title','Request received — we’re on it!'); ?>
        </div>
        <p class="lead">
          <?php echo tx_or('trial_thanks_sub','You’ll receive your trial credentials shortly via WhatsApp or Email.'); ?>
        </p>

        <div class="tips">
          <div class="tip">
            <div class="icon"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></div>
            <div>
              <strong><?php echo tx_or('trial_thanks_note_whatsapp_title','Keep WhatsApp reachable'); ?></strong><br>
              <span class="text">
                <?php echo tx_or('trial_thanks_note_whatsapp','Make sure your phone is online so you can receive the message promptly.'); ?>
              </span>
            </div>
          </div>

          <div class="tip spam">
            <div class="icon"><i class="fa-solid fa-inbox" aria-hidden="true"></i></div>
            <div>
              <strong><?php echo tx_or('trial_thanks_note_spam_title','Check your Spam/Junk folder'); ?></strong><br>
              <span class="text">
                <?php echo tx_or('trial_thanks_note_spam','If you don’t see our email in a few minutes, please check Spam/Junk and mark it as “Not spam”.'); ?>
              </span>
            </div>
          </div>

          <div class="tip">
            <div class="icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></div>
            <div>
              <strong><?php echo tx_or('trial_thanks_duration_title','Trial duration'); ?></strong><br>
              <span class="text">
                <?php echo tx_or('trial_thanks_duration','Your trial lasts 12 hours from activation. Enjoy!'); ?>
              </span>
            </div>
          </div>
        </div>

        <div class="cta-row">
          <a href="<?php echo esc_url( home_url('/') ); ?>" class="btn">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <span><?php echo tx_or('trial_thanks_cta_home','Back to Home'); ?></span>
          </a>
          <a href="<?php echo esc_url( $plans_url ); ?>" class="btn secondary">
            <i class="fa-solid fa-tags" aria-hidden="true"></i>
            <span><?php echo tx_or('trial_thanks_cta_plans','See Plans & Prices'); ?></span>
          </a>
        </div>

        <p class="small-note">
          <?php echo tx_or('trial_thanks_help','Need help? Reply to our message or contact support any time.'); ?>
        </p>
      </div>
    </div>
  </main>
</section>

<?php get_footer(); ?>
