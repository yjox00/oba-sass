<?php
/**
 * Template Name: IPTV Trial Request
 * Description: Single-column trial form with icons, safe translation fallback, orb+grid background,
 * CTA styling, optional reCAPTCHA v2, live validation, and a modern smooth progress modal.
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

/* ---- Captcha settings ---- */
$captcha_enabled = (bool) get_theme_mod('trial_captcha_enable', false);
$captcha_sitekey = trim((string) get_theme_mod('trial_captcha_site_key', ''));
$render_captcha  = $captcha_enabled && $captcha_sitekey !== '';
?>

<style>
/* ====== Theme colors ====== */
#trial-section {
  --bg:#0b0d12; --panel:#121622; --panel2:#0e1220; --muted:#a2acc7; --text:#e9ecf6;
  --primary:#6d5cff; --primary2:#8b7bff; --danger:#ff5c7a; --border:#22283a;
  position: relative; background: var(--bg);
}

/* ====== Background orbs + grid ====== */
#trial-section .bg-orb-top,
#trial-section .bg-orb-bottom {
  position:absolute; left:0; right:0; height:320px; filter: blur(40px); pointer-events:none;
  background:
    radial-gradient(50% 40% at 20% 0%, rgba(141,126,255,.20) 0%, rgba(141,126,255,0) 65%),
    radial-gradient(55% 50% at 80% 0%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
}
#trial-section .bg-orb-top { top:0; opacity:1; }
#trial-section .bg-orb-bottom { bottom:0; opacity:.35; }
#trial-section .bg-grid:before{
  content:""; position:absolute; inset:0;
  background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
  background-size: 28px 28px, 28px 28px;
  mask-image: radial-gradient(80% 70% at 50% 50%, black 0%, transparent 80%);
  opacity:.35; pointer-events:none;
}

/* ====== Layout ====== */
#trial-page .wrap{ max-width:760px; margin:0 auto; padding:88px 20px 96px; position:relative }
#trial-page .title{ color:var(--text); font-weight:800; font-size:34px; line-height:1.1; text-align:center; margin:0 0 10px }
#trial-page .subtitle{ color:var(--muted); text-align:center; margin:0 0 28px; font-size:15px }

/* ====== Card ====== */
#trial-page .card{
  background: linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.01));
  border:1px solid rgba(255,255,255,.06);
  border-radius:16px; padding:22px;
  box-shadow:0 20px 60px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.04)
}
#trial-page .field{ margin-bottom:16px }
#trial-page label{ display:block; color:var(--text); font-size:13px; font-weight:700; margin:0 0 8px }

#trial-page .control-wrap{ position:relative }
#trial-page .icon{ position:absolute; left:12px; top:50%; transform:translateY(-50%); opacity:.85; color:#c9d0ef }
#trial-page .control{
  width:100%; background:var(--panel2); border:1px solid rgba(255,255,255,.08); color:var(--text);
  border-radius:12px; padding:12px 14px 12px 40px; outline:none; transition:.15s ease; font-size:14px
}
#trial-page select.control{ padding-right:40px }
#trial-page textarea.control{ padding-top:12px; padding-bottom:12px; min-height:120px; padding-left:14px; resize:none }
#trial-page .control:focus{ border-color:rgba(109,92,255,.6); box-shadow:0 0 0 3px rgba(109,92,255,.25) }
#trial-page .control.error{ border-color:var(--danger) }

#trial-page .err{ font-size:12px; color:var(--danger); margin-top:6px; display:none }
#trial-page .err.show{ display:block }
#trial-page .shake{ animation:shake .28s linear }
@keyframes shake{
  0%,100%{transform:translateX(0)}
  25%{transform:translateX(-6px)}
  75%{transform:translateX(6px)}
}

/* CTA */
#trial-page .btn-cta{
  display:inline-flex; align-items:center; justify-content:center; gap:.5rem; width:100%;
  border:none; cursor:pointer; border-radius:14px; padding:14px 18px; font-weight:800; font-size:15px; color:#fff;
  background: radial-gradient(120% 180% at 0% 0%, var(--primary2), var(--primary)); box-shadow:0 10px 26px rgba(109,92,255,.35);
  transition: transform .12s ease, box-shadow .15s ease
}
#trial-page .btn-cta:hover{ transform:translateY(-1px); box-shadow:0 12px 32px rgba(109,92,255,.45) }
#trial-page .btn-cta .fa{ font-size:16px }

#trial-page .note{ color:var(--muted); font-size:12px; margin:10px 0 12px }
#trial-page .captcha-wrap{ margin-top:6px }

/* ====== Progress Modal (more spacing + smooth bar) ====== */
#trialOverlay{
  position:fixed; inset:0; display:none; align-items:center; justify-content:center;
  backdrop-filter: blur(10px); background:rgba(8,10,16,.58); z-index:9999
}
#trialOverlay .modal{
  width:min(620px, calc(100vw - 40px));
  background: linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.06));
  border:1px solid rgba(255,255,255,.18);
  border-radius:18px; padding:22px 24px 24px;
  color:var(--text);
  box-shadow:0 24px 80px rgba(0,0,0,.6), inset 0 1px 0 rgba(255,255,255,.08);
}
#trialOverlay .title{ margin:0 0 8px; font-size:18px; font-weight:800; letter-spacing:.2px; color:#e9ecf6 }
#trialOverlay .sub{ margin:0 0 14px; font-size:14px; color:#d7dbff }
.progress{
  position:relative; height:14px; border-radius:999px; overflow:hidden;
  background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.20);
}
.progress .bar{
  position:absolute; left:0; top:0; bottom:0; width:0%;
  background: linear-gradient(90deg, #6d5cff 0%, #8b7bff 100%);
  filter: saturate(110%);
  box-shadow:0 6px 18px rgba(109,92,255,.45);
  transition: width .6s cubic-bezier(.22,.61,.36,1);
}
.progress:after{
  content:""; position:absolute; inset:0;
  background-image: repeating-linear-gradient(90deg, rgba(0,0,0,.18) 0 26px, transparent 26px 52px);
  pointer-events:none; opacity:.35;
}

#trialVerifyModal{
  position:fixed; inset:0; display:none; align-items:center; justify-content:center;
  background:rgba(7,5,15,.78); backdrop-filter: blur(14px); z-index:10000;
}
#trialVerifyModal .modal{
  width:min(480px, calc(100vw - 32px));
  background: linear-gradient(180deg, rgba(20,0,40,.9), rgba(10,0,20,.95));
  border:1px solid rgba(255,255,255,.08);
  border-radius:20px; padding:26px 28px 30px;
  color:#f0eaff;
  box-shadow:0 24px 90px rgba(0,0,0,.65);
}
#trialVerifyModal h3{
  margin:0 0 8px; font-size:20px; font-weight:700;
}
#trialVerifyModal p{
  margin:0 0 16px; color:#d1c6ff; font-size:14px;
}
#trialVerifyModal .code-input{
  display:flex; justify-content:center; gap:12px; margin:12px 0 6px;
}
#trialVerifyModal .code-input input{
  width:52px; height:60px; border-radius:14px; border:1px solid rgba(255,255,255,.18);
  background:#15042c; color:#fff; font-size:24px; text-align:center; letter-spacing:1px;
  font-weight:700; outline:none; caret-color:#fff;
}
#trialVerifyModal .code-input input:focus{
  border-color:#a78bfa; box-shadow:0 0 0 2px rgba(167,139,250,.4);
}
#trialVerifyModal .modal-actions{
  display:flex; justify-content:center; margin-top:10px;
}
#trialVerifyModal .btn-primary{
  padding:12px 32px; border-radius:999px; border:none; cursor:pointer;
  font-size:15px; font-weight:700; transition:opacity .15s ease, transform .15s ease;
  min-width:170px;
}
#trialVerifyModal .btn-primary{
  background:linear-gradient(120deg,#7d4bff,#a66bff); color:#fff; box-shadow:0 14px 35px rgba(125,75,255,.35);
}
#trialVerifyModal .btn-primary:hover{
  opacity:.9; transform:translateY(-1px);
}
#trialVerifyModal .btn-link{
  display:inline-block;margin-top:12px;color:#a58bff;font-size:13px;text-decoration:none;border:none;background:none;cursor:pointer;
}
#trialVerifyModal .btn-link[disabled]{opacity:.2;cursor:not-allowed;}
#verificationError{
  margin:0 0 6px; font-size:13px; color:#fda4af;
}

/* Reduced motion: disable shakes and animated transitions */
@media (prefers-reduced-motion: reduce) {
  #trial-page .shake { animation: none !important; }
  .progress .bar { transition: none !important; }
}
</style>

<!-- Progress Modal -->
<div id="trialOverlay" aria-hidden="true">
  <div class="modal" role="dialog" aria-live="polite" aria-label="<?php echo esc_attr(tx_or('trial_progress_title','Submitting your request…')); ?>">
    <div class="title" id="progressTitle"><?php echo tx_or('trial_progress_title','Submitting your request…'); ?></div>
    <div class="sub" id="progressHint"><?php echo tx_or('trial_progress_hint','Please wait while we process this.'); ?></div>
    <div class="progress">
      <div
        class="bar"
        id="progressBar"
        role="progressbar"
        aria-label="<?php echo esc_attr(tx_or('trial_progress_title','Submitting your request…')); ?>"
        aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
    </div>
  </div>
</div>

<div id="trialVerifyModal" aria-hidden="true">
  <div class="modal" role="dialog" aria-live="polite">
    <h3><?php echo tx_or('verification_title','Check your email'); ?></h3>
    <p><?php echo tx_or('verification_subtitle','We sent a 6-digit code to '); ?><span id="verificationEmail" style="font-weight:700;"></span></p>
    <div class="code-input" id="verificationDigits">
      <?php for ($i=0;$i<6;$i++): ?>
        <input type="text" inputmode="numeric" maxlength="1" class="verification-digit" data-index="<?php echo $i; ?>" aria-label="<?php echo esc_attr(sprintf(tx_or('verification_digit_label','Digit %d'), $i+1)); ?>" />
      <?php endfor; ?>
    </div>
    <p id="verificationCountdown" style="text-align:center;color:#b7addd;font-size:13px;margin:4px 0 8px;"></p>
    <p id="verificationError"></p>
    <div class="modal-actions">
      <button type="button" class="btn-primary" id="btnVerifyCode"><?php echo tx_or('verification_cta','Verify'); ?></button>
    </div>
    <button type="button" class="btn-link" id="btnResendCode" disabled><?php echo tx_or('verification_resend','Resend code'); ?></button>
  </div>
</div>

<section id="trial-section">
  <div class="bg-orb-top"></div>
  <div class="bg-orb-bottom"></div>
  <div class="bg-grid"></div>

  <main id="trial-page">
    <div class="wrap">
      <h1 class="title"><?php echo tx_or('trial_title','Request IPTV Trial'); ?></h1>
      <p class="subtitle"><?php echo tx_or('trial_subtitle','Fill the form and we will send your IPTV trial credentials.'); ?></p>

      <?php
        $sassai_store_id = (string) get_option('sassai_store_id', '');
        $sassai_base_raw = trim((string) get_option('sassai_base_url', ''));
        if ($sassai_base_raw === '') {
          $sassai_base_raw = 'http://localhost:3000/api';
        }
        $sassai_base_url = rtrim(webtv_resolve_sassai_api_base($sassai_base_raw), '/');
        $sassai_site_url = home_url('/');
        $sassai_domain   = wp_parse_url($sassai_site_url, PHP_URL_HOST) ?: $sassai_site_url;
        $form_config = [
          'ajaxUrl'      => admin_url('admin-ajax.php'),
          'storeId'      => $sassai_store_id,
          'apiBase'      => $sassai_base_url,
          'siteUrl'      => $sassai_site_url,
          'storeDomain'  => $sassai_domain,
        ];
      ?>
      <form
        id="trialForm"
        class="card"
        novalidate
        data-sass-config="<?php echo esc_attr( wp_json_encode( $form_config ) ); ?>"
      >
        <!-- Honeypot + Nonce (spam hardening) -->
        <input type="text" name="website" id="hp_website" tabindex="-1" autocomplete="off"
               aria-hidden="true"
               style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
        <input type="hidden" name="trial_nonce" id="trial_nonce" value="<?php echo esc_attr( wp_create_nonce('trial_form_submit') ); ?>">

        <!-- Name -->
        <div class="field">
          <label for="form_name"><?php echo tx_or('form_name','Name'); ?> *</label>
          <div class="control-wrap">
            <i class="fas fa-user icon" aria-hidden="true"></i>
            <input id="form_name" name="name" type="text" class="control" autocomplete="name" required />
          </div>
          <p class="err" data-for="name"></p>
        </div>

        <!-- Email -->
        <div class="field">
          <label for="form_email"><?php echo tx_or('form_email','Email'); ?> *</label>
          <div class="control-wrap">
            <i class="fas fa-envelope icon" aria-hidden="true"></i>
            <input id="form_email" name="email" type="email" class="control" autocomplete="email" required />
          </div>
          <p class="err" data-for="email"></p>
        </div>

        <!-- WhatsApp (auto +) -->
        <div class="field">
          <label for="form_whatsapp"><?php echo tx_or('form_whatsapp','WhatsApp'); ?></label>
          <div class="control-wrap">
            <i class="fab fa-whatsapp icon" aria-hidden="true"></i>
            <input id="form_whatsapp" name="whatsapp" type="text" class="control" inputmode="tel" placeholder="+1 555 123 4567" />
          </div>
          <p class="err" data-for="whatsapp"></p>
        </div>

        <!-- Device (3 options only) -->
        <div class="field">
          <label for="form_device"><?php echo tx_or('form_device','Device'); ?></label>
          <div class="control-wrap">
            <i class="fas fa-tv icon" aria-hidden="true"></i>
            <select id="form_device" name="device" class="control">
              <option value=""><?php echo tx_or('form_device_select','Select device'); ?></option>
              <option value="m3u"><?php echo tx_or('device_m3u','M3U'); ?></option>
              <option value="mag"><?php echo tx_or('device_mag','MAG Box'); ?></option>
              <option value="xtream"><?php echo tx_or('device_xtream','Xtream Codes'); ?></option>
            </select>
          </div>
          <p class="err" data-for="device"></p>
        </div>

        <!-- Notes -->
        <div class="field">
          <label for="form_notes"><?php echo tx_or('form_notes','Notes'); ?></label>
          <textarea id="form_notes" name="notes" rows="4" class="control" placeholder="<?php echo esc_attr(tx_or('form_notes_ph','Anything we should know?')); ?>"></textarea>
          <p class="err" data-for="notes"></p>
        </div>

        <?php if ($render_captcha): ?>
        <div class="field captcha-wrap">
          <div class="g-recaptcha" data-sitekey="<?php echo esc_attr($captcha_sitekey); ?>" data-theme="dark"></div>
          <p class="err" data-for="captcha"></p>
        </div>
        <?php endif; ?>

        <p class="note"><?php echo tx_or('trial_note','We will never share your details.'); ?></p>

        <button type="submit" class="btn-cta bolt-anim">
          <i class="fas fa-bolt" aria-hidden="true"></i>
          <?php echo tx_or('trial_cta','Request IPTV Trial'); ?>
        </button>
      </form>
    </div>
  </main>
</section>

<?php if ($render_captcha): ?>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>

<script>
(function(){
  const form = document.getElementById('trialForm');
  if (!form) return;

  const config = (() => {
    try {
      const raw = form.getAttribute('data-sass-config') || '{}';
      return JSON.parse(raw);
    } catch {
      return {};
    }
  })();

  const overlay    = document.getElementById('trialOverlay');
  const bar        = document.getElementById('progressBar');
  const progressTitle = document.getElementById('progressTitle');
  const progressHint  = document.getElementById('progressHint');
  const submitBtn  = form.querySelector('button[type="submit"]');
  const waInput    = document.getElementById('form_whatsapp');
  const emailInput = document.getElementById('form_email');
  const verificationModal = document.getElementById('trialVerifyModal');
  const verificationEmailEl = document.getElementById('verificationEmail');
  const verificationDigitsWrap = document.getElementById('verificationDigits');
  const verificationDigits = verificationDigitsWrap ? Array.from(verificationDigitsWrap.querySelectorAll('.verification-digit')) : [];
  const countdownEl = document.getElementById('verificationCountdown');
  const verificationErrorEl = document.getElementById('verificationError');
  const btnVerifyCode = document.getElementById('btnVerifyCode');
  const btnResendCode = document.getElementById('btnResendCode');
  const ajaxUrl = config.ajaxUrl || "<?php echo esc_url( admin_url('admin-ajax.php') ); ?>";
  const verificationApiBase = (config.apiBase || "").replace(/\/$/, "");
  const verificationStoreId = config.storeId || "";
  const verificationSiteUrl = config.siteUrl || window.location.origin + "/";
  const verificationDomain = config.storeDomain || window.location.hostname;
  const useDirectVerification = Boolean(verificationApiBase && verificationStoreId);

  const state = {
    pendingForm: null,
    submitting: false,
    requestingCode: false,
    verifyingCode: false,
    verification: { id: '', token: '', email: '' },
    cooldown: 0,
  };
  let cooldownTimer = null;
  if (btnVerifyCode) btnVerifyCode.disabled = true;
  if (btnResendCode) {
    btnResendCode.disabled = true;
    btnResendCode.style.visibility = 'hidden';
  }

  const T = {
    required: "<?php echo esc_js(tx_or('form_required','This field is required')); ?>",
    emailBad: "<?php echo esc_js(tx_or('form_email_invalid','Please enter a valid email')); ?>",
    waBad: "<?php echo esc_js(tx_or('form_whatsapp_invalid','Please enter a valid phone number (start with + and country code)')); ?>",
    codeBad: "<?php echo esc_js(tx_or('verification_code_invalid','Enter the 6-digit code we sent you.')); ?>",
  };

  const resetVerificationState = () => {
    state.verification = { id: '', token: '', email: '' };
    state.pendingForm = null;
  };

  if (emailInput) {
    emailInput.addEventListener('input', resetVerificationState);
  }

  if (waInput) {
    const normalize = () => {
      let v = waInput.value || '';
      v = v.replace(/[^+\d]/g, '');
      v = v ? (v.startsWith('+') ? '+' + v.replace(/\+/g, '') : '+' + v) : '';
      waInput.value = v;
    };
    normalize();
    waInput.addEventListener('input', normalize);
    waInput.addEventListener('focus', normalize);
    waInput.addEventListener('blur', normalize);
  }

  const setOverlayCopy = (title, hint) => {
    if (title) progressTitle.textContent = title;
    if (hint) progressHint.textContent = hint;
  };

  function showOverlay(title, hint){
    setOverlayCopy(title, hint);
    overlay.style.display='flex';
    document.body.style.overflow='hidden';
  }
  function hideOverlay(){
    overlay.style.display='none';
    document.body.style.overflow='';
  }

  let current = 0, animId = null;
  function animateTo(target, duration=700){
    cancelAnimationFrame(animId);
    const start = current, delta = Math.max(0, Math.min(100, target)) - start;
    const t0 = performance.now();
    const ease = t => (t<.5 ? 2*t*t : -1+(4-2*t)*t);
    const step = now => {
      const p = Math.min(1, (now - t0) / duration);
      current = start + delta * ease(p);
      bar.style.width = current + '%';
      bar.setAttribute('aria-valuenow', String(Math.round(current)));
      if (p < 1) animId = requestAnimationFrame(step);
    };
    animId = requestAnimationFrame(step);
  }

  function setErr(name, msg){
    const input = form.querySelector('[name="'+name+'"]');
    const err = form.querySelector('.err[data-for="'+name+'"]');
    if (err) {
      const id = err.id || ('err_'+name);
      if (!err.id) err.id = id;
      if (msg) { err.textContent = msg; err.classList.add('show'); }
      else { err.textContent = ''; err.classList.remove('show'); }
      if (input && !input.hasAttribute('aria-describedby')) {
        input.setAttribute('aria-describedby', id);
      }
    }
    if (input) {
      if (msg) {
        input.classList.add('error','shake');
        input.setAttribute('aria-invalid','true');
        setTimeout(()=>input.classList.remove('shake'), 320);
      } else {
        input.classList.remove('error');
        input.removeAttribute('aria-invalid');
      }
    }
  }
  const clearOn = (el, name) => {
    if (!el) return;
    const clear = () => setErr(name,'');
    el.addEventListener('input', clear);
    el.addEventListener('change', clear);
  };
  const validEmail = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
  const validPhone = (v) => { if(!v) return true; return /^\+\d{7,}$/.test(v); };

  clearOn(document.getElementById('form_name'), 'name');
  clearOn(emailInput, 'email');
  clearOn(document.getElementById('form_whatsapp'), 'whatsapp');
  clearOn(document.getElementById('form_device'), 'device');
  clearOn(document.getElementById('form_notes'), 'notes');

  const gatherFormData = () => {
    const fd = new FormData(form);
    return Object.fromEntries(fd.entries());
  };

  const validateForm = (data) => {
    let ok = true;
    if(!data.name || !data.name.trim()){ ok=false; setErr('name', T.required); }
    if(!data.email || !data.email.trim()){ ok=false; setErr('email', T.required); }
    else if(!validEmail(data.email.trim())){ ok=false; setErr('email', T.emailBad); }
    if(data.whatsapp && !validPhone(data.whatsapp)){ ok=false; setErr('whatsapp', T.waBad); }
    return ok;
  };

  const openVerificationModal = (email) => {
    verificationErrorEl.textContent = '';
    verificationDigits.forEach((inp, idx) => {
      inp.value = '';
      if (idx === 0) {
        setTimeout(() => inp.focus(), 80);
      }
    });
    verificationModal.style.display = 'flex';
    document.body.style.overflow='hidden';
    verificationEmailEl.textContent = email;
    startVerificationCooldown(30);
  };

  const closeVerificationModal = () => {
    verificationModal.style.display = 'none';
    verificationErrorEl.textContent = '';
    document.body.style.overflow='';
  };

  const requestVerificationCode = (data) => {
    if (state.requestingCode) return;
    state.requestingCode = true;
    state.pendingForm = data;
    showOverlay('Sending verification code', 'Check your inbox for a six-digit code.');
    current = 0; bar.style.width = '0%'; bar.setAttribute('aria-valuenow','0');
    animateTo(30, 500);

    if (useDirectVerification) {
      requestVerificationCodeViaApi(data);
    } else {
      requestVerificationCodeViaAjax(data);
    }
  };

  const requestVerificationCodeViaAjax = (data) => {
    const payload = new FormData();
    payload.append('action', 'trial_form_request_code');
    payload.append('trial_nonce', document.getElementById('trial_nonce').value || '');
    payload.append('name', (data.name||'').trim());
    payload.append('email', (data.email||'').trim());
    payload.append('whatsapp', (data.whatsapp||'').trim());
    payload.append('device', data.device||'');
    payload.append('notes', data.notes||'');
    if (window.grecaptcha) payload.append('g-recaptcha-response', grecaptcha.getResponse());

    fetch(ajaxUrl, {
      method:'POST',
      body: payload,
      credentials:'same-origin',
      headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(res => {
      if(!res || !res.success){
        if(res && res.errors && Object.keys(res.errors).length){
          Object.entries(res.errors).forEach(([k,v]) => setErr(k, v));
        } else {
          const message = res?.error || res?.message || 'Unable to send verification code. Please try again.';
          alert(message);
        }
        return;
      }
      state.verification.id = res.verification_id || '';
      state.verification.email = data.email.trim();
      state.verification.token = '';
      openVerificationModal(state.verification.email);
    })
    .catch(err => {
      console.error('Verification request error:', err);
      alert('Network error. Please try again.');
    })
    .finally(() => {
      state.requestingCode = false;
      hideOverlay();
      if(window.grecaptcha) grecaptcha.reset();
    });
  };

  const requestVerificationCodeViaApi = (data) => {
    const locale = document.documentElement.lang || 'en';
    const payload = {
      store_id: verificationStoreId,
      name: (data.name || '').trim(),
      email: (data.email || '').trim(),
      whatsapp: (data.whatsapp || '').trim(),
      device: data.device || '',
      notes: data.notes || '',
      site_url: verificationSiteUrl,
      store_domain: verificationDomain,
      locale,
      user_agent: navigator.userAgent,
    };

    fetch(`${verificationApiBase}/trials/verification/request`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
      credentials: 'omit',
    })
    .then(async (res) => {
      let json;
      try {
        json = await res.json();
      } catch {
        json = null;
      }
      if (!res.ok || !json) {
        const bodyText = json?.error || json?.message || 'Unable to send verification code. Please try again.';
        throw new Error(bodyText);
      }
      return json;
    })
    .then((res) => {
      state.verification.id = res.verification_id || '';
      state.verification.email = payload.email;
      state.verification.token = '';
      openVerificationModal(state.verification.email);
    })
    .catch((err) => {
      const message = err?.message || 'Unable to send verification code. Please try again.';
      setErr('name', message);
    })
    .finally(() => {
      state.requestingCode = false;
      hideOverlay();
    });
  };

  const verifyCodeAndContinue = (code) => {
    if (state.verifyingCode || !state.verification.id) return;
    state.verifyingCode = true;
    verificationErrorEl.textContent = '';
    showOverlay('Verifying code', 'Preparing your IP-TV dashboard…');
    animateTo(40, 500);

    if (useDirectVerification) {
      verifyCodeViaApi(code);
    } else {
      verifyCodeViaAjax(code);
    }
  };

  const verifyCodeViaAjax = (code) => {
    const payload = new FormData();
    payload.append('action', 'trial_form_verify_code');
    payload.append('verification_id', state.verification.id);
    payload.append('code', code);

    fetch(ajaxUrl, {
      method:'POST',
      body: payload,
      credentials:'same-origin',
      headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(res => {
      if(!res || !res.success){
        const msg =
          (res && res.errors && res.errors.code) ||
          res?.error ||
          res?.message ||
          'Invalid code. Please try again.';
        verificationErrorEl.textContent = msg;
        return;
      }
      state.verification.token = res.verification_token || '';
      closeVerificationModal();
      if (state.pendingForm) {
        submitTrial(state.pendingForm);
      }
    })
    .catch(err => {
      console.error('Verification code error:', err);
      verificationErrorEl.textContent = 'Unable to verify your code. Please try again.';
    })
    .finally(() => {
      state.verifyingCode = false;
      hideOverlay();
    });
  };

  const verifyCodeViaApi = (code) => {
    fetch(`${verificationApiBase}/trials/verification/confirm`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        verification_id: state.verification.id,
        code,
      }),
      credentials: 'omit',
    })
    .then(async (res) => {
      let json;
      try {
        json = await res.json();
      } catch {
        json = null;
      }
      if (!res.ok || !json) {
        const message = json?.error || json?.message || 'Unable to verify your code. Please try again.';
        throw new Error(message);
      }
      return json;
    })
    .then((res) => {
      state.verification.token = res.verification_token || '';
      if (!state.verification.token) {
        throw new Error('Unable to verify your code. Please try again.');
      }
      state.verifyingCode = false;
      hideOverlay();
      closeVerificationModal();
      if (state.pendingForm) {
        submitTrial(state.pendingForm);
      }
    })
    .catch((err) => {
      verificationErrorEl.textContent = err?.message || 'Unable to verify your code. Please try again.';
      state.verifyingCode = false;
      hideOverlay();
    });
  };

  const submitTrial = (data) => {
    if (state.submitting) return;
    if (!state.verification.token || !state.verification.id) {
      requestVerificationCode(data);
      return;
    }
    state.submitting = true;
    showOverlay('Submitting your request…', 'Assigning an IP-TV trial to your account.');
    current = 0; bar.style.width = '0%'; bar.setAttribute('aria-valuenow','0');
    animateTo(20, 500);
    submitBtn.disabled = true;

    const payload = new FormData();
    payload.append('action', 'trial_form_submit');
    payload.append('trial_nonce', document.getElementById('trial_nonce').value || '');
    payload.append('name', (data.name||'').trim());
    payload.append('email', (data.email||'').trim());
    payload.append('whatsapp', (data.whatsapp||'').trim());
    payload.append('device', data.device||'');
    payload.append('notes', data.notes||'');
    payload.append('verification_id', state.verification.id);
    payload.append('verification_token', state.verification.token);

    fetch(ajaxUrl, {
      method:'POST',
      body: payload,
      credentials:'same-origin',
      headers: { 'Accept': 'application/json' }
    })
    .then(async (r) => {
      let idleTo = 70, bump = () => animateTo(idleTo, 900);
      const idleTimer = setInterval(()=>{ idleTo = Math.min(95, idleTo + 5); bump(); }, 1200);
      animateTo(45, 700);
      const text = await r.text();
      clearInterval(idleTimer);
      return JSON.parse(text);
    })
    .then(res => {
      if(!res || !res.success){
        hideOverlay(); submitBtn.disabled = false;
        state.submitting = false;
        if(res && res.errors){ Object.entries(res.errors).forEach(([k,v]) => setErr(k, v)); }
        else { alert('Something went wrong. Please try again.'); }
        return;
      }
      animateTo(100, 550);
      setTimeout(() => {
        window.location.href = (typeof res.redirect === 'string' && res.redirect) ? res.redirect : (<?php
          $thanks_url = function_exists('webtv_local_url_by_templates')
            ? webtv_local_url_by_templates([
                'page-trial-requested.php',
              ])
            : null;

          if ($thanks_url) {
            echo json_encode($thanks_url);
          } else {
            $thanks_slug = tx_or('trial_thanks_slug', 'trial-requested');
            $thanks_slug = '/' . ltrim(sanitize_title_with_dashes($thanks_slug), '/');
            echo json_encode(home_url($thanks_slug));
          }
        ?>);
      }, 600);
    })
    .catch(err => {
      console.error('Trial submission error:', err);
      hideOverlay(); submitBtn.disabled = false;
      state.submitting = false;
      alert('Network error. Please try again.');
    });
  };

  btnVerifyCode.addEventListener('click', () => {
    const code = getVerificationCode();
    if (code.length !== 6) {
      verificationErrorEl.textContent = T.codeBad;
      return;
    }
    verifyCodeAndContinue(code);
  });

  btnResendCode.addEventListener('click', () => {
    if (state.cooldown > 0) return;
    verificationErrorEl.textContent = '';
    if (state.pendingForm) {
      requestVerificationCode(state.pendingForm);
    }
  });

  verificationDigits.forEach((input, idx) => {
    input.addEventListener('input', (event) => {
      const value = event.target.value.replace(/\D/g, '').slice(0, 1);
      event.target.value = value;
      if (value && idx < verificationDigits.length - 1) {
        verificationDigits[idx + 1].focus();
      }
      updateVerifyButtonState();
    });
    input.addEventListener('keydown', (event) => {
      if (event.key === 'Backspace' && !event.target.value && idx > 0) {
        verificationDigits[idx - 1].focus();
      }
    });
  });
  if (verificationDigitsWrap) {
    verificationDigitsWrap.addEventListener('paste', (event) => {
      event.preventDefault();
      const text = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
      if (!text) return;
      verificationDigits.forEach((inp, idx) => {
        inp.value = text[idx] || '';
      });
      const nextIndex = text.length < 6 ? text.length : 5;
      verificationDigits[nextIndex].focus();
      updateVerifyButtonState();
    });
  }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    if (state.submitting || state.requestingCode || state.verifyingCode) return;

    const data = gatherFormData();

    if ((data.website||'').trim() !== '') return;
    if (!validateForm(data)) return;

    if (!state.verification.token || state.verification.email !== (data.email||'').trim()) {
      requestVerificationCode(data);
      return;
    }

    submitTrial(data);
  });

  function getVerificationCode(){
    if (verificationDigits.length) {
      return verificationDigits.map((inp) => inp.value).join('');
    }
    return '';
  }

  function startVerificationCooldown(seconds){
    state.cooldown = seconds;
    updateCountdown();
    if (cooldownTimer) clearInterval(cooldownTimer);
    cooldownTimer = setInterval(() => {
      state.cooldown = Math.max(0, state.cooldown - 1);
      updateCountdown();
      if (state.cooldown === 0 && cooldownTimer) {
        clearInterval(cooldownTimer);
        cooldownTimer = null;
      }
    }, 1000);
  }

  function updateCountdown(){
    const code = getVerificationCode();
    const waiting = state.cooldown > 0;
    btnVerifyCode.disabled = code.length !== 6;
    btnResendCode.disabled = waiting;
    btnResendCode.style.visibility = waiting ? 'hidden' : 'visible';
    if (waiting) {
      countdownEl.textContent = `Resend in ${state.cooldown}s`;
    } else {
      countdownEl.textContent = '';
      if (verificationDigits.length) {
        verificationDigits[0].focus();
      }
    }
  }

  function updateVerifyButtonState(){
    btnVerifyCode.disabled = getVerificationCode().length !== 6;
  }
})();
</script>

<?php get_footer(); ?>
