<?php
/**
 * CONTACT / REACH US + NEWSLETTER (AJAX)
 * - Inline success (no redirect)
 * - Shake-on-error validation
 * - Contact posts to admin-ajax.php (action: webtv_contact_send)
 * - Newsletter posts to admin-ajax.php (action: webtv_subscribe) with consent
 */

$args = isset($args) && is_array($args) ? $args : [];

/* Translations helper */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
  }
}

/* Global support channels (Customizer, main site-configurable) */
$wa_raw    = (string) (function_exists('get_theme_mod') ? get_theme_mod('support_whatsapp', '+447723818505') : '+447723818505');
$wa_digits = preg_replace('~\D+~','', $wa_raw);
$wa_display= $wa_digits ? ('+'. $wa_digits) : $wa_raw;
$wa_link   = $wa_digits ? 'https://wa.me/'.$wa_digits : '#';

$email   = sanitize_email(get_theme_mod('support_email', 'contact@streamingtop.com'));
$mailto  = 'mailto:'.$email.'?subject='.rawurlencode('Support');

$tg      = ltrim(trim((string)get_theme_mod('support_telegram', '@streamingtop')), '@/');
$tg_link = $tg ? 'https://t.me/'.$tg : '#';

$ajax_url = admin_url('admin-ajax.php');



$section_id = strtolower(
  preg_replace('~[^a-z0-9\-_]+~i','-',
    ltrim($tx('footer_support_contact_slug','contact'), '#/')
  )
);
if ($section_id === '') $section_id = 'contact';

?>
<section id="<?php echo esc_attr($section_id); ?>" class="relative text-white isolate">
  <!-- BG -->
  <div class="absolute inset-0 -z-10">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0f1020] via-[#11132a] to-[#0b0d18]"></div>
    <div class="absolute -top-28 -left-10 w-[520px] h-[520px] rounded-full blur-3xl opacity-25 pointer-events-none"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.55), rgba(124,58,237,0));"></div>
    <div class="absolute -bottom-28 -right-12 w-[600px] h-[600px] rounded-full blur-3xl opacity-25 pointer-events-none"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
    <div class="absolute inset-0 opacity-[0.14]"
         style="
           background-image:
             linear-gradient(rgba(255,255,255,0.08) 1px, transparent 1px),
             linear-gradient(90deg, rgba(255,255,255,0.08) 1px, transparent 1px);
           background-size: 28px 28px, 28px 28px;
           -webkit-mask-image: radial-gradient(85% 70% at 50% 45%, #000 55%, transparent 100%);
                   mask-image: radial-gradient(85% 70% at 50% 45%, #000 55%, transparent 100%);
         "></div>
  </div>

  <div class="max-w-6xl mx-auto px-4 py-12 md:py-16">
    <!-- Header -->
    <header class="text-center mb-8 md:mb-12" data-aos="zoom-in">
      <div class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-5 contact-qmark">
        <i class="fa-solid fa-circle-question"></i>
      </div>
      <h2 class="text-2xl md:text-4xl font-extrabold tracking-tight">
        <?php echo $tx('contact_title','Need help? Reach us 24/7'); ?>
      </h2>
      <p class="text-white/85 mt-3 max-w-2xl mx-auto">
        <?php echo $tx('contact_sub','Our IPTV support team helps with setup, troubleshooting and billing — anytime.'); ?>
      </p>
    </header>

    <!-- Contact methods -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 md:gap-6">
      <a href="<?php echo esc_url($wa_link); ?>" target="_blank" rel="noopener nofollow"
         class="group rounded-2xl bg-white/[0.035] p-6 border border-white/10 hover:border-white/20 hover:bg-white/[0.06] transition-all duration-300"
         data-aos="fade-right">
        <div class="flex items-center gap-4">
          <div class="shrink-0 w-[56px] h-[56px] rounded-2xl grid place-items-center bg-emerald-500/15">
            <i class="fa-brands fa-whatsapp text-3xl text-emerald-300"></i>
          </div>
          <div>
            <p class="font-semibold"><?php echo $tx('contact_whatsapp','WhatsApp Support'); ?></p>
            <p class="text-white/75 text-sm"><?php echo esc_html($wa_display); ?></p>
          </div>
        </div>
      </a>

      <a href="<?php echo esc_url($mailto); ?>"
         class="group rounded-2xl bg-white/[0.035] p-6 border border-white/10 hover:border-white/20 hover:bg-white/[0.06] transition-all duration-300"
         data-aos="zoom-in">
        <div class="flex items-center gap-4">
          <div class="shrink-0 w-[56px] h-[56px] rounded-2xl grid place-items-center bg-sky-500/15">
            <i class="fa-solid fa-envelope-open-text text-3xl text-sky-300"></i>
          </div>
          <div>
            <p class="font-semibold"><?php echo $tx('contact_email','Email'); ?></p>
            <p class="text-white/75 text-sm"><?php echo esc_html($email); ?></p>
          </div>
        </div>
      </a>

      <a href="<?php echo esc_url($tg_link); ?>" target="_blank" rel="noopener nofollow"
         class="group rounded-2xl bg-white/[0.035] p-6 border border-white/10 hover:border-white/20 hover:bg-white/[0.06] transition-all duration-300"
         data-aos="fade-left">
        <div class="flex items-center gap-4">
          <div class="shrink-0 w-[56px] h-[56px] rounded-2xl grid place-items-center bg-indigo-500/15">
            <i class="fa-brands fa-telegram text-3xl text-indigo-300"></i>
          </div>
          <div>
            <p class="font-semibold"><?php echo $tx('contact_telegram','Telegram'); ?></p>
            <p class="text-white/75 text-sm"><?php echo '@'.esc_html($tg); ?></p>
          </div>
        </div>
      </a>
    </div>

    <!-- Newsletter + Contact forms -->
    <div class="mt-10 md:mt-14 grid grid-cols-1 lg:grid-cols-2 gap-6 md:gap-8">
      <!-- Newsletter -->
      <div class="rounded-2xl bg-white/[0.035] p-6 md:p-7 border border-white/10" data-aos="fade-right">
        <h3 class="text-xl font-bold"><?php echo $tx('post_news_title','Get deals & new channel alerts'); ?></h3>
        <p class="text-white/75 mt-2 text-sm">
          <?php echo $tx('post_news_sub','Join our list for promos, app tips and weekly highlights.'); ?>
        </p>

        <div id="cnews-success" class="hidden mt-4 rounded-xl border border-emerald-500/35 bg-emerald-600/15 px-4 py-3">
          <h4 class="text-emerald-400 font-semibold"><?php echo $tx('post_news_success_title','You’re on the list! 🎉'); ?></h4>
          <p class="text-emerald-300 text-sm mt-1"><?php echo $tx('post_news_success_msg','Thanks for subscribing. You’ll get our next update soon.'); ?></p>
        </div>

        <form id="cnews-form" class="mt-4 space-y-3" novalidate>
          <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
          <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-3">
            <input id="cnews-email" type="email" name="email" required
                   placeholder="<?php echo esc_attr($tx('post_news_email_ph','you@example.com')); ?>"
                   class="w-full rounded-xl bg-white/5 border border-white/15 px-4 py-2.5 outline-none focus:border-violet-400/60 text-[15px] transition">
            <button id="cnews-submit" type="submit"
                    class="btn-cta inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-[14px] font-semibold text-white">
              <i class="fa-solid fa-paper-plane text-[14px]" aria-hidden="true"></i>
              <span><?php echo $tx('post_news_cta','Subscribe'); ?></span>
            </button>
          </div>
          <label id="cnews-consent-wrap" class="flex items-start gap-2 text-sm rounded-md">
            <input id="cnews-consent" type="checkbox" name="consent" value="1" class="mt-1 accent-[#7c3aed]">
            <span class="text-white/75"><?php echo $tx('post_news_consent','I agree to receive news and promotional emails.'); ?></span>
          </label>
        </form>
      </div>

      <!-- Contact Form -->
      <div class="rounded-2xl bg-white/[0.035] p-6 md:p-7 border border-white/10" data-aos="fade-left">
        <h3 class="text-xl font-bold"><?php echo $tx('mini_contact_title','Send us a message'); ?></h3>

        <div id="contact-success" class="hidden mt-4 rounded-xl border border-emerald-500/35 bg-emerald-600/15 px-4 py-3">
          <h4 class="text-emerald-400 font-semibold"><?php echo $tx('contact_ok_title','Thanks! We received your message.'); ?></h4>
          <p class="text-emerald-300 text-sm mt-1"><?php echo $tx('contact_ok_text','We’ll reply shortly — keep an eye on your inbox and spam folder.'); ?></p>
        </div>

        <form id="contact-form" class="mt-4 space-y-3" novalidate>
          <input type="text" name="company" class="hidden" tabindex="-1" autocomplete="off">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input id="c-name" type="text" name="name" required placeholder="<?php echo esc_attr($tx('mini_contact_name','Your name')); ?>"
                   class="w-full rounded-xl bg-white/5 border border-white/15 px-4 py-3">
            <input id="c-email" type="email" name="email" required placeholder="<?php echo esc_attr($tx('mini_contact_email','Email')); ?>"
                   class="w-full rounded-xl bg-white/5 border border-white/15 px-4 py-3">
          </div>
          <textarea id="c-message" name="message" rows="4" required placeholder="<?php echo esc_attr($tx('mini_contact_message','How can we help?')); ?>"
                    class="w-full rounded-xl bg-white/5 border border-white/15 px-4 py-3"></textarea>
          <button id="c-submit" type="submit"
                  class="btn-cta inline-flex items-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white">
            <i class="fa-solid fa-message"></i><span><?php echo $tx('mini_contact_send','Send message'); ?></span>
          </button>
        </form>
      </div>
    </div>
  </div>
</section>

<style>
/* Icon bubble */
#contact .contact-qmark{
  background: linear-gradient(135deg,#6d28d9 0%, #7c3aed 45%, #6366f1 100%);
  box-shadow: 0 10px 24px rgba(99,102,241,.35);
  animation: qPulse 3.2s ease-in-out infinite;
}
#contact .contact-qmark i{ font-size: 28px; color:#fff; text-shadow: 0 0 14px rgba(124,58,237,.65); }
@keyframes qPulse{ 0%,100%{ transform:translateY(0) } 50%{ transform:translateY(-2px) } }

/* Validation feedback */
.invalid-ring{ border-color:rgba(239,68,68,.9)!important; box-shadow:0 0 0 2px rgba(239,68,68,.65) }
.invalid-outline{ outline:2px solid rgba(239,68,68,.9); outline-offset:2px }
@keyframes shakeX{10%,90%{transform:translateX(-2px)}20%,80%{transform:translateX(4px)}30%,50%,70%{transform:translateX(-6px)}40%,60%{transform:translateX(6px)}}
.shake{ animation:shakeX .36s ease }
</style>

<script>
(function(){
  const AJAX_URL = <?php echo wp_json_encode($ajax_url); ?>;

  /* helpers */
  const isEmail = v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(v).trim());
  const shake = el => { el.classList.add('shake'); setTimeout(()=>el.classList.remove('shake'), 400); };
  const markBad = el => { el.classList.add('invalid-ring'); shake(el); };
  const clearBad = el => el.classList.remove('invalid-ring');

  /* =====================
     Newsletter form
  ======================*/
  const nf = document.getElementById('cnews-form');
  if (nf) {
    const nEmail   = document.getElementById('cnews-email');
    const nConsent = document.getElementById('cnews-consent');
    const nWrap    = document.getElementById('cnews-consent-wrap');
    const nBtn     = document.getElementById('cnews-submit');
    const nOk      = document.getElementById('cnews-success');

    nEmail.addEventListener('input', () => clearBad(nEmail));
    nConsent.addEventListener('change', () => nWrap.classList.remove('invalid-outline'));

    nf.addEventListener('submit', async (e)=>{
      e.preventDefault();
      clearBad(nEmail); nWrap.classList.remove('invalid-outline');

      if (!isEmail(nEmail.value)) { markBad(nEmail); nEmail.focus(); return; }
      if (!nConsent.checked) { nWrap.classList.add('invalid-outline'); shake(nWrap); nConsent.focus(); return; }

      try {
        // ✅ correct backend action with consent + source
        const resp = await fetch(AJAX_URL, {
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
          body: new URLSearchParams({
            action: 'webtv_subscribe',
            email: nEmail.value.trim(),
            consent: 1,
            source: 'contact_component'
          })
        });
        const data = await resp.json().catch(()=>({success:false}));

        if (data && data.success) {
          nOk.classList.remove('hidden');
          // If already subscribed, reflect message
          if (data.already) {
            const p = nOk.querySelector('p');
            if (p) p.textContent = <?php echo wp_json_encode(__('You are already subscribed.', 'blankslate')); ?>;
          }
          nBtn.disabled = true; nBtn.style.opacity = .75;
        } else {
          markBad(nEmail);
        }
      } catch(err){
        markBad(nEmail);
      }
    }, {passive:false});
  }

  /* =====================
     Contact form (AJAX)
  ======================*/
  const cf = document.getElementById('contact-form');
  if (cf) {
    const cName = document.getElementById('c-name');
    const cMail = document.getElementById('c-email');
    const cMsg  = document.getElementById('c-message');
    const cBtn  = document.getElementById('c-submit');
    const cOk   = document.getElementById('contact-success');

    [cName,cMail,cMsg].forEach(i=> i.addEventListener('input', ()=> clearBad(i)));

    cf.addEventListener('submit', async (e)=>{
      e.preventDefault();

      let bad = false;
      if (!cName.value.trim()) { markBad(cName); if(!bad) cName.focus(); bad = true; }
      if (!isEmail(cMail.value)) { markBad(cMail); if(!bad) cMail.focus(); bad = true; }
      if (!cMsg.value.trim()) { markBad(cMsg); if(!bad) cMsg.focus(); bad = true; }
      if (bad) return;

      try {
        const resp = await fetch(AJAX_URL, {
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
          body: new URLSearchParams({
            action: 'webtv_contact_send',
            name: cName.value.trim(),
            email: cMail.value.trim(),
            message: cMsg.value.trim()
          })
        });
        const data = await resp.json().catch(()=>({success:false}));

        if (data && data.success) {
          cOk.classList.remove('hidden');
          cBtn.disabled = true; cBtn.style.opacity = .75;
        } else if (data && data.errors) {
          if (data.errors.name) markBad(cName);
          if (data.errors.email) markBad(cMail);
          if (data.errors.message) markBad(cMsg);
        } else {
          markBad(cMail);
        }
      } catch(err){
        markBad(cMail);
      }
    }, {passive:false});
  }
})();
</script>
